<?php

namespace App\Http\Controllers\Economia;

use App\Http\Controllers\Controller;
use App\Models\Economia\EvaluacionEconomica;
use Barryvdh\DomPDF\Facade\Pdf;

class ReporteEconomicoController extends Controller
{
    public function evaluacion(EvaluacionEconomica $evaluacion)
    {
        $evaluacion->load(
            'alternativaInversion.estudioInversion.empresa'
        );

        $alternativa = $evaluacion->alternativaInversion;
        $estudio = $alternativa->estudioInversion;

        $pdf = Pdf::loadView(
            'economia.reportes.evaluacion',
            compact('evaluacion', 'alternativa', 'estudio')
        )->setPaper('a4', 'portrait');

        return $pdf->download(
            'Evaluacion-Economica-' . $evaluacion->id . '.pdf'
        );
    }
}
