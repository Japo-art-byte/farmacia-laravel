<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class InspeccionTecnica extends Model
{
    use HasFactory;

    protected $table = 'inspecciones_tecnicas';

    public const RESULTADOS = [
        'aprobado' => 'Aprobado',
        'observado' => 'Observado',
        'rechazado' => 'Rechazado',
    ];

    protected $fillable = [
        'producto_id',
        'fecha',
        'inspector',
        'resultado',
        'descripcion',
        'hallazgos',
        'recomendaciones',
    ];

    protected function fecha(): Attribute
    {
        return Attribute::make(
            get: function (?string $valor): ?CarbonInterface {
                return filled($valor) ? Carbon::parse($valor) : null;
            },
            set: function ($valor): ?string {
                return filled($valor) ? Carbon::parse($valor)->toDateString() : null;
            },
        );
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    public function resumen(): string
    {
        $detalles = array_filter([
            $this->descripcion,
            $this->hallazgos,
            $this->recomendaciones,
        ], fn ($detalle): bool => filled($detalle));

        $texto = trim(implode(' · ', $detalles));

        $etiqueta = self::RESULTADOS[$this->resultado] ?? 'Desconocido';

        return $etiqueta.': '.($texto !== '' ? $texto : 'Sin observaciones registradas');
    }
}
