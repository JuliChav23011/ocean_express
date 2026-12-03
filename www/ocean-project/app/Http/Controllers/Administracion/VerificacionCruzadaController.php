<?php

namespace App\Http\Controllers\Administracion;

use App\Http\Controllers\Controller;
use App\Models\Economia\AlternativaInversion;
use App\Services\Economia\EvaluacionEconomicaService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class VerificacionCruzadaController extends Controller
{
    public function datos(Request $request): array
    {
        $alternativas = AlternativaInversion::orderBy('codigo')->get();

        $alternativa = null;
        $resultado = null;
        $error = null;

        if ($request->filled('alternativa_id')) {

            $alternativa = $alternativas->firstWhere(
                'id',
                (int) $request->query('alternativa_id')
            );

            if (!$alternativa) {
                $error = 'La alternativa seleccionada no existe.';
            } else {
                try {
                    $resultado = app(
                        EvaluacionEconomicaService::class
                    )->calcular($alternativa);

                } catch (ValidationException $e) {
                    $error = implode(
                        ' ',
                        $e->errors()['alternativa'] ?? ['Error de validación.']
                    );

                } catch (\Throwable $e) {
                    report($e);
                    $error = 'No fue posible calcular la alternativa.';
                }
            }
        }

        return compact(
            'alternativas',
            'alternativa',
            'resultado',
            'error'
        );
    }
}
