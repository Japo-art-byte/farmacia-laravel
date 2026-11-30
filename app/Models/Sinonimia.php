<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sinonimia extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'denominacion_comun_internacional_id',
        'nombre',
    ];

    public function denominacionComunInternacional(): BelongsTo
    {
        return $this->belongsTo(DenominacionComunInternacional::class, 'denominacion_comun_internacional_id');
    }

    public function productos(): HasMany
    {
        return $this->hasMany(Producto::class);
    }
}
