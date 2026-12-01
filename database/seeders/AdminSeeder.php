<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Garantiza que exista la cuenta de Administrador.
 * Si el usuario ya existe solo le asigna el rol (no toca su contraseña).
 *
 * php artisan db:seed --class=AdminSeeder
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL', 'diego@correo.com');

        $admin = User::firstOrNew(['email' => $email]);

        if (! $admin->exists) {
            $admin->name = 'Administrador';
            $admin->password = env('ADMIN_PASSWORD', 'cambiar-esta-clave');
        }

        $admin->rol = User::ROL_ADMINISTRADOR;
        $admin->save();

        $this->command?->info("Administrador: {$admin->email}");
    }
}
