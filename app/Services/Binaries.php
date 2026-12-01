<?php

namespace App\Services;

class Binaries
{
    public static function resolve(?string $configured, array $candidates): ?string
    {
        if (is_string($configured) && $configured !== '' && is_file($configured)) {
            return $configured;
        }

        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }
}
