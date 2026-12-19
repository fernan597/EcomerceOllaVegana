<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckoutRequest;
use App\Models\Configuracion;
use App\Models\Pedido;
use App\Services\CrearPedidoService;
use App\Services\WhatsAppMessageBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function index(): View
    {
        $fechaMinima = Pedido::fechaMinimaEntrega();
        $fechaMaxima = Pedido::fechaMaximaEntrega();

        return view('checkout.index', [
            'configuracion' => Configuracion::actual(),
            'fechaMinimaEntrega' => $fechaMinima->toDateString(),
            'fechaMaximaEntrega' => $fechaMaxima->toDateString(),
            'fechaMinimaLegible' => $fechaMinima->format('d/m/Y'),
        ]);
    }

    public function store(CheckoutRequest $request, CrearPedidoService $crearPedido): RedirectResponse
    {
        $pedido = $crearPedido->ejecutar($request->validated());

        $request->session()->put('ultimo_pedido_codigo', $pedido->codigo);
        $request->session()->flash('abrir_whatsapp_auto', true);

        return redirect()->route('pedidos.enviado', $pedido->codigo);
    }

    public function enviado(string $codigo, WhatsAppMessageBuilder $waBuilder): View
    {
        $pedido = Pedido::query()
            ->with('items')
            ->where('codigo', $codigo)
            ->firstOrFail();

        $esPropiaSesion = session('ultimo_pedido_codigo') === $pedido->codigo;
        $abrirAuto = $esPropiaSesion && (bool) session('abrir_whatsapp_auto', false);

        return view('checkout.enviado', [
            'configuracion' => Configuracion::actual(),
            'pedido' => $pedido,
            'esPropiaSesion' => $esPropiaSesion,
            'abrirAuto' => $abrirAuto,
            'whatsappUrl' => $esPropiaSesion ? $waBuilder->construirUrl($pedido) : null,
            'mensajeTexto' => $esPropiaSesion ? $waBuilder->construirMensaje($pedido) : null,
        ]);
    }
}
