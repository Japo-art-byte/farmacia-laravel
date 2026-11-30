<?php

namespace Database\Seeders;

use App\Models\Empleado;
use App\Models\Sucursal;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class EmpleadoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $central = Sucursal::query()->where('nombre', 'Farmacia Central')->firstOrFail();
        $norte = Sucursal::query()->where('nombre', 'Farmacia Norte')->firstOrFail();

        $empleados = [
            [
                'email' => 'ana.garcia@farmaciademo.com',
                'name' => 'Ana García',
                'nombres' => 'Ana María',
                'apellidos' => 'García López',
                'tipo_doc' => 'DNI',
                'numero_doc' => 'DNI-100001',
                'telefono' => '555-0201',
                'direccion' => 'Av. Central 101',
                'profesion' => 'Química farmacéutica',
                'fecha_nacimiento' => '1994-03-15',
                'genero' => 'F',
                'estado' => 'activo',
                'sucursal_id' => $central->getKey(),
            ],
            [
                'email' => 'juan.perez@farmaciademo.com',
                'name' => 'Juan Pérez',
                'nombres' => 'Juan Carlos',
                'apellidos' => 'Pérez Rojas',
                'tipo_doc' => 'DNI',
                'numero_doc' => 'DNI-100002',
                'telefono' => '555-0202',
                'direccion' => 'Jr. Los Olivos 202',
                'profesion' => 'Técnico en farmacia',
                'fecha_nacimiento' => '1997-07-22',
                'genero' => 'M',
                'estado' => 'activo',
                'sucursal_id' => $central->getKey(),
            ],
            [
                'email' => 'lucia.mendoza@farmaciademo.com',
                'name' => 'Lucía Mendoza',
                'nombres' => 'Lucía Elena',
                'apellidos' => 'Mendoza Silva',
                'tipo_doc' => 'CI',
                'numero_doc' => 'CI-100003',
                'telefono' => '555-0203',
                'direccion' => 'Calle Comercio 303',
                'profesion' => 'Asistente de farmacia',
                'fecha_nacimiento' => '1999-11-05',
                'genero' => 'F',
                'estado' => 'activo',
                'sucursal_id' => $central->getKey(),
            ],
            [
                'email' => 'carlos.ramos@farmaciademo.com',
                'name' => 'Carlos Ramos',
                'nombres' => 'Carlos Andrés',
                'apellidos' => 'Ramos Torres',
                'tipo_doc' => 'DNI',
                'numero_doc' => 'DNI-100004',
                'telefono' => '555-0204',
                'direccion' => 'Av. Norte 404',
                'profesion' => 'Administrador de farmacia',
                'fecha_nacimiento' => '1990-05-18',
                'genero' => 'M',
                'estado' => 'activo',
                'sucursal_id' => $norte->getKey(),
            ],
            [
                'email' => 'maria.flores@farmaciademo.com',
                'name' => 'María Flores',
                'nombres' => 'María Fernanda',
                'apellidos' => 'Flores Díaz',
                'tipo_doc' => 'CI',
                'numero_doc' => 'CI-100005',
                'telefono' => '555-0205',
                'direccion' => 'Pasaje Sur 505',
                'profesion' => 'Química farmacéutica',
                'fecha_nacimiento' => '1993-09-30',
                'genero' => 'F',
                'estado' => 'activo',
                'sucursal_id' => $norte->getKey(),
            ],
            [
                'email' => 'diego.soto@farmaciademo.com',
                'name' => 'Diego Soto',
                'nombres' => 'Diego Alejandro',
                'apellidos' => 'Soto Vargas',
                'tipo_doc' => 'DNI',
                'numero_doc' => 'DNI-100006',
                'telefono' => '555-0206',
                'direccion' => 'Jr. Las Flores 606',
                'profesion' => 'Vendedor de farmacia',
                'fecha_nacimiento' => '2000-01-12',
                'genero' => 'M',
                'estado' => 'activo',
                'sucursal_id' => $norte->getKey(),
            ],
        ];

        foreach ($empleados as $datos) {
            $usuario = User::query()->updateOrCreate(
                ['email' => $datos['email']],
                [
                    'name' => $datos['name'],
                    'password' => Hash::make('Empleado123'),
                ],
            );
            $usuario->assignRole('Empleado');

            Empleado::query()->updateOrCreate(
                ['numero_doc' => $datos['numero_doc']],
                [
                    'usuario_id' => $usuario->getKey(),
                    'sucursal_id' => $datos['sucursal_id'],
                    'nombres' => $datos['nombres'],
                    'apellidos' => $datos['apellidos'],
                    'tipo_doc' => $datos['tipo_doc'],
                    'telefono' => $datos['telefono'],
                    'direccion' => $datos['direccion'],
                    'profesion' => $datos['profesion'],
                    'fecha_nacimiento' => $datos['fecha_nacimiento'],
                    'genero' => $datos['genero'],
                    'avatar' => null,
                    'estado' => $datos['estado'],
                ],
            );
        }
    }
}
