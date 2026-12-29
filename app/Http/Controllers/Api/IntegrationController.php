<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Board;
use App\Models\Integration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

class IntegrationController extends Controller
{
    private const OPENAI_CHAT_URL = 'https://api.openai.com/v1/chat/completions';

    public const PROVIDERS = [
        'github',
        'gitlab',
        'bitbucket',
        'coding_agent',
        'code_review',
        'security',
        'ai_provider',
    ];

    public function index(Request $request)
    {
        $records = Integration::where('user_id', $request->user()->id)
            ->get()
            ->keyBy('provider');

        $result = collect(self::PROVIDERS)->map(function ($provider) use ($records) {
            $rec = $records->get($provider);

            return [
                'provider' => $provider,
                'status' => $rec?->status ?? 'disconnected',
                'config' => $rec?->config_json ?? [],
                'has_token' => ! empty($rec?->encrypted_token),
                'last_checked_at' => $rec?->last_checked_at,
            ];
        });

        return response()->json($result);
    }

    public function update(Request $request, string $provider)
    {
        if (! in_array($provider, self::PROVIDERS, true)) {
            abort(404);
        }

        $validated = $request->validate([
            'config' => ['sometimes', 'array'],
            'token' => ['sometimes', 'nullable', 'string', 'max:500'],
        ]);

        if (array_key_exists('config', $validated)) {
            $rules = match ($provider) {
                'github' => [
                    'config.repository' => ['sometimes', 'nullable', 'string', 'max:200', 'regex:/^[A-Za-z0-9_.-]+\/[A-Za-z0-9_.-]+$/'],
                ],
                'gitlab' => [
                    'config.project' => ['sometimes', 'nullable', 'string', 'max:200'],
                ],
                'bitbucket' => [
                    'config.repository' => ['sometimes', 'nullable', 'string', 'max:200'],
                ],
                'coding_agent', 'code_review', 'security' => [
                    'config.endpoint' => ['sometimes', 'nullable', 'url', 'max:255'],
                ],
                'ai_provider' => [
                    'config.model' => ['sometimes', 'nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9._:-]+$/'],
                ],
                default => [],
            };
            if ($rules !== []) {
                $request->validate($rules);
            }
        }

        $integration = Integration::firstOrNew([
            'user_id' => $request->user()->id,
            'provider' => $provider,
        ]);
        $integration->user_id = $request->user()->id;
        $integration->provider = $provider;

        if (array_key_exists('config', $validated)) {
            $config = $validated['config'];
            if ($provider === 'ai_provider') {
                unset($config['endpoint']);
            }
            $integration->config_json = $config;
        }

        if (array_key_exists('token', $validated) && $validated['token'] !== null && $validated['token'] !== '') {
            $integration->encrypted_token = Crypt::encryptString($validated['token']);
        }

        $integration->status = 'configured';
        $integration->last_checked_at = now();
        $integration->save();

        return response()->json([
            'provider' => $integration->provider,
            'status' => $integration->status,
            'config' => $integration->config_json ?? [],
            'has_token' => ! empty($integration->encrypted_token),
            'last_checked_at' => $integration->last_checked_at,
        ]);
    }

    public function destroy(Request $request, string $provider)
    {
        if (! in_array($provider, self::PROVIDERS, true)) {
            abort(404);
        }

        Integration::where('user_id', $request->user()->id)
            ->where('provider', $provider)
            ->delete();

        return response()->noContent();
    }

    public function development(Request $request, Board $board)
    {
        $board->load('columns.cards');
        $cards = $board->columns->flatMap->cards;
        $sevenDaysAgo = now()->subDays(7);

        $completedThisWeek = $cards->filter(fn ($c) => $c->completed_at && $c->completed_at->gte($sevenDaysAgo))->count();

        $integrations = Integration::where('user_id', $request->user()->id)
            ->get()
            ->keyBy('provider');

        $github = $integrations->get('github');
        $openPrs = null;
        $connectedRepos = 0;
        $githubError = null;

        if ($github && ! empty($github->config_json['repository']) && ! empty($github->encrypted_token)) {
            $repo = $github->config_json['repository'];
            $connectedRepos = 1;
            try {
                $token = Crypt::decryptString($github->encrypted_token);
                $resp = Http::withToken($token)
                    ->timeout(5)
                    ->get("https://api.github.com/repos/{$repo}/pulls", ['state' => 'open', 'per_page' => 20]);
                if ($resp->successful()) {
                    $openPrs = count($resp->json());
                } else {
                    $githubError = 'GitHub API returned status '.$resp->status().'.';
                }
            } catch (\Throwable $e) {
                $githubError = 'Could not reach GitHub API.';
            }
        }

        return response()->json([
            'completed_this_week' => $completedThisWeek,
            'pr_cycle_time_hours' => null,
            'lead_time_for_changes_hours' => null,
            'deployment_frequency' => null,
            'open_pull_requests' => $openPrs,
            'connected_repositories' => $connectedRepos,
            'open_vulnerabilities' => null,
            'critical_vulnerabilities' => null,
            'github_error' => $githubError,
        ]);
    }

    public function duplicates(Request $request, \App\Services\WorkItemAiService $ai)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
            'exclude_card_id' => ['nullable', 'integer'],
        ]);

        return response()->json([
            'matches' => $ai->findDuplicates(
                $request->user(),
                $validated['title'],
                $validated['description'] ?? '',
                $validated['exclude_card_id'] ?? null
            ),
        ]);
    }

    public function triage(Request $request, \App\Services\WorkItemAiService $ai)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);

        return response()->json(
            $ai->suggestTriage($validated['title'], $validated['description'] ?? '')
        );
    }

    public function askAi(Request $request)
    {
        $validated = $request->validate([
            'prompt' => ['required', 'string', 'min:1', 'max:2000'],
            'board_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $ai = Integration::where('user_id', $request->user()->id)
            ->where('provider', 'ai_provider')
            ->first();

        if (! $ai || $ai->status !== 'configured' || empty($ai->encrypted_token)) {
            return response()->json([
                'configured' => false,
                'message' => 'No AI provider is configured. Add an API key in Apps & Connections to enable Ask AI.',
            ]);
        }

        $user = $request->user();
        $boards = $user->boards()->with('columns.cards')->get();
        $contextLines = [];
        foreach ($boards as $b) {
            if (! empty($validated['board_id']) && $b->id !== (int) $validated['board_id']) {
                continue;
            }
            $cardsCount = $b->columns->sum(fn ($c) => $c->cards->count());
            $contextLines[] = "Board {$b->name} ({$b->key_prefix}, {$cardsCount} items)";
            foreach ($b->columns as $col) {
                foreach ($col->cards->take(15) as $card) {
                    $contextLines[] = "  - {$card->issue_key} [{$card->type}/{$card->priority}] ({$col->name}): {$card->title}";
                }
            }
        }

        $endpoint = self::OPENAI_CHAT_URL;
        $model = $ai->config_json['model'] ?? 'gpt-4o-mini';

        try {
            $token = Crypt::decryptString($ai->encrypted_token);
            $resp = Http::withToken($token)->timeout(15)->post($endpoint, [
                'model' => $model,
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => "You are Specimen Assistant. Answer concisely using ONLY the user's accessible workspace data below. Never invent items.\n\n".implode("\n", $contextLines),
                    ],
                    [
                        'role' => 'user',
                        'content' => $validated['prompt'],
                    ],
                ],
            ]);

            if (! $resp->successful()) {
                return response()->json([
                    'configured' => true,
                    'error' => 'AI provider returned status '.$resp->status().'. Check your endpoint and key in Apps & Connections.',
                ], 502);
            }

            $reply = $resp->json('choices.0.message.content') ?? 'No response text returned by provider.';

            return response()->json([
                'configured' => true,
                'reply' => $reply,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'configured' => true,
                'error' => 'Unable to contact AI provider.',
            ], 502);
        }
    }
}
