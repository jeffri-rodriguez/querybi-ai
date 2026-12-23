<?php

namespace App\Http\Controllers;

use App\Services\ConsultasService;
use App\Services\ReportesService;
use DomainException;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class ReportesController extends Controller
{
    public function __construct(private ReportesService $reportes) {}

    public function index(Request $request)
    {
        $usuario = $request->user();
        $mensaje = $errorFormulario = '';
        $reporte = null;
        $modo = $request->query('accion', 'ver');
        try {
            if ($request->isMethod('post')) {
                $accion = $request->input('accion', '');
                $id = ConsultasService::id($request->input($accion === 'guardar' ? 'consulta' : 'reporte'));
                if ($id === null || !in_array($accion, ['guardar', 'editar', 'eliminar'], true)) {
                    throw new DomainException('La acción solicitada no es válida.', 400);
                }
                if ($accion === 'guardar') {
                    $id = $this->reportes->guardar($usuario, $id);
                    return redirect()->route('aplicacion.reportes', ['reporte' => $id], 303)->with('reporte_mensaje', 'El reporte está guardado.');
                }
                if ($accion === 'eliminar') {
                    $this->reportes->eliminar($usuario, $id);
                    return redirect()->route('aplicacion.reportes', status: 303)->with('reporte_mensaje', 'Reporte eliminado.');
                }
                $reporte = $this->reportes->abrir($usuario, $id);
                $modo = 'editar';
                $reporte['titulo'] = $this->texto($request->input('titulo'));
                $reporte['descripcion'] = $this->texto($request->input('descripcion'));
                $largo = mb_strlen($reporte['titulo']);
                if ($largo < 2 || $largo > 150 || str_contains($reporte['titulo'], "\0")) {
                    $errorFormulario = 'Escribe un título de entre 2 y 150 caracteres.';
                } elseif (($request->input('descripcion') !== null && !is_string($request->input('descripcion')))
                    || strlen($reporte['descripcion']) > 65535 || !preg_match('//u', $reporte['descripcion']) || str_contains($reporte['descripcion'], "\0")) {
                    $errorFormulario = 'Revisa el texto de la descripción.';
                } else {
                    $this->reportes->editar($usuario, $id, $reporte['titulo'], $reporte['descripcion']);
                    return redirect()->route('aplicacion.reportes', ['reporte' => $id], 303)->with('reporte_mensaje', 'Reporte actualizado.');
                }
            } else {
                if ($request->query->has('descargar')) {
                    $id = ConsultasService::id($request->query('descargar'));
                    if ($id === null) throw new DomainException('El identificador de descarga no es válido.', 400);
                    return $this->csv($this->reportes->abrir($usuario, $id));
                }
                if (!in_array($modo, ['ver', 'editar', 'confirmar'], true)) {
                    throw new DomainException('La acción solicitada no es válida.', 400);
                }
                if ($modo !== 'ver' || $request->query->has('reporte')) {
                    $id = ConsultasService::id($request->query('reporte'));
                    if ($id === null) throw new DomainException('El identificador del reporte no es válido.', 400);
                    $reporte = $this->reportes->abrir($usuario, $id);
                }
                $mensaje = (string) $request->session()->pull('reporte_mensaje', '');
            }
            $listado = $modo === 'ver' ? $this->reportes->listar($usuario) : [];
            if ($listado && $reporte === null) {
                $reporte = $this->reportes->abrir($usuario, (int) $listado[0]['id']);
            }
            $idReporte = (int) ($reporte['id'] ?? 0);
            $unidad = ($reporte['metodo_ia'] ?? null) !== null ? null : match ($reporte['columnas'][1] ?? '') {
                'Ventas (S/)' => 'soles', 'Unidades' => 'unidades', default => null,
            };
            return response()->view('aplicacion.reportes', compact('mensaje', 'errorFormulario', 'reporte', 'modo', 'listado', 'idReporte', 'unidad'),
                $errorFormulario === '' ? 200 : 422);
        } catch (DomainException $error) {
            return $this->error($error->getCode(), 'No se pudo abrir el reporte', $error->getMessage(), 'presentacion/aplicacion/reportes.php');
        } catch (Throwable $error) {
            return $this->fallo($error, 'No se pudo consultar o guardar el reporte.', 'presentacion/aplicacion/reportes.php');
        }
    }

    private function celdaCsv(mixed $valor): string
    {
        $texto = (string) $valor;
        if (is_string($valor) && !preg_match('/\A-?[0-9]+(?:\.[0-9]+)?\z/', $texto)
            && preg_match('/\A[\p{Z}\s]*(?:[=+@\-＝＋＠－]|[\t\r\n])/u', $texto)) {
            return "'" . $texto;
        }
        return $texto;
    }

    private function csv(array $reporte)
    {
        return response()->streamDownload(function () use ($reporte) {
            $flujo = fopen('php://output', 'wb');
            if ($flujo === false) throw new RuntimeException('No se pudo abrir la salida de CSV.');
            fwrite($flujo, "\xEF\xBB\xBF");
            fputcsv($flujo, array_map($this->celdaCsv(...), $reporte['columnas']), ',', '"', '');
            foreach ($reporte['filas'] as $fila) {
                fputcsv($flujo, array_map($this->celdaCsv(...), $fila), ',', '"', '');
            }
            fclose($flujo);
        }, 'reporte-querybi-' . $reporte['id'] . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'X-Content-Type-Options' => 'nosniff']);
    }
}
