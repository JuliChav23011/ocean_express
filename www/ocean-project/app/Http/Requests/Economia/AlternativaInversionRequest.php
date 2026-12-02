<?php

namespace App\Http\Requests\Economia;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Models\Economia\EstudioInversion;
use App\Models\Administracion\Evidencia;

class AlternativaInversionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $alternativa = $this->route('alternativa');
        $codigoUnico = Rule::unique(
            'alternativas_inversion',
            'codigo'
        )->where(
            'estudio_inversion_id',
            $this->input('estudio_inversion_id')
        );

        if ($alternativa) {
            $codigoUnico->ignore($alternativa->id);
        }

        return [
            'estudio_inversion_id' => 'required|integer|exists:estudios_inversion,id',

            'evidencia_id' => 'nullable|integer|exists:evidencias,id',

            'codigo' => [
                'required',
                'string',
                'max:20',
                $codigoUnico
            ],

            'nombre' => 'required|string|max:200',

            'descripcion' => 'nullable|string',

            'tipo' => [
                'required',
                Rule::in([
                    'compra_activo',
                    'contratacion_servicio',
                    'otra'
                ])
            ],

            'inversion_inicial' => 'required|numeric|min:0|max:9999999999999.99',

            'costo_operativo_anual' => 'required|numeric|min:0|max:9999999999999.99',

            'ingreso_anual_estimado' => 'required|numeric|min:0|max:9999999999999.99',

            'valor_residual' => 'required|numeric|min:0|max:9999999999999.99',

            'vida_util_anios' => [
                'nullable',
                'required_unless:metodo_depreciacion,no_aplica',
                'integer',
                'min:1',
                'max:2147483647'
            ],

            'metodo_depreciacion' => [
                'required',
                Rule::in([
                    'linea_recta',
                    'suma_digitos',
                    'doble_saldo_decreciente',
                    'no_aplica'
                ])
            ],

            'clasificacion_datos' => [
                'required',
                Rule::in([
                    'real',
                    'estimado',
                    'mixto'
                ])
            ],

            'justificacion' => 'nullable|string',

            'activa' => 'required|boolean',
        ];

    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $datos = $validator->validated();

            if (empty($datos['evidencia_id'])) {
                return;
            }

            $estudio = EstudioInversion::findOrFail(
                $datos['estudio_inversion_id']
            );

            $valida = Evidencia::where('id', $datos['evidencia_id'])
                ->where('empresa_id', $estudio->empresa_id)
                ->exists();

            if (!$valida) {
                $validator->errors()->add(
                    'evidencia_id',
                    'La evidencia debe pertenecer a la misma empresa del estudio.'
                );
            }
        });
    }

    public function messages(): array
    {
        return [
            'codigo.unique' => 'El código de la alternativa ya está registrado para este estudio.',
        ];
    }
}
