<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * @var array<string, list<string>>
     */
    private const MODULOS = [
        'dashboard' => ['ver'],
        'ajustes' => ['ver', 'editar'],
        'roles' => ['ver', 'crear', 'editar', 'eliminar'],
        'usuarios' => ['ver', 'crear', 'editar', 'eliminar'],
        'categorias' => ['ver', 'crear', 'editar', 'eliminar'],
        'laboratorios' => ['ver', 'crear', 'editar', 'eliminar'],
        'formas_farmaceuticas' => ['ver', 'crear', 'editar', 'eliminar'],
        'presentaciones' => ['ver', 'crear', 'editar', 'eliminar'],
        'denominaciones' => ['ver', 'crear', 'editar', 'eliminar'],
        'sinonimias' => ['ver', 'crear', 'editar', 'eliminar'],
        'sucursales' => ['ver', 'crear', 'editar', 'eliminar'],
        'empleados' => ['ver', 'crear', 'editar', 'eliminar'],
        'productos' => ['ver', 'crear', 'editar', 'eliminar'],
        'inspecciones_tecnicas' => ['ver', 'crear', 'editar', 'eliminar'],
    ];

    /**
     * Un valor null indica que el rol recibe todos los permisos.
     *
     * @var array<string, list<string>|null>
     */
    private const ROLES = [
        'Super Admin' => null,
        'Administrador' => null,
        'Contador' => [
            'dashboard.ver',
            'productos.ver',
            'inspecciones_tecnicas.ver',
            'empleados.ver',
            'sucursales.ver',
            'categorias.ver',
            'laboratorios.ver',
            'formas_farmaceuticas.ver',
            'presentaciones.ver',
            'denominaciones.ver',
            'sinonimias.ver',
        ],
        'Vendedor' => [
            'dashboard.ver',
            'productos.ver',
            'productos.crear',
            'productos.editar',
            'categorias.ver',
            'laboratorios.ver',
            'formas_farmaceuticas.ver',
            'presentaciones.ver',
            'denominaciones.ver',
            'sinonimias.ver',
        ],
        'Empleado' => [
            'dashboard.ver',
            'productos.ver',
            'categorias.ver',
            'laboratorios.ver',
            'formas_farmaceuticas.ver',
            'presentaciones.ver',
            'denominaciones.ver',
            'sinonimias.ver',
        ],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (self::MODULOS as $modulo => $acciones) {
            foreach ($acciones as $accion) {
                Permission::query()->firstOrCreate([
                    'name' => $modulo.'.'.$accion,
                    'guard_name' => 'web',
                ]);
            }
        }

        foreach (self::ROLES as $nombre => $permisos) {
            $rol = Role::query()->firstOrCreate([
                'name' => $nombre,
                'guard_name' => 'web',
            ]);

            $rol->syncPermissions($permisos ?? $this->todosLosPermisos());
        }
    }

    /**
     * @return list<string>
     */
    private function todosLosPermisos(): array
    {
        return collect(self::MODULOS)
            ->flatMap(fn (array $acciones, string $modulo): array => array_map(
                fn (string $accion): string => $modulo.'.'.$accion,
                $acciones,
            ))
            ->values()
            ->all();
    }
}
