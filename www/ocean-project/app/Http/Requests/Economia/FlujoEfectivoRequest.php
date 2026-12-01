<?php

namespace App\Http\Requests\Economia;

use App\Models\Economia\AlternativaInversion;
use App\Models\Administracion\Evidencia;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FlujoEfectivoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'alternativa_inversion_id' => [
                'required',
                'integer',
                'exists:alternativas_inversion,id'
            ],

            'evidencia_id' => [
                'nullable',
                'integer',
                'exists:evidencias,id'
            ],

            'periodo' => [
                'required',
                'integer',
                'min:0',
                'max:2147483647'
            ],

            'tipo' => [
                'required',
                Rule::in([
                    'ingreso',
                    'egreso',
                    'inversion',
                    'valor_residual',
                    'recuperacion_capital'
                ])
            ],

            'concepto' => [
                'required',
                'string',
                'max:200'
            ],

            'descripcion' => [
                'nullable',
                'string'
            ],

            'monto' => [
                'required',
                'numeric',
                'min:0.01',
                'max:9999999999999.99',
                'decimal:0,2'
            ],

            'clasificacion_dato' => [
                'required',
                Rule::in([
                    'real',
                    'estimado',
                    'calculado'
                ])
            ],

            'justificacion' => [
                'nullable',
                'required_if:clasificacion_dato,estimado,calculado',
                'string'
            ],

            'fecha_referencia' => [
                'nullable',
                'date'
            ]
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {

            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $alternativa = AlternativaInversion::with(
                'estudioInversion'
            )->find($this->alternativa_inversion_id);

            if (!$alternativa) {
                return;
            }

            $estudio = $alternativa->estudioInversion;

            if ((int) $this->periodo > $estudio->horizonte_anios) {
                $validator->errors()->add(
                    'periodo',
                    'El periodo supera el horizonte del estudio.'
                );
            }

            if ($this->filled('evidencia_id')) {

                $evidencia = Evidencia::find(
                    $this->evidencia_id
                );

                if (
                    $evidencia &&
                    $evidencia->empresa_id != $estudio->empresa_id
                ) {
                    $validator->errors()->add(
                        'evidencia_id',
                        'La evidencia debe pertenecer a la empresa del estudio.'
                    );
                }
            }

            if (
                $this->clasificacion_dato === 'real' &&
                !$this->filled('evidencia_id')
            ) {
                $validator->errors()->add(
                    'evidencia_id',
                    'Los datos reales deben contar con una evidencia.'
                );
            }
        });
    }

    public function messages(): array
    {
        return [
            'alternativa_inversion_id.required' =>
                'Seleccione una alternativa de inversion.',

            'periodo.required' =>
                'Ingrese el periodo del flujo.',

            'periodo.min' =>
                'El periodo no puede ser negativo.',

            'tipo.required' =>
                'Seleccione el tipo de movimiento.',

            'concepto.required' =>
                'Ingrese el concepto del movimiento.',

            'monto.required' =>
                'Ingrese el monto del movimiento.',

            'monto.min' =>
                'El monto debe ser mayor que cero.',

            'justificacion.required_if' =>
                'Debe justificar los datos estimados o calculados.'
        ];
    }
}
