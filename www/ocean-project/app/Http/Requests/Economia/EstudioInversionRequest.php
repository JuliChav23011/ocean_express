<?php

namespace App\Http\Requests\Economia;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Models\Economia\EstudioInversion;
use App\Models\Administracion\Evidencia;

class EstudioInversionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $estudio = $this->route('estudio');

        $codigoUnico = Rule::unique(
            'estudios_inversion',
            'codigo'
        )->where('empresa_id', $this->input('empresa_id'));

        if ($estudio) {
            $codigoUnico->ignore($estudio->id);
        }

        return [
            'empresa_id' => [
                'required',
                'exists:empresas,id'
            ],
            'codigo' => [
                'required',
                'string',
                'max:30',
                $codigoUnico
            ],
            'nombre' => 'required|string|max:200',
            'descripcion' => 'nullable|string',
            'objetivo' => 'nullable|string',
            'fecha_estudio' => 'required|date',
            'horizonte_anios' => 'required|integer|min:1',
            'tasa_descuento' => 'required|numeric|min:0|max:9999.9999',
            'tasa_impuesto' => 'required|numeric|min:0|max:100',
            'tasa_inflacion' => 'required|numeric|min:0|max:9999.9999',
            'moneda' => 'required|string|size:3',
            'estado' => 'required|in:borrador,en_evaluacion,finalizado',
            'supuestos' => 'nullable|string',
            'observaciones' => 'nullable|string',
        ];
    }

    public function messages(): array
    {
        return [
            'codigo.unique' => 'El código del estudio ya está registrado para esta empresa.',
        ];
    }
}
