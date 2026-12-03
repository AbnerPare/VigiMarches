<?php

namespace App\Services;

use Symfony\Component\Process\ExecutableFinder;

class Binaries
{
    /**
     * Le chemin configuré, puis les emplacements connus, puis le PATH.
     */
    public static function resolve(?string $configured, array $candidates, ?string $command = null): ?string
    {
        if (is_string($configured) && $configured !== '' && is_file($configured)) {
            return $configured;
        }

        foreach ($candidates as $candidate) {
            if (is_string($candidate) && is_file($candidate)) {
                return $candidate;
            }
        }

        if ($command === null || $command === '') {
            return null;
        }

        return (new ExecutableFinder())->find($command);
    }
}
