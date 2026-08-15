<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserPasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_reset_staff_password(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $assistant = User::factory()->create([
            'role'  => 'assistant',
            'email' => 'asst@clinic.com',
        ]);

        Sanctum::actingAs($admin);

        $this->putJson("/api/v1/users/{$assistant->uuid}/password", [
            'password'              => 'newpass123',
            'password_confirmation' => 'newpass123',
        ])->assertOk();

        $assistant->refresh();
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('newpass123', $assistant->password));
    }

    public function test_admin_cannot_reset_superadmin_password(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $super = User::factory()->create(['role' => 'superadmin']);

        Sanctum::actingAs($admin);

        $this->putJson("/api/v1/users/{$super->uuid}/password", [
            'password'              => 'newpass123',
            'password_confirmation' => 'newpass123',
        ])->assertForbidden();
    }

    public function test_superadmin_can_reset_any_user_password(): void
    {
        $super = User::factory()->create(['role' => 'superadmin']);
        $admin = User::factory()->create(['role' => 'admin']);

        Sanctum::actingAs($super);

        $this->putJson("/api/v1/users/{$admin->uuid}/password", [
            'password'              => 'adminnew99',
            'password_confirmation' => 'adminnew99',
        ])->assertOk();
    }

    public function test_assistant_cannot_reset_passwords(): void
    {
        $assistant = User::factory()->create(['role' => 'assistant']);
        $other = User::factory()->create(['role' => 'doctor']);

        Sanctum::actingAs($assistant);

        $this->putJson("/api/v1/users/{$other->uuid}/password", [
            'password'              => 'newpass123',
            'password_confirmation' => 'newpass123',
        ])->assertForbidden();
    }
}
