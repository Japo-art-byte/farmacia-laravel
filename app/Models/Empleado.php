<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Empleado extends Model
{
    use HasFactory;

    protected $fillable = [
        'usuario_id',
        'sucursal_id',
        'nombres',
        'apellidos',
        'tipo_doc',
        'numero_doc',
        'telefono',
        'direccion',
        'profesion',
        'fecha_nacimiento',
        'genero',
        'avatar',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'fecha_nacimiento' => 'date',
            'tiene_avatar' => 'boolean',
        ];
    }

    protected function avatarUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            $tieneAvatar = array_key_exists('avatar', $this->attributes)
                ? is_string($this->avatar) && $this->avatar !== ''
                : (bool) $this->tiene_avatar;

            if (! $tieneAvatar) {
                return null;
            }

            return route('admin.empleados.avatar', ['empleadoId' => $this->getKey()]);
        });
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class);
    }
}
