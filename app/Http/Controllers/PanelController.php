<?php

namespace App\Http\Controllers;

use App\Services\ConsultasService;
use App\Services\GestionService;
use App\Support\Vista;
use Illuminate\Http\Request;
use Throwable;

class PanelController extends Controller
{
    public function __construct(private ConsultasService $consultas, private GestionService $gestion) {}

    public function empresarial(Request $request)
    {
        try {
            [$indicadores, $registros] = $this->consultas->panel($request->user());
            $leyenda = 'Consultas recientes';
            $vacio = 'Todavía no tienes consultas. Registra una pregunta o explora un ejemplo.';
            return view('aplicacion.panel', compact('indicadores', 'registros', 'leyenda', 'vacio'));
        } catch (Throwable $error) {
            return $this->fallo($error, 'No se pudo cargar el panel.', 'presentacion/index.html');
        }
    }

    public function plataforma()
    {
        try {
            return view('plataforma.panel', ['indicadores' => $this->gestion->indicadores()]);
        } catch (Throwable $error) {
            return $this->fallo($error, 'No se pudo cargar el panel general.', 'presentacion/index.html');
        }
    }

    public function perfil()
    {
        return view('aplicacion.perfil', ['cuenta' => Vista::cuenta()]);
    }
}
