<?php

namespace Database\Seeders;

use App\Models\Usuario;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        Usuario::updateOrCreate(
            ['usuario' => 'admin'],
            [
                'nombre' => 'Administrador General',
                'contrasena_hash' => Hash::make('Admin123!'),
                'correo' => 'admin@ligabasquetbol.local',
                'rol' => 'superadmin',
                'activo' => true,
                'intentos_fallidos' => 0,
                'bloqueado_hasta' => null,
            ]
        );
    }
}
