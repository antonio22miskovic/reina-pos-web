<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

/**
 * Crea los super admins iniciales y los roles base del panel admin.
 *
 * Credenciales por defecto:
 *  - admin@reina-pos.com / password
 *  - villalobosantonio79@gmail.com / escampa1234
 *
 * Cambiar passwords en el primer login.
 */
class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $roles = ['super_admin', 'finance', 'support', 'viewer'];
        foreach ($roles as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }

        $admins = [
            [
                'email'    => 'admin@reina-pos.com',
                'name'     => 'Super Admin',
                'password' => 'password',
            ],
            [
                'email'    => 'villalobosantonio79@gmail.com',
                'name'     => 'Antonio Villalobos',
                'password' => 'escampa1234',
            ],
        ];

        foreach ($admins as $data) {
            $admin = User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name'              => $data['name'],
                    'password'          => Hash::make($data['password']),
                    'role'              => 'super_admin',
                    'email_verified_at' => now(),
                ]
            );
            $admin->syncRoles(['super_admin']);
        }
    }
}