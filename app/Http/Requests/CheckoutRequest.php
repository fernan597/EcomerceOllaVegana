<?php

namespace App\Http\Requests;

use App\Models\Pedido;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nombre_cliente' => is_string($this->nombre_cliente) ? trim($this->nombre_cliente) : $this->nombre_cliente,
            'telefono' => is_string($this->telefono) ? trim($this->telefono) : $this->telefono,
            'direccion' => is_string($this->direccion) ? trim($this->direccion) : $this->direccion,
            'notas' => is_string($this->notas) ? trim($this->notas) : $this->notas,
        ]);
    }

    public function rules(): array
    {
        return [
            'nombre_cliente' => ['required', 'string', 'min:2', 'max:120'],
            'telefono' => ['required', 'string', 'min:6', 'max:40'],
            'tipo_entrega' => ['required', Rule::in([Pedido::ENTREGA_ENVIO, Pedido::ENTREGA_RETIRO])],
            'direccion' => ['required_if:tipo_entrega,' . Pedido::ENTREGA_ENVIO, 'nullable', 'string', 'max:255'],
            'notas' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.producto_id' => ['required', 'integer', 'exists:productos,id'],
            'items.*.presentacion_id' => ['required', 'integer', 'exists:presentaciones,id'],
            'items.*.cantidad' => ['required', 'integer', 'min:1', 'max:99'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre_cliente.required' => 'Ingresá tu nombre para armar el pedido.',
            'nombre_cliente.min' => 'El nombre debe tener al menos 2 caracteres.',
            'telefono.required' => 'Ingresá tu número de teléfono o WhatsApp.',
            'telefono.min' => 'El número de teléfono parece demasiado corto.',
            'tipo_entrega.required' => 'Elegí si preferís envío a coordinar o retiro.',
            'tipo_entrega.in' => 'El tipo de entrega seleccionado no es válido.',
            'direccion.required_if' => 'Ingresá tu dirección o barrio para coordinar el envío.',
            'items.required' => 'Tu carrito está vacío. Agregá al menos un producto.',
            'items.min' => 'Tu carrito está vacío. Agregá al menos un producto.',
            'items.*.producto_id.exists' => 'Uno de los productos del carrito ya no existe.',
            'items.*.presentacion_id.exists' => 'Una de las presentaciones del carrito ya no existe.',
            'items.*.cantidad.min' => 'La cantidad de cada producto debe ser al menos 1.',
            'items.*.cantidad.max' => 'La cantidad máxima por línea es 99 unidades.',
        ];
    }
}
