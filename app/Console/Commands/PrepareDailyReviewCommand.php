<?php

namespace App\Console\Commands;

use App\Models\Notice;
use App\Services\Qualification\CompanyDirectory;
use App\Services\Qualification\RelevanceScorer;
use App\Services\Review\ReviewWriter;
use Illuminate\Console\Command;

class PrepareDailyReviewCommand extends Command
{
    protected $signature = 'vigimarches:revue';

    protected $description = 'Note les avis et prépare la revue du jour';

    public function handle(CompanyDirectory $companies, RelevanceScorer $scorer, ReviewWriter $writer): int
    {
        $company = $companies->filinfo();

        foreach (Notice::query()->orderBy('id')->get() as $notice) {
            $scorer->propose($notice, $company);
        }

        $review = $writer->write($company, now()->timezone(config('vigimarches.timezone')));
        $this->info($review->notice_count.' avis dans la revue du '.$review->review_on->format('d/m/Y').'.');

        return self::SUCCESS;
    }
}
