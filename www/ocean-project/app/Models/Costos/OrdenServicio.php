<?php

namespace App\Models\Costos;

use App\Models\Empresa;
use Illuminate\Database\Eloquent\Model;

class OrdenServicio extends Model
{
    protected $table = 'ordenes_servicio';

    protected $guarded = ['id'];

    protected $casts = [
        'fecha' => 'date',
        'ingreso_total' => 'decimal:2',
    ];

    public function empresa()
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }

    public function costos()
    {
        return $this->hasMany(CostoServicio::class, 'orden_servicio_id');
    }

    public function totalCostosDirectos(): float
    {
        return round(
            (float) $this->costos()
                ->where('clasificacion', 'directo')
                ->sum('monto'),
            2
        );
    }
}