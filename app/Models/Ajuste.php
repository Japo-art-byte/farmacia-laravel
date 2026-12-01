<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Ajuste extends Model
{
    protected $fillable = [
        'nombre',
        'descripcion',
        'direccion',
        'telefono',
        'email',
        'divisa',
        'logo',
        'web',
    ];

    protected function logoUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            $tieneLogo = array_key_exists('tiene_logo', $this->attributes)
                ? (bool) $this->tiene_logo
                : is_string($this->logo) && $this->logo !== '';

            if (! $tieneLogo) {
                return null;
            }

            $version = $this->updated_at?->getTimestamp();

            return route('admin.ajustes.logo', $version === null ? [] : ['v' => $version]);
        });
    }
}
