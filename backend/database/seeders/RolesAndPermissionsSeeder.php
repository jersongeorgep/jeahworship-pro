<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Every permission in the system, grouped by module.
     * Add new modules here to extend the role editor automatically.
     */
    public const PERMISSIONS = [
        'dashboard' => ['dashboard.view'],
        'users' => [
            'users.view',
            'users.create',
            'users.update',
            'users.delete',
            'users.manage_roles',
        ],
        'roles' => ['roles.view', 'roles.manage'],
        'songs' => [
            'songs.view',
            'songs.create',
            'songs.update',
            'songs.delete',
        ],
        'books' => ['books.view', 'books.manage'],
        'categories' => ['categories.view', 'categories.manage'],
        'ai' => ['ai.ocr', 'ai.translate', 'ai.manage'],
        'notifications' => [
            'notifications.view',
            'notifications.create',
            'notifications.update',
            'notifications.delete',
        ],
        'members' => [
            'members.view',
            'members.update',
            'members.verify',
            'members.activate',
            'members.deactivate',
            'members.delete',
            'members.export',
            'members.consents.manage',
            'members.requests.view',
            'members.requests.resolve',
            'members.audit.view',
        ],
        'marketplace' => [
            'marketplace.products.view',
            'marketplace.products.manage',
            'marketplace.orders.view',
            'marketplace.orders.manage',
            'marketplace.sellers.view',
            'marketplace.sellers.manage',
            'marketplace.withdrawals.view',
            'marketplace.withdrawals.manage',
            'marketplace.reports.view',
            'marketplace.reports.manage',
            'marketplace.settings.view',
            'marketplace.settings.manage',
        ],
        'settings' => ['settings.manage'],
    ];

    public function run(): void
    {
        $guard = config('auth.defaults.guard', 'api');

        foreach (self::PERMISSIONS as $module => $permissions) {
            foreach ($permissions as $permission) {
                Permission::firstOrCreate([
                    'name' => $permission,
                    'guard_name' => $guard,
                ], [
                    'name' => $permission,
                    'guard_name' => $guard,
                ]);
            }
        }

        $all = Permission::where('guard_name', $guard)->get();

        // Super admin bypasses every permission check (Gate::before).
        $superAdmin = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => $guard]);
        $superAdmin->syncPermissions($all);

        $admin = Role::firstOrCreate(['name' => 'admin', 'guard_name' => $guard]);
        $admin->syncPermissions($all);

        $editorModules = ['dashboard', 'songs', 'books', 'categories', 'ai'];
        $editor = Role::firstOrCreate(['name' => 'editor', 'guard_name' => $guard]);
        $editor->syncPermissions(
            $all->filter(fn (Permission $permission) => in_array(
                explode('.', $permission->name)[0],
                $editorModules,
                true
            ))
        );

        foreach (['supplier', 'volunteer', 'user', 'vendor', 'member'] as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => $guard]);
        }

        $this->seedSuperAdmin($guard);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function seedSuperAdmin(string $guard): void
    {
        $email = env('ADMIN_SEED_EMAIL', 'admin@jeahtech.in');
        $password = env('ADMIN_SEED_PASSWORD', 'password');

        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => 'Super Admin',
                'password' => \Illuminate\Support\Facades\Hash::make($password),
                'is_active' => true,
            ]
        );

        if (isset($user->is_active) && ! (bool) $user->is_active) {
            $user->forceFill(['is_active' => true])->save();
        }

        $user->syncRoles(['super-admin']);
    }
}
