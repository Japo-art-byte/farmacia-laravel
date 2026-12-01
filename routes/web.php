<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AjusteController;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\DenominacionController;
use App\Http\Controllers\EmpleadoController;
use App\Http\Controllers\FormaFarmaceuticaController;
use App\Http\Controllers\InspeccionTecnicaController;
use App\Http\Controllers\LaboratorioController;
use App\Http\Controllers\PresentacionController;
use App\Http\Controllers\ProductosController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SinonimiaController;
use App\Http\Controllers\SucursalController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route(auth()->check() ? 'home' : 'login');
});

Auth::routes();

Route::get('/home', [Admin::class, 'index'])
    ->name('home')
    ->middleware(['auth', 'permission:dashboard.ver']);
Route::get('/admin', [Admin::class, 'index'])
    ->name('admin.index')
    ->middleware(['auth', 'permission:dashboard.ver']);

// rutas para los ajustes
Route::get('/admin/ajustes', [AjusteController::class, 'index'])
    ->name('admin.ajustes.index')
    ->middleware(['auth', 'permission:ajustes.ver']);
Route::get('/admin/ajustes/logo', [AjusteController::class, 'logo'])
    ->name('admin.ajustes.logo')
    ->middleware(['auth', 'permission:ajustes.ver']);
Route::post('/admin/ajustes/create', [AjusteController::class, 'store'])
    ->name('admin.ajustes.store')
    ->middleware(['auth', 'permission:ajustes.editar']);

Route::middleware(['auth', 'permission:roles.ver'])
    ->prefix('admin/roles')
    ->name('admin.roles.')
    ->controller(RoleController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store')->middleware('permission:roles.crear');
        Route::put('/{role}', 'update')->name('update')->middleware('permission:roles.editar');
        Route::delete('/{role}', 'destroy')->name('destroy')->middleware('permission:roles.eliminar');
    });

Route::middleware(['auth', 'permission:usuarios.ver'])
    ->prefix('admin/usuarios')
    ->name('admin.users.')
    ->controller(UserController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/password-requests/{passwordChangeRequest}/approve', 'approvePasswordChangeRequest')
            ->name('password_requests.approve');
        Route::post('/password-requests/{passwordChangeRequest}/reject', 'rejectPasswordChangeRequest')
            ->name('password_requests.reject');
        Route::post('/', 'store')->name('store')->middleware('permission:usuarios.crear');
        Route::put('/{user}', 'update')->name('update')->middleware('permission:usuarios.editar');
        Route::delete('/{user}', 'destroy')->name('destroy')->middleware('permission:usuarios.eliminar');
    });

Route::middleware(['auth', 'permission:categorias.ver'])
    ->prefix('admin/categorias')
    ->name('admin.categorias.')
    ->controller(CategoriaController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store')->middleware('permission:categorias.crear');
        Route::put('/{categoria}', 'update')->name('update')->middleware('permission:categorias.editar');
        Route::delete('/{categoria}', 'destroy')->name('destroy')->middleware('permission:categorias.eliminar');
    });

Route::middleware(['auth', 'permission:sucursales.ver'])
    ->prefix('admin/sucursales')
    ->name('admin.sucursales.')
    ->controller(SucursalController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store')->middleware('permission:sucursales.crear');
        Route::put('/{sucursal}', 'update')->name('update')->middleware('permission:sucursales.editar');
        Route::delete('/{sucursal}', 'destroy')->name('destroy')->middleware('permission:sucursales.eliminar');
    });

// ruta para laboratorio
Route::middleware(['auth', 'permission:laboratorios.ver'])
    ->prefix('admin/laboratorio')
    ->name('admin.laboratorio.')
    ->controller(LaboratorioController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store')->middleware('permission:laboratorios.crear');
        Route::put('/{laboratorio}', 'update')->name('update')->middleware('permission:laboratorios.editar');
        Route::delete('/{laboratorio}', 'destroy')->name('destroy')->middleware('permission:laboratorios.eliminar');
    });

Route::middleware(['auth', 'permission:formas_farmaceuticas.ver'])
    ->prefix('admin/formas-farmaceuticas')
    ->name('admin.formas_farmaceuticas.')
    ->controller(FormaFarmaceuticaController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store')->middleware('permission:formas_farmaceuticas.crear');
        Route::put('/{formaFarmaceutica}', 'update')->name('update')->middleware('permission:formas_farmaceuticas.editar');
        Route::delete('/{formaFarmaceutica}', 'destroy')->name('destroy')->middleware('permission:formas_farmaceuticas.eliminar');
    });

Route::middleware(['auth', 'permission:presentaciones.ver'])
    ->prefix('admin/presentaciones')
    ->name('admin.presentaciones.')
    ->controller(PresentacionController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store')->middleware('permission:presentaciones.crear');
        Route::put('/{presentacion}', 'update')->name('update')->middleware('permission:presentaciones.editar');
        Route::delete('/{presentacion}', 'destroy')->name('destroy')->middleware('permission:presentaciones.eliminar');
    });

Route::middleware(['auth', 'permission:denominaciones.ver'])
    ->prefix('admin/denominaciones')
    ->name('admin.denominaciones.')
    ->controller(DenominacionController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store')->middleware('permission:denominaciones.crear');
        Route::post('/{denominacion}/sinonimias', 'storeSinonimia')->name('sinonimias.store')->middleware('permission:sinonimias.crear');
        Route::put('/{denominacion}/sinonimias/{sinonimia}', 'updateSinonimia')->name('sinonimias.update')->middleware('permission:sinonimias.editar');
        Route::delete('/{denominacion}/sinonimias/{sinonimia}', 'destroySinonimia')->name('sinonimias.destroy')->middleware('permission:sinonimias.eliminar');
        Route::put('/{denominacion}', 'update')->name('update')->middleware('permission:denominaciones.editar');
        Route::delete('/{denominacion}', 'destroy')->name('destroy')->middleware('permission:denominaciones.eliminar');
    });

Route::middleware(['auth', 'permission:sinonimias.ver'])
    ->prefix('admin/sinonimias')
    ->name('admin.sinonimias.')
    ->controller(SinonimiaController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store')->middleware('permission:sinonimias.crear');
        Route::put('/{sinonimia}', 'update')->name('update')->middleware('permission:sinonimias.editar');
        Route::delete('/{sinonimia}', 'destroy')->name('destroy')->middleware('permission:sinonimias.eliminar');
    });

Route::middleware(['auth', 'permission:inspecciones_tecnicas.ver'])
    ->prefix('admin/inspecciones-tecnicas')
    ->name('admin.inspecciones_tecnicas.')
    ->controller(InspeccionTecnicaController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store')->middleware('permission:inspecciones_tecnicas.crear');
        Route::put('/{inspeccion}', 'update')->name('update')->middleware('permission:inspecciones_tecnicas.editar');
        Route::delete('/{inspeccion}', 'destroy')->name('destroy')->middleware('permission:inspecciones_tecnicas.eliminar');
    });

Route::middleware(['auth', 'permission:empleados.ver'])
    ->prefix('admin/empleados')
    ->name('admin.empleados.')
    ->controller(EmpleadoController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{empleadoId}/avatar', 'avatar')
            ->name('avatar')
            ->whereNumber('empleadoId');
        Route::post('/', 'store')->name('store')->middleware('permission:empleados.crear');
        Route::put('/{empleado}', 'update')->name('update')->middleware('permission:empleados.editar');
        Route::delete('/{empleado}', 'destroy')->name('destroy')->middleware('permission:empleados.eliminar');
    });

Route::middleware(['auth', 'permission:productos.ver'])
    ->prefix('admin/productos')
    ->name('admin.productos.')
    ->controller(ProductosController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{productoId}/imagen', 'imagen')
            ->name('imagen')
            ->whereNumber('productoId');
        Route::post('/', 'store')->name('store')->middleware('permission:productos.crear');
        Route::put('/{producto}', 'update')->name('update')->middleware('permission:productos.editar');
        Route::delete('/{producto}', 'destroy')->name('destroy')->middleware('permission:productos.eliminar');
    });
