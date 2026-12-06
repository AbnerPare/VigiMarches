<?php

namespace App\Http\Controllers;

use App\Models\Alert;
use App\Models\Notice;
use App\Models\Qualification;
use App\Models\Review;
use App\Services\Qualification\CompanyDirectory;
use App\Services\Qualification\RelevanceScorer;
use App\Services\Review\ReviewWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RevueController extends Controller
{
    public function index(CompanyDirectory $companies): View
    {
        $company = $companies->current();
        $today = $this->today();

        return view('revue.index', [
            'company' => $company,
            'today' => $today->locale(app()->getLocale())->isoFormat('dddd D MMMM YYYY'),
            'review' => Review::query()
                ->where('company_id', $company->id)
                ->whereDate('review_on', $today->toDateString())
                ->first(),
            'reminders' => Alert::query()
                ->where('company_id', $company->id)
                ->whereDate('remind_on', $today->toDateString())
                ->with('notice')
                ->orderBy('offset_days')
                ->get(),
            'proposed' => Qualification::query()
                ->where('company_id', $company->id)
                ->where('status', '!=', 'ecarte')
                ->where(function ($query) {
                    $query->where('status', 'retenu')->orWhere('score', '>', 0);
                })
                ->with('notice')
                ->orderByDesc('score')
                ->limit(40)
                ->get(),
        ]);
    }

    public function prepare(CompanyDirectory $companies, RelevanceScorer $scorer, ReviewWriter $writer): RedirectResponse
    {
        $company = $companies->current();

        foreach (Notice::query()->orderBy('id')->get() as $notice) {
            $scorer->propose($notice, $company);
        }

        $review = $writer->write($company, $this->today());
        $message = $review->status === 'validee'
            ? 'La revue du jour est déjà validée.'
            : 'La revue est prête : '.$review->notice_count.' avis.';

        return redirect('/revue')->with('status', $message);
    }

    public function validateReview(CompanyDirectory $companies): RedirectResponse
    {
        $company = $companies->current();
        $review = Review::query()
            ->where('company_id', $company->id)
            ->whereDate('review_on', $this->today()->toDateString())
            ->first();

        if ($review === null || $review->document_path === null) {
            return redirect('/revue')->with('status', 'Préparez la revue avant de la valider.');
        }

        $review->forceFill([
            'status' => 'validee',
            'validated_at' => now(),
        ])->save();

        return redirect('/revue')->with('status', 'La revue du jour est validée.');
    }

    public function download(CompanyDirectory $companies): StreamedResponse
    {
        $company = $companies->current();
        $review = Review::query()
            ->where('company_id', $company->id)
            ->whereDate('review_on', $this->today()->toDateString())
            ->first();

        abort_if($review?->document_path === null || ! Storage::disk('local')->exists($review->document_path), 404);

        return Storage::disk('local')->download($review->document_path, 'revue-du-jour.docx');
    }

    private function today(): Carbon
    {
        return now()->timezone(config('vigimarches.timezone'));
    }
}
