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
        $limpiarUnaLinea = static fn (mixed $v): mixed => is_string($v)
            ? trim((string) preg_replace('/[\r\n]+/', ' ', $v))
            : $v;

        $this->merge([
            'nombre_cliente' => $limpiarUnaLinea($this->nombre_cliente),
            'telefono' => $limpiarUnaLinea($this->telefono),
            'direccion' => $limpiarUnaLinea($this->direccion),
            'fecha_entrega_estimada' => is_string($this->fecha_entrega_estimada) && trim($this->fecha_entrega_estimada) === ''
                ? null
                : (is_string($this->fecha_entrega_estimada) ? trim($this->fecha_entrega_estimada) : $this->fecha_entrega_estimada),
            'notas' => is_string($this->notas) ? trim($this->notas) : $this->notas,
        ]);
    }

    public function rules(): array
    {
        return [
            'nombre_cliente' => ['required', 'string', 'min:2', 'max:120'],
            'telefono' => [
                'required',
                'string',
                'min:6',
                'max:40',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (strlen(limpiar_telefono_whatsapp((string) $value)) < 8) {
                        $fail('Ingresá un número de teléfono válido (al menos 8 dígitos).');
                    }
                },
            ],
            'tipo_entrega' => ['required', Rule::in([Pedido::ENTREGA_ENVIO, Pedido::ENTREGA_RETIRO])],
            'direccion' => ['required_if:tipo_entrega,' . Pedido::ENTREGA_ENVIO, 'nullable', 'string', 'max:255'],
            'fecha_entrega_estimada' => [
                'nullable',
                'date_format:Y-m-d',
                'after_or_equal:' . Pedido::fechaMinimaEntrega()->toDateString(),
                'before_or_equal:' . Pedido::fechaMaximaEntrega()->toDateString(),
            ],
            'notas' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.producto_id' => ['required', 'integer', 'exists:productos,id'],
            'items.*.presentacion_id' => ['required', 'integer', 'exists:presentaciones,id'],
            'items.*.cantidad' => ['required', 'integer', 'min:1', 'max:15'],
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
            'fecha_entrega_estimada.date_format' => 'La fecha estimada de entrega no tiene un formato válido.',
            'fecha_entrega_estimada.after_or_equal' => 'La fecha estimada debe ser a partir del ' . Pedido::fechaMinimaEntrega()->format('d/m/Y') . ' (mínimo ' . Pedido::DIAS_MINIMOS_ENTREGA . ' días desde hoy).',
            'fecha_entrega_estimada.before_or_equal' => 'La fecha estimada no puede superar los ' . Pedido::DIAS_MAXIMOS_ENTREGA . ' días desde hoy.',
            'items.required' => 'Tu carrito está vacío. Agregá al menos un producto.',
            'items.min' => 'Tu carrito está vacío. Agregá al menos un producto.',
            'items.*.producto_id.exists' => 'Uno de los productos del carrito ya no existe.',
            'items.*.presentacion_id.exists' => 'Una de las presentaciones del carrito ya no existe.',
            'items.*.cantidad.min' => 'La cantidad de cada producto debe ser al menos 1.',
            'items.*.cantidad.max' => 'La cantidad máxima por producto es 15 unidades.',
        ];
    }
}
