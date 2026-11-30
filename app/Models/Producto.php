<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Producto extends Model
{
    use HasFactory;

    protected $fillable = [
        'categoria_id',
        'codigo_producto',
        'codigo_barra',
        'sinonimia_id',
        'nombre_comercial',
        'nombre_generico',
        'forma_farmaceutica_id',
        'presentacion_id',
        'concentracion',
        'accion_terapeutica',
        'extras',
        'unidad_medida',
        'usa_receta',
        'laboratorio_id',
        'imagen',
        'imagen_credito',
        'imagen_generada',
    ];

    protected function casts(): array
    {
        return [
            'usa_receta' => 'boolean',
            'imagen_generada' => 'boolean',
            'tiene_imagen' => 'boolean',
        ];
    }

    protected function imagenUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            if (! array_key_exists('imagen', $this->attributes)) {
                return $this->tiene_imagen
                    ? route('admin.productos.imagen', ['productoId' => $this->getKey()])
                    : null;
            }

            $imagen = $this->imagen;

            if (! $imagen) {
                return null;
            }

            if (str_starts_with($imagen, 'data:') || str_starts_with($imagen, 'http') || str_starts_with($imagen, '/')) {
                return $imagen;
            }

            return asset($imagen);
        });
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class);
    }

    public function laboratorio(): BelongsTo
    {
        return $this->belongsTo(Laboratorio::class);
    }

    public function formaFarmaceutica(): BelongsTo
    {
        return $this->belongsTo(FormaFarmaceutica::class);
    }

    public function presentacion(): BelongsTo
    {
        return $this->belongsTo(Presentacion::class);
    }

    public function sinonimia(): BelongsTo
    {
        return $this->belongsTo(Sinonimia::class);
    }

    public function inspeccionesTecnicas(): HasMany
    {
        return $this->hasMany(InspeccionTecnica::class);
    }

    public function ultimaInspeccionTecnica(): HasOne
    {
        return $this->hasOne(InspeccionTecnica::class)->latestOfMany('fecha');
    }

    /**
     * @param  array<string, string|null>  $override
     * @return array<string, string>
     */
    public function contextoImagen(array $override = []): array
    {
        $this->loadMissing([
            'sinonimia.denominacionComunInternacional',
            'formaFarmaceutica',
            'presentacion',
            'laboratorio',
            'ultimaInspeccionTecnica',
        ]);

        return [
            'codigo' => (string) ($override['codigo'] ?? $this->codigo_producto),
            'comercial' => (string) ($override['comercial'] ?? ($this->nombre_comercial ?: ($this->sinonimia?->nombre ?? ''))),
            'denominacion' => (string) ($override['denominacion'] ?? ($this->sinonimia?->denominacionComunInternacional?->nombre ?: $this->nombre_generico)),
            'forma' => (string) ($override['forma'] ?? ($this->formaFarmaceutica?->etiqueta ?? '')),
            'presentacion' => (string) ($override['presentacion'] ?? ($this->presentacion?->nombre ?? '')),
            'concentracion' => (string) ($override['concentracion'] ?? trim($this->concentracion.' '.$this->unidad_medida)),
            'extras' => (string) ($override['extras'] ?? ($this->extras ?? '')),
            'inspeccion' => (string) ($override['inspeccion'] ?? ($this->ultimaInspeccionTecnica?->resumen() ?? '')),
            'laboratorio' => (string) ($override['laboratorio'] ?? ($this->laboratorio?->nombre ?? '')),
        ];
    }

    /**
     * @param  array<string, string|null>  $override
     */
    public function regenerarImagenGenerada(array $override = []): void
    {
        $this->imagen = self::generarImagen($this->contextoImagen($override));
        $this->imagen_generada = true;
        $this->save();
    }

    /**
     * Genera una ilustración vectorial del empaque del producto en formato SVG embebido.
     * Se guarda en la base de datos para que no dependa del filesystem de Wasmer.
     *
     * @param  array<string, string|null>  $contexto
     */
    public static function generarImagen(array $contexto): string
    {
        $comercial = self::valor($contexto, 'comercial', 'Producto sin nombre');
        $denominacion = self::valor($contexto, 'denominacion', 'No especificada');
        $forma = self::valor($contexto, 'forma', 'No especificada');
        $presentacion = self::valor($contexto, 'presentacion', 'No especificada');
        $concentracion = self::valor($contexto, 'concentracion', 'No especificada');
        $extras = self::valor($contexto, 'extras', 'Sin datos adicionales');
        $inspeccion = self::valor($contexto, 'inspeccion', 'Sin inspección registrada');
        $laboratorio = self::valor($contexto, 'laboratorio', 'No especificado');
        $codigo = self::valor($contexto, 'codigo', '—');

        $paleta = self::paleta($comercial);
        $formaNormalizada = self::normalizar($forma);
        $presentacionNormalizada = self::normalizar($presentacion);
        $destino = $presentacionNormalizada !== '' && ! str_contains($presentacionNormalizada, 'no especificada')
            ? $presentacionNormalizada
            : $formaNormalizada;

        $paquete = self::representacionFarmaceutica(
            $destino,
            $comercial,
            $denominacion,
            $concentracion,
            $laboratorio,
            $paleta
        );

        $codigoEscapado = self::escapar($codigo);
        $laboratorioEscapado = self::escapar($laboratorio);
        $presentacionEscapada = self::escapar(mb_strtoupper($presentacion));
        $bloques = implode("\n", [
            self::bloqueTexto('SINONIMIA / NOMBRE COMERCIAL', self::lineas($comercial, 38, 2), 112),
            self::bloqueTexto('DENOMINACIÓN INTERNACIONAL', self::lineas($denominacion, 38, 2), 180),
            self::bloqueTexto('FORMA FARMACÉUTICA / PRESENTACIÓN', self::lineas($forma.' · '.$presentacion, 38, 2), 248),
            self::bloqueTexto('CONCENTRACIÓN', self::lineas($concentracion, 38, 1), 308),
            self::bloqueTexto('EXTRAS', self::lineas($extras, 38, 2), 358),
            self::bloqueTexto('INSPECCIÓN TÉCNICA', self::lineas($inspeccion, 38, 2), 416),
        ]);

        $svg = <<<SVG
        <svg xmlns="http://www.w3.org/2000/svg" width="820" height="520" viewBox="0 0 820 520">
          <defs>
            <linearGradient id="fondo" x1="0" y1="0" x2="1" y2="1">
              <stop offset="0%" stop-color="#0f766e"/>
              <stop offset="100%" stop-color="#0f172a"/>
            </linearGradient>
            <linearGradient id="tarjeta" x1="0" y1="0" x2="0" y2="1">
              <stop offset="0%" stop-color="#ffffff"/>
              <stop offset="100%" stop-color="#f1f5f9"/>
            </linearGradient>
          </defs>
          <rect width="820" height="520" fill="url(#fondo)"/>
          <rect x="18" y="18" width="784" height="484" rx="24" fill="url(#tarjeta)"/>
          <text x="48" y="60" font-family="Inter, Arial, sans-serif" font-size="13" font-weight="700" letter-spacing="2" fill="#0f766e">FICHA DEL PRODUCTO</text>
          <text x="772" y="60" text-anchor="end" font-family="Inter, Arial, sans-serif" font-size="12" font-weight="700" fill="#64748b">{$codigoEscapado}</text>
          <line x1="48" y1="76" x2="772" y2="76" stroke="#cbd5e1" stroke-width="2"/>
          <text x="360" y="98" font-family="Inter, Arial, sans-serif" font-size="12" fill="#64748b">Laboratorio: {$laboratorioEscapado}</text>

          <g transform="translate(48 108)">
            <rect x="0" y="0" width="276" height="312" rx="18" fill="#f8fafc" stroke="#e2e8f0" stroke-width="2"/>
            {$paquete}
            <text x="138" y="298" text-anchor="middle" font-family="Inter, Arial, sans-serif" font-size="12" font-weight="700" letter-spacing="1" fill="#0f766e">{$presentacionEscapada}</text>
          </g>

          {$bloques}
        </svg>
        SVG;

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    /**
     * @param  array<string, string|null>  $contexto
     */
    private static function valor(array $contexto, string $clave, string $porDefecto): string
    {
        $valor = trim((string) ($contexto[$clave] ?? ''));

        return $valor !== '' ? $valor : $porDefecto;
    }

    private static function escapar(string $texto): string
    {
        return htmlspecialchars($texto, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    private static function normalizar(string $texto): string
    {
        return strtr(mb_strtolower($texto), [
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u',
            'à' => 'a', 'è' => 'e', 'ì' => 'i', 'ò' => 'o', 'ù' => 'u',
            'ü' => 'u', 'ñ' => 'n', 'ç' => 'c',
        ]);
    }

    /**
     * @return array<int, string>
     */
    private static function lineas(string $texto, int $maximo, int $limite): array
    {
        $limpio = trim(preg_replace('/\s+/u', ' ', $texto) ?? '');
        if ($limpio === '') {
            return [''];
        }

        $lineas = [];
        $linea = '';
        foreach (preg_split('/\s+/u', $limpio) ?: [] as $palabra) {
            if ($linea !== '' && mb_strlen($linea.' '.$palabra) > $maximo) {
                $lineas[] = $linea;
                $linea = $palabra;

                continue;
            }

            $linea = $linea === '' ? $palabra : $linea.' '.$palabra;
        }

        if ($linea !== '') {
            $lineas[] = $linea;
        }

        $lineas = array_slice($lineas, 0, $limite);
        if (count($lineas) === $limite && mb_strlen(implode(' ', $lineas)) < mb_strlen($limpio)) {
            $ultima = count($lineas) - 1;
            $lineas[$ultima] = mb_substr($lineas[$ultima], 0, max(1, $maximo - 1)).'…';
        }

        return $lineas;
    }

    /**
     * @param  array<int, string>  $lineas
     */
    private static function bloqueTexto(string $etiqueta, array $lineas, int $y): string
    {
        $salida = '<text x="360" y="'.$y.'" font-family="Inter, Arial, sans-serif" font-size="11" font-weight="700" letter-spacing="1" fill="#0f766e">'.self::escapar($etiqueta).'</text>';

        foreach ($lineas as $indice => $linea) {
            $salida .= '<text x="360" y="'.($y + 20 + $indice * 18).'" font-family="Inter, Arial, sans-serif" font-size="15" fill="#0f172a">'.self::escapar($linea).'</text>';
        }

        return $salida;
    }

    /**
     * @param  array<int, string>  $lineas
     */
    private static function textoMultilinea(int $x, int $y, array $lineas, int $size, string $fill, string $anchor = 'start', bool $negrita = true): string
    {
        $salida = '<text x="'.$x.'" y="'.$y.'" text-anchor="'.$anchor.'" font-family="Inter, Arial, sans-serif" font-size="'.$size.'" font-weight="'.($negrita ? '700' : '400').'" fill="'.$fill.'">';

        foreach ($lineas as $indice => $linea) {
            $salida .= '<tspan x="'.$x.'" dy="'.($indice === 0 ? 0 : $size + 4).'">'.self::escapar($linea).'</tspan>';
        }

        return $salida.'</text>';
    }

    /**
     * @param  array{base: string, acento: string}  $paleta
     */
    private static function paleta(string $comercial): array
    {
        $clave = self::normalizar($comercial);
        $colores = [
            'tylenol' => ['base' => '#2563eb', 'acento' => '#dc2626'],
            'advil' => ['base' => '#1d4ed8', 'acento' => '#60a5fa'],
            'amoxil' => ['base' => '#059669', 'acento' => '#34d399'],
            'claritin' => ['base' => '#16a34a', 'acento' => '#a3e635'],
            'prilosec' => ['base' => '#7c3aed', 'acento' => '#c084fc'],
            'glucophage' => ['base' => '#0284c7', 'acento' => '#38bdf8'],
            'redoxon' => ['base' => '#ea580c', 'acento' => '#fbbf24'],
            'nature made d3' => ['base' => '#b45309', 'acento' => '#fbbf24'],
            'nurofen' => ['base' => '#dc2626', 'acento' => '#2563eb'],
            'tempra' => ['base' => '#0f766e', 'acento' => '#f59e0b'],
            'perfalgan' => ['base' => '#0369a1', 'acento' => '#38bdf8'],
            'emergen-c' => ['base' => '#f97316', 'acento' => '#facc15'],
        ];

        foreach ($colores as $nombre => $color) {
            if (str_contains($clave, $nombre)) {
                return $color;
            }
        }

        return ['base' => '#0f766e', 'acento' => '#5eead4'];
    }

    /**
     * @param  array{base: string, acento: string}  $paleta
     */
    private static function representacionFarmaceutica(string $presentacion, string $comercial, string $denominacion, string $concentracion, string $laboratorio, array $paleta): string
    {
        $base = $paleta['base'];
        $acento = $paleta['acento'];
        $marca = self::textoMultilinea(138, 44, self::lineas($comercial, 18, 2), 17, '#0f172a', 'middle');
        $generico = self::textoMultilinea(138, 122, self::lineas($denominacion, 22, 2), 12, $base, 'middle', false);
        $dosis = self::textoMultilinea(138, 162, self::lineas($concentracion, 22, 1), 13, '#0f172a', 'middle');
        $lab = self::textoMultilinea(138, 190, self::lineas($laboratorio, 24, 1), 10, '#64748b', 'middle', false);

        if (str_contains($presentacion, 'bl')) {
            $comprimidos = '';
            foreach ([[30, 108], [74, 108], [118, 108], [30, 146], [74, 146], [118, 146]] as [$x, $y]) {
                $comprimidos .= '<circle cx="'.$x.'" cy="'.$y.'" r="15" fill="#ffffff" stroke="'.$base.'" stroke-width="2"/><line x1="'.($x - 6).'" y1="'.$y.'" x2="'.($x + 6).'" y2="'.$y.'" stroke="#94a3b8" stroke-width="2"/>';
            }

            return '<g transform="translate(0 12)">'
                .'<rect x="12" y="18" width="252" height="200" rx="12" fill="#e2e8f0" stroke="'.$base.'" stroke-width="4"/>'
                .'<rect x="12" y="18" width="252" height="54" rx="12" fill="'.$base.'"/>'
                .'<rect x="12" y="60" width="252" height="12" fill="'.$base.'"/>'
                .$marca.$generico.$dosis.$comprimidos.$lab
                .'</g>';
        }

        if (str_contains($presentacion, 'frasco')) {
            return '<g transform="translate(0 8)">'
                .'<rect x="94" y="18" width="88" height="30" rx="6" fill="'.$base.'"/>'
                .'<rect x="78" y="46" width="120" height="214" rx="24" fill="#ffffff" stroke="'.$base.'" stroke-width="4"/>'
                .'<rect x="86" y="90" width="104" height="108" rx="10" fill="'.$acento.'" opacity="0.2"/>'
                .self::textoMultilinea(138, 76, self::lineas($comercial, 18, 2), 16, $base, 'middle')
                .self::textoMultilinea(138, 130, self::lineas($denominacion, 20, 2), 12, '#0f172a', 'middle', false)
                .self::textoMultilinea(138, 174, self::lineas($concentracion, 20, 1), 13, $base, 'middle')
                .self::textoMultilinea(138, 232, self::lineas($laboratorio, 24, 1), 10, '#64748b', 'middle', false)
                .'</g>';
        }

        if (str_contains($presentacion, 'tubo')) {
            return '<g transform="translate(0 8)">'
                .'<path d="M84 32 L192 32 L180 236 L96 236 Z" fill="#ffffff" stroke="'.$base.'" stroke-width="4"/>'
                .'<rect x="96" y="228" width="84" height="20" rx="5" fill="'.$base.'"/>'
                .'<rect x="94" y="72" width="88" height="104" rx="8" fill="'.$acento.'" opacity="0.2"/>'
                .self::textoMultilinea(138, 66, self::lineas($comercial, 18, 2), 16, $base, 'middle')
                .self::textoMultilinea(138, 116, self::lineas($denominacion, 20, 2), 12, '#0f172a', 'middle', false)
                .self::textoMultilinea(138, 158, self::lineas($concentracion, 20, 1), 13, $base, 'middle')
                .self::textoMultilinea(138, 208, self::lineas($laboratorio, 24, 1), 10, '#64748b', 'middle', false)
                .'</g>';
        }

        if (str_contains($presentacion, 'ampoll')) {
            return '<g transform="translate(0 8)">'
                .'<path d="M122 18 L154 18 L154 66 L148 82 L148 226 Q138 240 128 226 L128 82 L122 66 Z" fill="#ffffff" stroke="'.$base.'" stroke-width="4"/>'
                .'<rect x="128" y="112" width="20" height="70" fill="'.$acento.'" opacity="0.35"/>'
                .self::textoMultilinea(138, 96, self::lineas($comercial, 17, 2), 14, $base, 'middle')
                .self::textoMultilinea(138, 208, self::lineas($concentracion, 18, 1), 11, '#0f172a', 'middle')
                .self::textoMultilinea(138, 250, self::lineas($laboratorio, 24, 1), 10, '#64748b', 'middle', false)
                .'</g>';
        }

        if (str_contains($presentacion, 'sobre') || str_contains($presentacion, 'polvo')) {
            return '<g transform="translate(0 16)">'
                .'<path d="M58 28 L218 28 L208 236 L68 236 Z" fill="#ffffff" stroke="'.$base.'" stroke-width="4"/>'
                .'<path d="M58 28 L72 16 L86 28 L100 16 L114 28 L128 16 L142 28 L156 16 L170 28 L184 16 L198 28 L218 28" fill="none" stroke="'.$base.'" stroke-width="3"/>'
                .'<rect x="74" y="72" width="128" height="104" rx="10" fill="'.$acento.'" opacity="0.22"/>'
                .self::textoMultilinea(138, 62, self::lineas($comercial, 18, 2), 17, $base, 'middle')
                .self::textoMultilinea(138, 116, self::lineas($denominacion, 20, 2), 12, '#0f172a', 'middle', false)
                .self::textoMultilinea(138, 158, self::lineas($concentracion, 20, 1), 13, $base, 'middle')
                .self::textoMultilinea(138, 210, self::lineas($laboratorio, 24, 1), 10, '#64748b', 'middle', false)
                .'</g>';
        }

        return '<g transform="translate(0 12)">'
            .'<rect x="54" y="20" width="168" height="212" rx="12" fill="#ffffff" stroke="'.$base.'" stroke-width="4"/>'
            .'<rect x="54" y="20" width="168" height="52" rx="12" fill="'.$base.'"/>'
            .'<rect x="54" y="62" width="168" height="10" fill="'.$base.'"/>'
            .'<rect x="68" y="92" width="140" height="76" rx="8" fill="'.$acento.'" opacity="0.2"/>'
            .$marca.$generico.$dosis.$lab
            .'</g>';
    }
}
