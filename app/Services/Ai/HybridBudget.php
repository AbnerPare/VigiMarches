<?php

namespace App\Services\Ai;

class HybridBudget
{
    public static function lane(string $task): string
    {
        $tasks = config('vigimarches.ai.haiku.tasks', []);

        return in_array($task, $tasks, true) ? 'haiku' : 'flash';
    }

    /**
     * Coût en millionièmes de dollar. 1 000 000 = 1 $.
     * Haiku 5.5, consigne courte : 0,10 $ / million de jetons lus, 0,50 $ écrits.
     * Gemini Flash sur le palier gratuit : 0.
     */
    public static function millionths(string $lane, int $inputTokens, int $outputTokens): int
    {
        $input = (int) config('vigimarches.ai.'.$lane.'.input_cents_per_million', 0);
        $output = (int) config('vigimarches.ai.'.$lane.'.output_cents_per_million', 0);

        return intdiv($inputTokens * $input, 100) + intdiv($outputTokens * $output, 100);
    }

    /**
     * @return array{
     *     monthly_usd: int,
     *     annual_usd: int,
     *     notices: int,
     *     haiku_calls: int,
     *     flash_millionths: int,
     *     haiku_millionths: int,
     *     month_millionths: int,
     *     year_millionths: int,
     *     within_month: bool,
     *     within_year: bool,
     *     flash_model: string,
     *     haiku_model: string
     * }
     */
    public static function project(int $noticesInBase): array
    {
        $monthly = (int) config('vigimarches.ai.monthly_usd');
        $annual = $monthly * 12;
        $calls = (int) config('vigimarches.ai.haiku.reviews_per_year')
            + (int) config('vigimarches.ai.haiku.redactions_per_year');
        $input = (int) config('vigimarches.ai.haiku.assumed_input_tokens');
        $output = (int) config('vigimarches.ai.haiku.assumed_output_tokens');
        $haiku = self::millionths('haiku', $calls * $input, $calls * $output);
        $flash = self::millionths('flash', max(0, $noticesInBase) * 2000, max(0, $noticesInBase) * 200);
        $year = $haiku + $flash;

        return [
            'monthly_usd' => $monthly,
            'annual_usd' => $annual,
            'notices' => $noticesInBase,
            'haiku_calls' => $calls,
            'flash_millionths' => $flash,
            'haiku_millionths' => $haiku,
            'month_millionths' => intdiv($year, 12),
            'year_millionths' => $year,
            'within_month' => intdiv($year, 12) <= $monthly * 1_000_000,
            'within_year' => $year <= $annual * 1_000_000,
            'flash_model' => (string) config('vigimarches.ai.flash.model'),
            'haiku_model' => (string) config('vigimarches.ai.haiku.model'),
        ];
    }
}
