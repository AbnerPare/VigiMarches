<?php

namespace App\Console\Commands;

use App\Models\Company;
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
        $companies->filinfo();
        $day = now()->timezone(config('vigimarches.timezone'));
        $notices = Notice::query()->orderBy('id')->get();

        foreach (Company::query()->orderBy('id')->get() as $company) {
            foreach ($notices as $notice) {
                $scorer->propose($notice, $company);
            }

            $review = $writer->write($company, $day);
            $this->info($company->name.' : '.$review->notice_count.' notice(s) on '.$review->review_on->format('d/m/Y').'.');
        }

        return self::SUCCESS;
    }
}
