<?php

namespace App\Http\Controllers;

use App\Models\Ajuste;
use App\Models\Empleado;
use App\Models\Sucursal;
use App\Models\User;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class Admin extends Controller
{
    public function index(): View
    {
        $roles = Role::query()
            ->where('guard_name', 'web')
            ->withCount(['users', 'permissions'])
            ->orderBy('name')
            ->limit(5)
            ->get();

        $sucursales = Sucursal::query()
            ->withCount([
                'empleados',
                'empleados as empleados_activos_count' => fn ($query) => $query->where('estado', 'activo'),
            ])
            ->orderByDesc('empleados_count')
            ->orderBy('nombre')
            ->limit(5)
            ->get();

        $totalEmpleados = Empleado::query()->count();
        $empleadosActivos = Empleado::query()->where('estado', 'activo')->count();
        $totalSucursales = Sucursal::query()->count();

        return view('admin.index', [
            'ajuste' => Ajuste::query()
                ->select(['id', 'nombre', 'descripcion', 'direccion', 'telefono', 'email', 'divisa', 'web'])
                ->first(),
            'empleadosRecientes' => Empleado::query()
                ->with('sucursal')
                ->latest()
                ->limit(5)
                ->get(),
            'roles' => $roles,
            'sucursales' => $sucursales,
            'stats' => [
                'usuarios' => User::query()->count(),
                'roles' => Role::query()->where('guard_name', 'web')->count(),
                'permisos' => Permission::query()->where('guard_name', 'web')->count(),
                'empleados' => $totalEmpleados,
                'empleadosActivos' => $empleadosActivos,
                'empleadosInactivos' => $totalEmpleados - $empleadosActivos,
                'sucursales' => $totalSucursales,
                'sucursalesActivas' => Sucursal::query()->where('estado', true)->count(),
            ],
        ]);
    }
}
