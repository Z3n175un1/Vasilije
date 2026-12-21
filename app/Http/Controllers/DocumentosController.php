<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Documentos\DatosDocumentos;
use App\Services\Documentos\EstadisticasDocumentos;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * DOCUMENTOS ("/documentos"): tablero estadistico de unidades.
 *
 * Nivel 1 totales, nivel 2 estadistica por meses, nivel 3 detalle del mes,
 * nivel 4 detalle de una unidad en el mes. El controlador solo arma los
 * datos; la navegacion y las graficas viven en public/js/documentos.
 */
class DocumentosController extends Controller
{
    public function index(Request $request, DatosDocumentos $fuente): View
    {
        $anio = (int) $request->query('anio', (string) now()->year);
        if ($anio < 2000 || $anio > 2100) {
            $anio = (int) now()->year;
        }

        $datos = (new EstadisticasDocumentos($fuente->obtener($anio)))->construir();

        return view('documentos.index', [
            'datos' => $datos,
        ]);
    }
}
