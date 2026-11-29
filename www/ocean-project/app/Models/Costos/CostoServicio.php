<?php

namespace App\Models\Costos;

use App\Models\Administracion\Evidencia;

use Illuminate\Database\Eloquent\Model;

class CostoServicio extends Model
{
    protected $table = 'costos_servicio';

    protected $guarded = ['id'];

    protected $casts = [
        'fecha' => 'date',
        'monto' => 'decimal:2',
    ];

    public function ordenServicio()
    {
        return $this->belongsTo(OrdenServicio::class, 'orden_servicio_id');
    }

    public function evidencia()
    {
        return $this->belongsTo(Evidencia::class, 'evidencia_id');
    }

}
