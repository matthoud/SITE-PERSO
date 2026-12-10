<?php

namespace Tests\Feature\Portal;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_an_admin_account(): void
    {
        $this->artisan('portal:create-admin', ['--name' => 'Admin', '--email' => 'admin@example.test'])
            ->expectsQuestion('Mot de passe', 'un-mot-de-passe-long')
            ->expectsQuestion('Confirmation du mot de passe', 'un-mot-de-passe-long')
            ->assertSuccessful();

        $user = User::query()->where('email', 'admin@example.test')->firstOrFail();
        $this->assertSame(UserRole::Admin, $user->role);
        $this->assertTrue(Hash::check('un-mot-de-passe-long', $user->password));
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_it_promotes_an_existing_account(): void
    {
        $user = User::factory()->editor()->create(['email' => 'editor@example.test']);

        $this->artisan('portal:create-admin', ['--email' => 'editor@example.test'])
            ->expectsQuestion('Mot de passe', 'un-mot-de-passe-long')
            ->expectsQuestion('Confirmation du mot de passe', 'un-mot-de-passe-long')
            ->assertSuccessful();

        $this->assertSame(UserRole::Admin, $user->fresh()?->role);
        $this->assertSame(1, User::query()->count());
    }

    public function test_it_refuses_a_short_or_mismatched_password(): void
    {
        $this->artisan('portal:create-admin', ['--name' => 'Admin', '--email' => 'admin@example.test'])
            ->expectsQuestion('Mot de passe', 'court')
            ->expectsQuestion('Confirmation du mot de passe', 'autre')
            ->assertFailed();

        $this->assertSame(0, User::query()->count());
    }
}
