<?php

namespace Tests\Feature\Portal;

use App\Models\User;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_non_admin_account_is_refused_by_the_server(): void
    {
        $this->actingAs(User::factory()->editor()->create())
            ->get(route('dashboard'))
            ->assertForbidden();
    }

    public function test_the_role_cannot_be_mass_assigned(): void
    {
        $this->assertNotContains('role', (new User)->getFillable());

        $this->expectException(MassAssignmentException::class);
        new User(['name' => 'X', 'email' => 'x@example.test', 'password' => 'secret', 'role' => 'admin']);
    }

    public function test_public_registration_is_disabled(): void
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_the_visitor_ip_comes_from_a_trusted_proxy_only(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->withHeader('X-Forwarded-For', '203.0.113.7')
            ->get('/up')
            ->assertOk();
        $this->assertSame('203.0.113.7', request()->ip());

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.20'])
            ->withHeader('X-Forwarded-For', '203.0.113.7')
            ->get('/up');
        $this->assertSame('198.51.100.20', request()->ip());
    }
}
