<?php

namespace App\Support;

/**
 * Normalización de teléfonos (con soporte nativo para números locales de Venezuela sin +58).
 *
 * Evita dos problemas recurrentes en salones:
 *  1. WhatsApp/Evolution API falla si el número se guardó como `04121234567` o `4121234567` sin `58`.
 *  2. Registrar a la misma clienta una vez como `+584121234567` y otra como `04121234567` creaba
 *     clientes duplicados y luego impedía corregir el teléfono por colisión de índice único.
 */
final class PhoneNormalizer
{
    /** Prefijos móviles venezolanos (sin el 0 inicial). */
    private const VE_MOBILE_PATTERN = '/^(412|414|416|422|424|426)\d{7}$/';

    /** Prefijos fijos venezolanos con 0 inicial (ej. 0212..., 0261...). */
    private const VE_LANDLINE_WITH_ZERO_PATTERN = '/^0(2\d{9})$/';

    /**
     * Devuelve solo dígitos en formato internacional para WhatsApp (p. ej. `584121234567`).
     * Si el número es un local venezolano (`0412...`, `412...`, `0212...`), agrega `58`.
     * Números ya internacionales (`+1...`, `+57...`, `58...`) o cortos se dejan intactos.
     */
    public static function canonical(string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone) ?? '';
        if ($digits === '') {
            return '';
        }

        // 04121234567 -> 584121234567
        if (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            $withoutZero = substr($digits, 1);
            if (preg_match(self::VE_MOBILE_PATTERN, $withoutZero) === 1) {
                return '58' . $withoutZero;
            }
            if (preg_match(self::VE_LANDLINE_WITH_ZERO_PATTERN, $digits, $m) === 1) {
                return '58' . $m[1];
            }
        }

        // 4121234567 -> 584121234567
        if (strlen($digits) === 10 && preg_match(self::VE_MOBILE_PATTERN, $digits) === 1) {
            return '58' . $digits;
        }

        // 5804121234567 (error común al anteponer +58 sin quitar el 0) -> 584121234567
        if (strlen($digits) === 13 && str_starts_with($digits, '580')) {
            $withoutZero = substr($digits, 3);
            if (preg_match(self::VE_MOBILE_PATTERN, $withoutZero) === 1 || preg_match('/^2\d{9}$/', $withoutZero) === 1) {
                return '58' . $withoutZero;
            }
        }

        return $digits;
    }

    /**
     * Formato de almacenamiento con `+58` para números venezolanos (`0412...`, `412...`, `58412...`,
     * `+58 412...`, `+580412...`). Para otros formatos (internacionales o placeholders) solo hace trim.
     */
    public static function toStorage(string $phone): string
    {
        $trimmed = trim($phone);
        if ($trimmed === '') {
            return '';
        }

        $canonical = self::canonical($trimmed);
        if (strlen($canonical) === 12 && str_starts_with($canonical, '58')) {
            return '+' . $canonical;
        }

        return $trimmed;
    }

    /**
     * Todas las formas equivalentes con las que pudo haberse guardado este mismo número en BD
     * (`+58412...`, `58412...`, `0412...`, `412...`, y el texto original sin espacios extremos).
     *
     * @return string[]
     */
    public static function equivalentVariants(string $phone): array
    {
        $trimmed = trim($phone);
        if ($trimmed === '') {
            return [];
        }

        $variants = [$trimmed];
        $canonical = self::canonical($trimmed);

        if ($canonical !== '') {
            $variants[] = $canonical;
            $variants[] = '+' . $canonical;

            if (strlen($canonical) === 12 && str_starts_with($canonical, '58')) {
                $local = substr($canonical, 2);
                $variants[] = $local;
                $variants[] = '0' . $local;
                $variants[] = '+580' . $local;
                $variants[] = '580' . $local;
            }
        }

        return array_values(array_unique($variants));
    }
}
