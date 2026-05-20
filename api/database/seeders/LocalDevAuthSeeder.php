<?php

namespace Database\Seeders;

use App\Enums\UserType;
use Illuminate\Database\Seeder;
use Modules\Authentication\Models\Branch;
use Modules\Authentication\Models\Institute;
use Modules\Authentication\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class LocalDevAuthSeeder extends Seeder
{
    /**
     * Local / QA users for end-to-end login (see SETUP.md).
     * Super Admin: superadmin@gmail.com / password — user_type System Admin, institute_id 1
     * Admin: admin@gmail.com / password — user_type Admin, institute_id 1
     *
     * Runs only when config('app.seed_dev_users') is true (see SEED_DEV_USERS / APP_ENV in .env).
     * Do not enable weak seed users on production.
     */
    public function run(): void
    {
        if (! config('app.seed_dev_users')) {
            return;
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $institute = Institute::query()->updateOrCreate(
            ['id' => 1],
            [
                'name' => 'Local Development Institute',
                'email' => 'dev.institute@local.test',
                'phone' => '0000000000',
                'address' => 'Local',
                'institute_type' => 'School',
                'domain' => 'localhost',
                'platform' => 'WEB',
                'status' => true,
            ]
        );

        Branch::query()->updateOrCreate(
            ['id' => 1],
            [
                'institute_id' => $institute->id,
                'name' => 'Main Branch',
                'status' => 1,
            ]
        );

        $roleLookup = [
            'institute_id' => 1,
            'branch_id' => 1,
        ];

        $superAdminRole = Role::query()->firstOrCreate(
            array_merge([
                'name' => 'Super Admin',
                'guard_name' => 'web',
            ], $roleLookup),
            []
        );

        $adminRole = Role::query()->firstOrCreate(
            array_merge([
                'name' => config('saas.roles.admin', 'Admin'),
                'guard_name' => 'web',
            ], $roleLookup),
            []
        );

        $allPermissionNames = Permission::query()->pluck('name')->all();
        if ($allPermissionNames !== []) {
            $superAdminRole->syncPermissions($allPermissionNames);
            $adminRole->syncPermissions($allPermissionNames);
        }

        $superUser = User::query()->updateOrCreate(
            ['email' => 'superadmin@gmail.com'],
            [
                'institute_id' => 1,
                'branch_id' => 1,
                'name' => 'Super Admin',
                'username' => 'superadmin',
                'phone' => '0000000001',
                'password' => 'password',
                'role_id' => $superAdminRole->id,
                'user_type' => UserType::SystemAdmin->value,
                'status' => 1,
                'email_verified_at' => now(),
            ]
        );
        $superUser->syncRoles([$superAdminRole]);

        $adminUser = User::query()->updateOrCreate(
            ['email' => 'admin@gmail.com'],
            [
                'institute_id' => 1,
                'branch_id' => 1,
                'name' => 'Admin',
                'username' => 'admin',
                'phone' => '0000000002',
                'password' => 'password',
                'role_id' => $adminRole->id,
                'user_type' => UserType::Admin->value,
                'status' => 1,
                'email_verified_at' => now(),
            ]
        );
        $adminUser->syncRoles([$adminRole]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
