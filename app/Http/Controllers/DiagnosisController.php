<?php

namespace App\Http\Controllers;

use App\Models\Agency;
use App\Pntp\Diagnosis;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/** Diagnóstico de transparência em PDF, para entregar ao órgão. */
class DiagnosisController extends Controller
{
    public function __invoke(Request $request, Agency $agency, Diagnosis $diagnosis): Response
    {
        $data = $diagnosis->build($agency) + ['consultant' => $request->user(), 'generatedAt' => now()];
        $html = view('diagnosis.pdf', $data)->render();

        $options = new Options;
        $options->setIsRemoteEnabled(false);
        $options->setDefaultFont('DejaVu Sans');
        $options->setChroot(public_path());
        $pdf = new Dompdf($options);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4');
        $pdf->render();
        $canvas = $pdf->getCanvas();
        $canvas->page_text(520, 815, 'Página {PAGE_NUM} de {PAGE_COUNT}', null, 7, [0.36, 0.42, 0.44]);

        $name = 'diagnostico-transparencia-'.Str::slug($agency->name).'.pdf';

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($request->boolean('baixar') ? 'attachment' : 'inline').'; filename="'.$name.'"',
        ]);
    }
}
