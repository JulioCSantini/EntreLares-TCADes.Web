<?php

namespace App\Support;

class CpfValidator
{
    public static function isValid(string $cpf): bool
    {
        $digits = preg_replace('/\D/', '', $cpf) ?? '';

        if (strlen($digits) !== 11 || preg_match('/^(\d)\1{10}$/', $digits)) {
            return false;
        }

        for ($check = 9; $check < 11; $check++) {
            $sum = 0;
            for ($i = 0; $i < $check; $i++) {
                $sum += (int) $digits[$i] * (($check + 1) - $i);
            }

            $remainder = ((10 * $sum) % 11) % 10;
            if ((int) $digits[$check] !== $remainder) {
                return false;
            }
        }

        return true;
    }
}
