<?php

namespace App\Models\Economia;

use App\Models\Administracion\Evidencia;
use Illuminate\Database\Eloquent\Model;

class FlujoEfectivo extends Model
{
    protected $table = 'flujos_efectivo';

    protected $fillable = [
        'alternativa_inversion_id',
        'evidencia_id',
        'periodo',
        'tipo',
        'concepto',
        'descripcion',
        'monto',
        'clasificacion_dato',
        'justificacion',
        'fecha_referencia',
    ];

    protected $casts = [
        'periodo' => 'integer',
        'monto' => 'decimal:2',
        'fecha_referencia' => 'date',
    ];

    public function alternativaInversion()
    {
        return $this->belongsTo(
            AlternativaInversion::class,
            'alternativa_inversion_id'
        );
    }

    public function evidencia()
    {
        return $this->belongsTo(
            Evidencia::class,
            'evidencia_id'
        );
    }
}
