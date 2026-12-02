<?php

namespace App\Http\Requests\Economia;

use Illuminate\Foundation\Http\FormRequest;

class VerificacionEconomicaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $evaluacion = $this->route('evaluacion');

        $campos = [
            'vpn_manual' => ['vpn', 2, 9999999999999999],
            'tir_manual' => ['tir', 4, 999999],
            'caue_manual' => ['caue', 2, 9999999999999999],
            'bc_manual' => ['relacion_beneficio_costo', 4, 99999999],
        ];

        $reglas = [];

        foreach ($campos as $manual => [$campo, $decimales, $maximo]) {
            $reglas[$manual] = $evaluacion->$campo === null
                ? ['prohibited']
                : [
                    'required',
                    'numeric',
                    'decimal:0,' . $decimales,
                    'min:' . (-$maximo),
                    'max:' . $maximo,
                ];
        }

        $reglas['observaciones_verificacion'] = [
            'required', 'string', 'max:3000'
        ];

        return $reglas;
    }
}
