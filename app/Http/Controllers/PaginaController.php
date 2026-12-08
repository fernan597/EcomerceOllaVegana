<?php

namespace App\Http\Controllers;

use App\Models\Configuracion;
use Illuminate\View\View;

class PaginaController extends Controller
{
    public function comoComprar(): View
    {
        return view('paginas.como-comprar', [
            'configuracion' => Configuracion::actual(),
        ]);
    }
}
