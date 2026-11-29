<?php

namespace Tests\Feature;

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Permission as PermissionModel;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RolesAndPermissionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_role_and_permission_from_the_enums_exists(): void
    {
        $this->assertEqualsCanonicalizing(
            array_column(UserRole::cases(), 'value'),
            Role::pluck('name')->all(),
        );
        $this->assertEqualsCanonicalizing(
            array_column(Permission::cases(), 'value'),
            PermissionModel::pluck('name')->all(),
        );
    }

    public function test_administrators_hold_every_permission(): void
    {
        $admin = User::factory()->admin()->create();

        foreach (Permission::cases() as $permission) {
            $this->assertTrue($admin->can($permission->value), "Admin is missing {$permission->value}");
        }
    }

    public function test_clients_hold_no_administrative_permission(): void
    {
        $client = User::factory()->client()->create();

        foreach (Permission::cases() as $permission) {
            $this->assertFalse($client->can($permission->value), "Client unexpectedly has {$permission->value}");
        }
    }

    public function test_seeder_is_idempotent(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->assertSame(count(UserRole::cases()), Role::count());
        $this->assertSame(count(Permission::cases()), PermissionModel::count());
    }

    public function test_public_registration_always_creates_a_client(): void
    {
        Notification::fake();

        $this->post(route('register.store'), [
            'name' => 'Kofi Boateng',
            'email' => 'kofi@example.com',
            'password' => 'SecurePass2026',
            'password_confirmation' => 'SecurePass2026',
            'role' => 'admin',
        ]);

        $user = User::where('email', 'kofi@example.com')->firstOrFail();

        $this->assertTrue($user->isClient());
        $this->assertFalse($user->isAdmin());
        Notification::assertSentTo($user, VerifyEmail::class);
    }
}
