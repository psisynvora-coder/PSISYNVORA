<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\RbacMatrix;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class RbacPermissionEnforcementTest extends TestCase
{
    use RefreshDatabase;

    private function makeUserWithRole(string $roleName, string $username): User
    {
        $user = User::create([
            'name' => $roleName . ' ' . $username,
            'username' => $username,
            'email' => $username . '@iec.test',
            'email_verified_at' => now(),
            'status' => 'aktif',
            'password' => Hash::make('Password@123'),
        ]);
        $user->assignRole($roleName);

        return $user;
    }

    public function test_role_permission_seeder_populates_complete_rbac_matrix_and_enforces_cross_role_403(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $this->assertSame(count(RbacMatrix::allPermissions()), Permission::count());

        foreach (RbacMatrix::ROLE_PERMISSIONS as $roleName => $expectedPerms) {
            $role = Role::findByName($roleName, 'web');
            $this->assertCount(count($expectedPerms), $role->permissions);
            foreach ($expectedPerms as $perm) {
                $this->assertTrue($role->hasPermissionTo($perm), "Role {$roleName} harus memiliki permission {$perm}");
            }
        }

        $siswa = $this->makeUserWithRole('Siswa', 'rbac_siswa');
        $admin = $this->makeUserWithRole('Admin', 'rbac_admin');
        $owner = $this->makeUserWithRole('Owner', 'rbac_owner');

        // Akses sah sesuai role & permission
        $this->actingAs($siswa)->get(route('siswa.dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('admin.proses-saw'))->assertOk();
        $this->actingAs($owner)->get(route('owner.dashboard'))->assertOk();
        $this->actingAs($owner)->get(route('owner.pengaturan-qris'))->assertOk();
        $this->actingAs($owner)->get(route('owner.laporan'))->assertOk();
        $this->actingAs($owner)->get(route('owner.admins.index'))->assertOk();

        // Akses lintas role ditolak 403
        $this->actingAs($siswa)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($siswa)->get(route('owner.dashboard'))->assertForbidden();
        $this->actingAs($admin)->get(route('owner.pengaturan-qris'))->assertForbidden();
        $this->actingAs($admin)->get(route('owner.laporan'))->assertForbidden();
        $this->actingAs($admin)->get(route('owner.admins.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('owner.tes-penempatan'))->assertForbidden();
        $this->actingAs($owner)->get(route('admin.proses-saw'))->assertForbidden();
        $this->actingAs($owner)->get(route('admin.verifikasi-pembayaran'))->assertForbidden();
    }

    public function test_revoking_granular_permission_blocks_route_even_when_role_is_still_assigned(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $admin = $this->makeUserWithRole('Admin', 'rbac_admin_revoke');
        $this->actingAs($admin)->get(route('admin.proses-saw'))->assertOk();

        // Cabut 1 permission granular saja dari role Admin
        $roleAdmin = Role::findByName('Admin', 'web');
        $roleAdmin->revokePermissionTo('admin.saw.execute');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // User masih ber-role Admin, bisa buka dashboard Admin, tapi diblokir 403 pada Proses SAW
        $freshAdmin = $admin->fresh();
        $this->assertTrue($freshAdmin->hasRole('Admin'));
        $this->actingAs($freshAdmin)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($freshAdmin)->get(route('admin.proses-saw'))->assertForbidden();
    }
}
