<?php

if (! function_exists('formato_ars')) {
    /**
     * Formatea un importe entero en pesos argentinos sin decimales.
     * Ej: 10500 => "$10.500"
     */
    function formato_ars(int|float|string|null $monto): string
    {
        $valor = (int) round((float) ($monto ?? 0));

        return '$' . number_format($valor, 0, ',', '.');
    }
}

if (! function_exists('limpiar_telefono_whatsapp')) {
    /**
     * Deja únicamente dígitos para usar en enlaces https://wa.me/<numero>.
     */
    function limpiar_telefono_whatsapp(?string $telefono): string
    {
        return preg_replace('/\D+/', '', (string) $telefono) ?? '';
    }
}

if (! function_exists('whatsapp_url')) {
    /**
     * Genera un enlace https://wa.me/<numero> opcionalmente con texto codificado con urlencode.
     */
    function whatsapp_url(?string $telefono, ?string $mensaje = null): string
    {
        $numero = limpiar_telefono_whatsapp($telefono);

        if ($numero === '') {
            $numero = limpiar_telefono_whatsapp((string) config('services.whatsapp.number', ''));
        }

        $base = 'https://wa.me/' . $numero;

        if ($mensaje !== null && $mensaje !== '') {
            return $base . '?text=' . urlencode($mensaje);
        }

        return $base;
    }
}
