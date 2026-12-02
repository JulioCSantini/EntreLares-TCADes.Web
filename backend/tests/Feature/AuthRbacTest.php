<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Support\CpfHasher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthRbacTest extends TestCase
{
    use RefreshDatabase;

    private Role $cadastrado;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cadastrado = Role::create(['name' => 'CADASTRADO', 'privilege_level' => 1]);
        Role::create(['name' => 'ADMINISTRADOR', 'privilege_level' => 4]);
        Role::create(['name' => 'VENDEDOR', 'privilege_level' => 2]);
    }

    public function test_public_registration_creates_cadastrado_user(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Novo Usuário',
            'address' => 'Rua Teste, 10',
            'cpf' => '52998224725',
            'email' => 'novo@example.com',
            'phone' => '(11) 99999-9999',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertCreated()
            ->assertJsonPath('user.role.name', 'CADASTRADO')
            ->assertJsonStructure(['token', 'user']);

        $this->assertDatabaseHas('users', ['email' => 'novo@example.com', 'role_id' => $this->cadastrado->id]);
    }

    public function test_duplicate_email_returns_field_error(): void
    {
        $this->createUser('duplicado@example.com', '52998224725');

        $this->postJson('/api/register', [
            'name' => 'Outro',
            'address' => 'Rua',
            'cpf' => '11144477735',
            'email' => 'duplicado@example.com',
            'phone' => '1111',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertUnprocessable()->assertJsonValidationErrors(['email']);
    }

    public function test_duplicate_cpf_returns_field_error(): void
    {
        $this->createUser('primeiro@example.com', '52998224725');

        $this->postJson('/api/register', [
            'name' => 'Outro',
            'address' => 'Rua',
            'cpf' => '52998224725',
            'email' => 'novo@example.com',
            'phone' => '1111',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertUnprocessable()->assertJsonValidationErrors(['cpf']);
    }

    public function test_role_middleware_returns_forbidden(): void
    {
        $user = $this->createUser('usuario@example.com', '52998224725');
        Sanctum::actingAs($user);

        $this->deleteJson("/api/users/{$user->id}")
            ->assertForbidden()
            ->assertJson(['message' => 'Sem permissão para acessar este recurso.']);
    }

    public function test_root_status_is_json_and_requires_authentication(): void
    {
        $this->getJson('/')->assertUnauthorized();

        Sanctum::actingAs($this->createUser('root-status@example.com', '52998224725'));
        $this->getJson('/')
            ->assertOk()
            ->assertJson(['name' => 'EntreLares API', 'status' => 'ok']);
    }

    public function test_login_accepts_email_and_returns_token(): void
    {
        $this->createUser('login@example.com', '52998224725');

        $this->postJson('/api/login', [
            'login' => 'login@example.com',
            'password' => 'password',
        ])->assertOk()->assertJsonStructure(['token', 'user']);
    }

    public function test_login_normalizes_email_case_and_surrounding_spaces(): void
    {
        $this->createUser('login@example.com', '52998224725');

        $this->postJson('/api/login', [
            'login' => '  LOGIN@EXAMPLE.COM  ',
            'password' => 'password',
        ])->assertOk()->assertJsonStructure(['token', 'user']);
    }

    private function createUser(string $email, string $cpf): User
    {
        return User::create([
            'role_id' => $this->cadastrado->id,
            'name' => 'Usuário',
            'address' => 'Rua Teste',
            'cpf_hash' => CpfHasher::hash($cpf),
            'email' => $email,
            'phone' => '1111',
            'password' => Hash::make('password'),
            'points' => 0,
        ]);
    }
}
