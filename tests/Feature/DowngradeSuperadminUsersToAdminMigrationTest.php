<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DowngradeSuperadminUsersToAdminMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_migration_downgrades_legacy_superadmin_accounts_without_deleting_them(): void
    {
        $user = User::factory()->create(['role' => 'superadmin']);
        $migration = require database_path('migrations/2026_11_10_132114_downgrade_superadmin_users_to_admin.php');

        $migration->up();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'role' => 'admin',
        ]);
    }
}
