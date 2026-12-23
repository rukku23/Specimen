<?php

namespace Tests\Feature;

use App\Models\Board;
use App\Models\Card;
use App\Models\Column;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_and_receives_token()
    {
        $response = $this->postJson('/api/register', [
            'name' => '  Alice  ',
            'email' => 'Alice@Example.COM',
            'password' => 'secret123',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'token',
                'user' => ['id', 'name', 'email'],
            ])
            ->assertJsonPath('user.name', 'Alice')
            ->assertJsonPath('user.email', 'alice@example.com');

        $this->assertDatabaseHas('users', [
            'name' => 'Alice',
            'email' => 'alice@example.com',
        ]);
    }

    public function test_register_validation_rejects_duplicate_email_missing_fields_and_short_password()
    {
        User::factory()->create(['email' => 'alice@example.com']);

        $this->postJson('/api/register', [
            'name' => 'Alice 2',
            'email' => 'ALICE@example.com',
            'password' => 'secret123',
        ])->assertStatus(422)->assertJsonValidationErrors(['email']);

        $this->postJson('/api/register', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'password']);

        $this->postJson('/api/register', [
            'name' => 'Bob',
            'email' => 'bob@example.com',
            'password' => 'short',
        ])->assertStatus(422)->assertJsonValidationErrors(['password']);
    }

    public function test_user_can_login_with_case_insensitive_email()
    {
        $user = User::factory()->create([
            'email' => 'alice@example.com',
            'password' => Hash::make('secret123'),
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'ALICE@Example.com',
            'password' => 'secret123',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email']])
            ->assertJsonPath('user.id', $user->id);
    }

    public function test_login_returns_401_for_wrong_password_or_unknown_email()
    {
        User::factory()->create([
            'email' => 'alice@example.com',
            'password' => Hash::make('secret123'),
        ]);

        $wrongPassword = $this->postJson('/api/login', [
            'email' => 'alice@example.com',
            'password' => 'wrong-pass',
        ]);

        $unknownEmail = $this->postJson('/api/login', [
            'email' => 'nobody@example.com',
            'password' => 'secret123',
        ]);

        $wrongPassword->assertStatus(401);
        $unknownEmail->assertStatus(401);
        $this->assertSame($wrongPassword->json(), $unknownEmail->json());
    }

    public function test_login_returns_422_for_missing_fields()
    {
        $this->postJson('/api/login', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_logout_revokes_only_the_current_token()
    {
        $user = User::factory()->create();
        $tokenOne = $user->createToken('tab-1')->plainTextToken;
        $tokenTwo = $user->createToken('tab-2')->plainTextToken;

        $this->withToken($tokenOne)
            ->postJson('/api/logout')
            ->assertStatus(204);

        $this->app['auth']->forgetGuards();

        $this->withToken($tokenOne)
            ->getJson('/api/boards')
            ->assertStatus(401);

        $this->app['auth']->forgetGuards();

        $this->withToken($tokenTwo)
            ->getJson('/api/boards')
            ->assertStatus(200);
    }

    /**
     * @dataProvider protectedRoutesProvider
     */
    public function test_protected_routes_require_valid_bearer_token(string $method, string $uri)
    {
        $this->json($method, $uri)->assertStatus(401);

        $this->withToken('invalid-token-value')
            ->json($method, $uri)
            ->assertStatus(401);
    }

    public static function protectedRoutesProvider(): array
    {
        return [
            ['POST', '/api/logout'],
            ['GET', '/api/boards'],
            ['POST', '/api/boards'],
            ['GET', '/api/boards/1'],
            ['PATCH', '/api/boards/1'],
            ['DELETE', '/api/boards/1'],
            ['POST', '/api/boards/1/columns'],
            ['PATCH', '/api/columns/1'],
            ['DELETE', '/api/columns/1'],
            ['POST', '/api/columns/1/cards'],
            ['PATCH', '/api/cards/1'],
            ['DELETE', '/api/cards/1'],
            ['POST', '/api/cards/1/move'],
        ];
    }

    public function test_api_returns_json_even_without_accept_header()
    {
        $this->get('/api/boards')
            ->assertStatus(401)
            ->assertHeader('content-type', 'application/json');

        $user = User::factory()->create();
        $token = $user->createToken('api')->plainTextToken;

        $this->withToken($token)
            ->get('/api/does-not-exist')
            ->assertStatus(404)
            ->assertExactJson(['message' => 'Not found.']);
    }
}
