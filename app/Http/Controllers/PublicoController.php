<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class PublicoController extends Controller
{
    public function inicio(): View
    {
        return view('publico.inicio');
    }

    public function pagina(string $pagina): View
    {
        return view('publico.' . $pagina);
    }
}
