<?php

namespace App\Services;

use App\Models\Card;
use App\Models\User;

class WorkItemAiService
{
    /**
     * Local TF-IDF + cosine similarity duplicate detection scoped to the user's boards.
     */
    public function findDuplicates(User $user, string $title, string $description = '', ?int $excludeCardId = null): array
    {
        $queryText = trim($title.' '.$description);
        $queryTokens = $this->tokenize($queryText);
        if ($queryTokens === []) {
            return [];
        }

        $cards = Card::query()
            ->whereHas('column.board', fn ($q) => $q->where('user_id', $user->id))
            ->when($excludeCardId, fn ($q) => $q->where('id', '!=', $excludeCardId))
            ->with('column:id,name')
            ->get(['id', 'column_id', 'issue_key', 'title', 'description', 'status']);

        if ($cards->isEmpty()) {
            return [];
        }

        $docs = [];
        foreach ($cards as $card) {
            $docs[$card->id] = $this->tokenize($card->title.' '.($card->description ?? ''));
        }
        $docs['__query__'] = $queryTokens;

        $df = [];
        $totalDocs = count($docs);
        foreach ($docs as $tokens) {
            foreach (array_unique($tokens) as $term) {
                $df[$term] = ($df[$term] ?? 0) + 1;
            }
        }

        $idf = [];
        foreach ($df as $term => $count) {
            $idf[$term] = log(($totalDocs + 1) / ($count + 1)) + 1.0;
        }

        $queryVec = $this->tfidfVector($queryTokens, $idf);
        $matches = [];

        foreach ($cards as $card) {
            $docVec = $this->tfidfVector($docs[$card->id], $idf);
            $score = $this->cosineSimilarity($queryVec, $docVec);
            if ($score >= 0.25) {
                $matches[] = [
                    'id' => $card->id,
                    'issue_key' => $card->issue_key ?? ('SP-'.$card->id),
                    'title' => $card->title,
                    'status' => $card->column?->name ?? $card->status ?? '',
                    'score' => round($score, 2),
                    'score_label' => 'text similarity',
                ];
            }
        }

        usort($matches, fn ($a, $b) => $b['score'] <=> $a['score']);

        return array_slice($matches, 0, 5);
    }

    /**
     * Rule-based triage assistant: suggests type, priority, and missing info with reasons.
     */
    public function suggestTriage(string $title, string $description = ''): array
    {
        $text = strtolower(trim($title.' '.$description));

        $type = 'Task';
        $typeReason = 'Defaulted to Task because no bug, feature, or story keywords matched.';

        if (preg_match('/\b(bug|crash|error|exception|fail|broken|500|404|regression|fix)\b/', $text, $m)) {
            $type = 'Bug';
            $typeReason = "Suggested Bug because text contains \"{$m[1]}\".";
        } elseif (preg_match('/\b(epic|milestone|initiative)\b/', $text, $m)) {
            $type = 'Epic';
            $typeReason = "Suggested Epic because text contains \"{$m[1]}\".";
        } elseif (preg_match('/\b(story|as a user|user story)\b/', $text, $m)) {
            $type = 'Story';
            $typeReason = "Suggested Story because text contains \"{$m[1]}\".";
        } elseif (preg_match('/\b(feature|add|support|implement|new)\b/', $text, $m)) {
            $type = 'Feature';
            $typeReason = "Suggested Feature because text contains \"{$m[1]}\".";
        }

        $priority = 'Medium';
        $priorityReason = 'Defaulted to Medium because no urgency keywords matched.';

        if (preg_match('/\b(outage|production|security|data loss|urgent|blocker|crash|critical)\b/', $text, $m)) {
            $priority = 'Highest';
            $priorityReason = "Suggested Highest because text contains \"{$m[1]}\".";
        } elseif (preg_match('/\b(high|broken|blocking|important)\b/', $text, $m)) {
            $priority = 'High';
            $priorityReason = "Suggested High because text contains \"{$m[1]}\".";
        } elseif (preg_match('/\b(minor|typo|cosmetic|low|nice to have)\b/', $text, $m)) {
            $priority = 'Low';
            $priorityReason = "Suggested Low because text contains \"{$m[1]}\".";
        }

        $missing = [];
        if (strlen(trim($description)) < 15) {
            $missing[] = 'Add a short description so teammates have context.';
        }
        if ($type === 'Bug' && ! preg_match('/\b(steps|reproduce|expected|actual)\b/', $text)) {
            $missing[] = 'Include reproduction steps, expected result, and actual result.';
        }

        return [
            'type' => ['value' => $type, 'reason' => $typeReason],
            'priority' => ['value' => $priority, 'reason' => $priorityReason],
            'missing_info' => $missing,
        ];
    }

    private function tokenize(string $text): array
    {
        $clean = strtolower(preg_replace('/[^a-z0-9\s]+/i', ' ', $text));
        $parts = preg_split('/\s+/', trim($clean), -1, PREG_SPLIT_NO_EMPTY);
        $stop = ['the', 'a', 'an', 'and', 'or', 'to', 'in', 'on', 'of', 'for', 'is', 'it', 'with', 'when'];

        return array_values(array_filter($parts, fn ($t) => strlen($t) > 1 && ! in_array($t, $stop, true)));
    }

    private function tfidfVector(array $tokens, array $idf): array
    {
        if ($tokens === []) {
            return [];
        }
        $tf = array_count_values($tokens);
        $total = count($tokens);
        $vec = [];
        foreach ($tf as $term => $count) {
            $vec[$term] = ($count / $total) * ($idf[$term] ?? 1.0);
        }

        return $vec;
    }

    private function cosineSimilarity(array $a, array $b): float
    {
        if ($a === [] || $b === []) {
            return 0.0;
        }
        $dot = 0.0;
        foreach ($a as $term => $val) {
            if (isset($b[$term])) {
                $dot += $val * $b[$term];
            }
        }
        $normA = sqrt(array_sum(array_map(fn ($v) => $v * $v, $a)));
        $normB = sqrt(array_sum(array_map(fn ($v) => $v * $v, $b)));
        if ($normA == 0.0 || $normB == 0.0) {
            return 0.0;
        }

        return $dot / ($normA * $normB);
    }
}
