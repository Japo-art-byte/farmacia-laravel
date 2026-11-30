<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DenominacionComunInternacional extends Model
{
    protected $table = 'denominaciones_comunes_internacionales';

    public $timestamps = false;

    protected $fillable = [
        'nombre',
    ];

    public function sinonimias(): HasMany
    {
        return $this->hasMany(Sinonimia::class, 'denominacion_comun_internacional_id');
    }
}
