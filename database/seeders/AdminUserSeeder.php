<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = (string) config('services.admin.email', 'admin@laollavegana.com');

        // Nunca sobrescribir la contraseña de un usuario administrador ya existente.
        if (User::query()->where('email', $email)->exists()) {
            return;
        }

        $name = (string) config('services.admin.name', 'Ceci');
        $password = config('services.admin.password');

        $generada = false;

        if (blank($password)) {
            $password = Str::password(16);
            $generada = true;
        }

        User::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make((string) $password),
            'email_verified_at' => now(),
        ]);

        if ($generada && $this->command) {
            $this->command->warn("ADMIN_PASSWORD no estaba definida. Se generó una contraseña aleatoria para {$email}: {$password}");
        }
    }
}
