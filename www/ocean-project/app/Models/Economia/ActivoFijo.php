<?php

namespace App\Models\Economia;

use Illuminate\Database\Eloquent\Model;
use App\Models\Empresa;
use App\Models\Administracion\Evidencia;

class ActivoFijo extends Model
{
    protected $table = 'activos_fijos';

    protected $guarded = ['id'];

    public function empresa()
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }

    public function evidencia()
    {
        return $this->belongsTo(Evidencia::class, 'evidencia_id');
    }

    public function depreciaciones()
    {
        return $this->hasMany(DepreciacionActivo::class, 'activo_fijo_id');
    }

}
