<?php

namespace App\Http\Controllers;

use App\Models\Empleado;
use App\Models\Sucursal;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Throwable;

class EmpleadoController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
        ]);
        $search = trim($validated['search'] ?? '');

        return view('admin.empleados.index', [
            'empleados' => Empleado::query()
                ->select([
                    'empleados.id',
                    'empleados.usuario_id',
                    'empleados.sucursal_id',
                    'empleados.nombres',
                    'empleados.apellidos',
                    'empleados.tipo_doc',
                    'empleados.numero_doc',
                    'empleados.telefono',
                    'empleados.direccion',
                    'empleados.profesion',
                    'empleados.fecha_nacimiento',
                    'empleados.genero',
                    'empleados.estado',
                    DB::raw("(empleados.avatar is not null and empleados.avatar <> '') as tiene_avatar"),
                ])
                ->with(['usuario', 'sucursal'])
                ->when($search !== '', function ($query) use ($search): void {
                    $query->where(function ($query) use ($search): void {
                        $query->where('nombres', 'like', '%'.$search.'%')
                            ->orWhere('apellidos', 'like', '%'.$search.'%')
                            ->orWhere('numero_doc', 'like', '%'.$search.'%')
                            ->orWhere('telefono', 'like', '%'.$search.'%')
                            ->orWhere('profesion', 'like', '%'.$search.'%')
                            ->orWhereHas('usuario', function ($query) use ($search): void {
                                $query->where('name', 'like', '%'.$search.'%')
                                    ->orWhere('email', 'like', '%'.$search.'%');
                            })
                            ->orWhereHas('sucursal', function ($query) use ($search): void {
                                $query->where('nombre', 'like', '%'.$search.'%');
                            });
                    });
                })
                ->orderBy('apellidos')
                ->orderBy('nombres')
                ->paginate(10)
                ->withQueryString(),
            'sucursales' => Sucursal::query()->orderBy('nombre')->get(),
            'search' => $search,
        ]);
    }

    public function avatar(int $empleadoId): Response
    {
        try {
            $avatar = Empleado::query()->whereKey($empleadoId)->value('avatar');
        } catch (Throwable) {
            return self::imagenRespaldo('Avatar');
        }

        if (! is_string($avatar) || $avatar === '') {
            abort(404);
        }

        if (! str_starts_with($avatar, 'data:')) {
            return self::imagenRespaldo('Avatar');
        }

        if (! preg_match('/^data:([a-z0-9+\/.-]+);base64,(.+)$/s', $avatar, $coincidencias)) {
            abort(404);
        }

        $mime = in_array($coincidencias[1], ['image/jpeg', 'image/png', 'image/webp', 'image/svg+xml'], true)
            ? $coincidencias[1]
            : 'application/octet-stream';

        $contenido = base64_decode($coincidencias[2], true);
        if ($contenido === false || $contenido === '') {
            abort(404);
        }

        return response($contenido, 200)
            ->header('Content-Type', $mime)
            ->header('Cache-Control', 'public, max-age=60')
            ->header('X-Content-Type-Options', 'nosniff')
            ->header('Content-Security-Policy', "default-src 'none'");
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateEmployeeData($request);
        $avatarSubido = $request->file('avatar');
        $email = $validated['email'];
        unset($validated['email']);

        DB::transaction(function () use ($validated, $email, $avatarSubido): void {
            $role = Role::query()->firstOrCreate([
                'name' => 'Empleado',
                'guard_name' => 'web',
            ]);
            $usuario = User::query()->create([
                'name' => trim($validated['nombres'].' '.$validated['apellidos']),
                'email' => $email,
                'password' => $validated['numero_doc'],
            ]);
            $usuario->assignRole($role);

            if ($avatarSubido !== null) {
                $validated['avatar'] = self::avatarDesdeArchivo($avatarSubido);
            }

            $validated['usuario_id'] = $usuario->id;
            Empleado::query()->create($validated);
        });

        return redirect()
            ->route('admin.empleados.index', array_filter(['search' => $request->input('search')]))
            ->with('success', 'Empleado creado correctamente.');
    }

    public function update(Request $request, Empleado $empleado): RedirectResponse
    {
        $validated = $this->validateEmployeeData($request, $empleado);
        $avatarSubido = $request->file('avatar');
        $email = $validated['email'];
        unset($validated['email']);

        DB::transaction(function () use ($empleado, $validated, $email, $avatarSubido): void {
            $role = Role::query()->firstOrCreate([
                'name' => 'Empleado',
                'guard_name' => 'web',
            ]);
            $empleado->usuario->update([
                'name' => trim($validated['nombres'].' '.$validated['apellidos']),
                'email' => $email,
            ]);
            $empleado->usuario->syncRoles([$role]);

            if ($avatarSubido !== null) {
                $validated['avatar'] = self::avatarDesdeArchivo($avatarSubido);
            } else {
                unset($validated['avatar']);
            }

            $empleado->update($validated);
        });

        return redirect()
            ->route('admin.empleados.index', array_filter(['search' => $request->input('search')]))
            ->with('success', 'Empleado actualizado correctamente.');
    }

    public function destroy(Request $request, Empleado $empleado): RedirectResponse
    {
        $usuario = $empleado->usuario;

        DB::transaction(function () use ($empleado, $usuario): void {
            $usuario->syncRoles([]);
            $empleado->delete();
            $usuario->delete();
        });

        return redirect()
            ->route('admin.empleados.index', array_filter(['search' => $request->input('search')]))
            ->with('success', 'Empleado eliminado correctamente.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateEmployeeData(Request $request, ?Empleado $empleado = null): array
    {
        return $request->validate([
            'sucursal_id' => ['required', 'integer', Rule::exists('sucursales', 'id')],
            'nombres' => ['required', 'string', 'max:255'],
            'apellidos' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($empleado?->usuario_id),
            ],
            'tipo_doc' => ['required', Rule::in(['CI', 'DNI', 'RUC', 'PASAPORTE', 'OTRO'])],
            'numero_doc' => [
                'required',
                'string',
                'max:50',
                Rule::unique('empleados', 'numero_doc')->ignore($empleado?->getKey()),
            ],
            'telefono' => ['nullable', 'string', 'max:50'],
            'direccion' => ['required', 'string'],
            'profesion' => ['required', 'string', 'max:150'],
            'fecha_nacimiento' => ['required', 'date'],
            'genero' => ['required', Rule::in(['M', 'F'])],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg', 'max:2048'],
            'estado' => ['required', Rule::in(['activo', 'inactivo'])],
        ], [], [
            'sucursal_id' => 'sucursal',
            'nombres' => 'nombres',
            'apellidos' => 'apellidos',
            'email' => 'correo electrónico',
            'tipo_doc' => 'tipo de documento',
            'numero_doc' => 'número de documento',
            'telefono' => 'teléfono',
            'direccion' => 'dirección',
            'profesion' => 'profesión',
            'fecha_nacimiento' => 'fecha de nacimiento',
            'genero' => 'género',
            'avatar' => 'avatar',
            'estado' => 'estado',
        ]);
    }

    private static function avatarDesdeArchivo(UploadedFile $archivo): string
    {
        $contenido = $archivo->getContent();

        if ($contenido === '') {
            throw new RuntimeException('No se pudo leer el avatar subido.');
        }

        $contenido = self::optimizarJpeg($contenido) ?: $contenido;

        return 'data:image/jpeg;base64,'.base64_encode($contenido);
    }

    private static function optimizarJpeg(string $contenido): ?string
    {
        if (! function_exists('imagecreatefromstring') || ! function_exists('imagejpeg') || ! function_exists('imagecreatetruecolor')) {
            return null;
        }

        $origen = @imagecreatefromstring($contenido);
        if ($origen === false) {
            return null;
        }

        $ancho = imagesx($origen);
        $alto = imagesy($origen);
        $factor = min(1, 1200 / max($ancho, $alto));

        if ($factor < 1) {
            $nuevoAncho = max(1, (int) round($ancho * $factor));
            $nuevoAlto = max(1, (int) round($alto * $factor));
            $destino = imagecreatetruecolor($nuevoAncho, $nuevoAlto);
            imagecopyresampled($destino, $origen, 0, 0, 0, 0, $nuevoAncho, $nuevoAlto, $ancho, $alto);
            imagedestroy($origen);
            $origen = $destino;
        }

        ob_start();
        imagejpeg($origen, null, 82);
        $resultado = ob_get_clean();
        imagedestroy($origen);

        return is_string($resultado) && $resultado !== '' ? $resultado : null;
    }
}
