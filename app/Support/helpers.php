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

if (! function_exists('normalizar_telefono_argentina')) {
    /**
     * Normaliza teléfonos argentinos a formato internacional WhatsApp (549 + área + número).
     * Ejemplos:
     *  - "2625 51-4696"      => "5492625514696"
     *  - "02625 15-514696"   => "5492625514696"
     *  - "+54 9 2625 514696" => "5492625514696"
     *  - "54 2625 514696"    => "5492625514696"
     */
    function normalizar_telefono_argentina(?string $telefono): string
    {
        $digitos = limpiar_telefono_whatsapp($telefono);

        if ($digitos === '') {
            return '';
        }

        // Quitar prefijo internacional 00 si existe
        if (str_starts_with($digitos, '00')) {
            $digitos = substr($digitos, 2);
        }

        // Ya viene en formato 549XXXXXXXXXX (13 dígitos)
        if (str_starts_with($digitos, '549') && strlen($digitos) >= 12) {
            return $digitos;
        }

        // Viene con 54 sin el 9 móvil (ej: 542625514696 -> 5492625514696)
        if (str_starts_with($digitos, '54') && ! str_starts_with($digitos, '549') && strlen($digitos) === 12) {
            return '549' . substr($digitos, 2);
        }

        // Quitar 0 inicial de característica nacional (ej: 02625...)
        if (str_starts_with($digitos, '0')) {
            $digitos = ltrim($digitos, '0');
        }

        // Si tiene 12 dígitos e incluye el prefijo móvil "15" tras el código de área (2, 3 o 4 dígitos)
        if (strlen($digitos) === 12) {
            foreach ([2, 3, 4] as $largoArea) {
                if (substr($digitos, $largoArea, 2) === '15') {
                    $digitos = substr($digitos, 0, $largoArea) . substr($digitos, $largoArea + 2);
                    break;
                }
            }
        }

        // Número local completo de Argentina (10 dígitos: área + número)
        if (strlen($digitos) === 10) {
            return '549' . $digitos;
        }

        return $digitos;
    }
}

if (! function_exists('whatsapp_url')) {
    /**
     * Genera un enlace https://wa.me/<numero> opcionalmente con texto codificado con urlencode.
     */
    function whatsapp_url(?string $telefono, ?string $mensaje = null, bool $usarFallbackNegocio = true): string
    {
        $numero = limpiar_telefono_whatsapp($telefono);

        if ($numero === '' && $usarFallbackNegocio) {
            $numero = limpiar_telefono_whatsapp((string) config('services.whatsapp.number', ''));
        }

        if ($numero === '') {
            return '';
        }

        $base = 'https://wa.me/' . $numero;

        if ($mensaje !== null && $mensaje !== '') {
            return $base . '?text=' . urlencode($mensaje);
        }

        return $base;
    }
}
