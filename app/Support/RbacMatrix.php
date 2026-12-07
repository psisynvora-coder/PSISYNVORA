<?php

namespace App\Support;

use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RbacMatrix
{
    /**
     * Single source of truth untuk pemetaan Role -> Permission RBAC IEC Parepare.
     *
     * @var array<string, array<int, string>>
     */
    public const ROLE_PERMISSIONS = [
        'Siswa' => [
            'akun.pengaturan.manage',
            'siswa.dashboard.view',
            'siswa.kelas.view',
            'siswa.jadwal.manage',
            'siswa.pembayaran.manage',
            'siswa.antrean.view',
            'siswa.konfirmasi.manage',
        ],
        'Admin' => [
            'akun.pengaturan.manage',
            'admin.dashboard.view',
            'admin.calon-siswa.view',
            'admin.pembayaran.verify',
            'admin.waiting-list.manage',
            'admin.kelas.manage',
            'admin.saw.execute',
            'admin.penempatan.execute',
        ],
        'Owner' => [
            'akun.pengaturan.manage',
            'owner.dashboard.view',
            'owner.tes-penempatan.evaluate',
            'owner.penawaran.manage',
            'owner.kelas.open',
            'owner.aturan.manage',
            'owner.monitoring.view',
            'owner.qris.manage',
            'owner.laporan.view',
            'owner.admin-account.manage',
        ],
    ];

    /**
     * @return array<int, string>
     */
    public static function permissionsForRole(string $roleName): array
    {
        return self::ROLE_PERMISSIONS[$roleName] ?? [];
    }

    /**
     * @return array<int, string>
     */
    public static function allPermissions(): array
    {
        $all = [];
        foreach (self::ROLE_PERMISSIONS as $perms) {
            foreach ($perms as $perm) {
                $all[$perm] = true;
            }
        }

        return array_keys($all);
    }

    public static function syncPermissionsForRole(Role $role): void
    {
        $perms = self::permissionsForRole($role->name);
        if (empty($perms)) {
            return;
        }

        if (!Schema::hasTable('permissions') || !Schema::hasTable('role_has_permissions')) {
            return;
        }

        $guard = $role->guard_name ?: 'web';
        foreach ($perms as $permName) {
            Permission::firstOrCreate([
                'name' => $permName,
                'guard_name' => $guard,
            ]);
        }

        $role->syncPermissions($perms);
    }

    public static function syncAll(): void
    {
        if (!Schema::hasTable('roles') || !Schema::hasTable('permissions') || !Schema::hasTable('role_has_permissions')) {
            return;
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::allPermissions() as $permName) {
            Permission::firstOrCreate([
                'name' => $permName,
                'guard_name' => 'web',
            ]);
        }

        foreach (self::ROLE_PERMISSIONS as $roleName => $perms) {
            $role = Role::firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);
            $role->syncPermissions($perms);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
