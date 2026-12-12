<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateUserCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_manager(): void
    {
        $this->artisan('user:create', ['name' => 'Mona Reed', 'email' => 'mona@example.com', '--manager' => true])
            ->expectsQuestion('Password', 'correct-horse')
            ->expectsQuestion('Repeat the password', 'correct-horse')
            ->assertSuccessful();

        $user = User::query()->where('email', 'mona@example.com')->firstOrFail();
        $this->assertTrue($user->isManager());
        $this->assertTrue(Hash::check('correct-horse', $user->password));
    }

    public function test_users_are_operators_by_default(): void
    {
        $this->artisan('user:create', ['name' => 'Omar Lane', 'email' => 'omar@example.com'])
            ->expectsQuestion('Password', 'correct-horse')
            ->expectsQuestion('Repeat the password', 'correct-horse')
            ->assertSuccessful();

        $this->assertFalse(User::query()->firstOrFail()->isManager());
    }

    public function test_it_rejects_invalid_input(): void
    {
        $this->artisan('user:create', ['name' => 'Omar Lane', 'email' => 'nope'])
            ->expectsQuestion('Password', 'correct-horse')
            ->expectsQuestion('Repeat the password', 'different')
            ->expectsOutput('The email must be a valid email address.')
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }
}
