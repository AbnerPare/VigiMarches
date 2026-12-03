<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Opportunities\OpportunityReader;
use App\Services\Opportunities\OpportunityReportWriter;
use App\Services\Opportunities\ProfileMatches;
use App\Services\Qualification\CompanyDirectory;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OpportunityController extends Controller
{
    public function index(CompanyDirectory $companies, OpportunityReader $reader, ProfileMatches $matches): View
    {
        $company = $companies->current();

        return view('suite.opportunites', [
            'company' => $company,
            'report' => $reader->report($company),
            'close' => $matches->forCompany($company),
        ]);
    }

    public function download(CompanyDirectory $companies, OpportunityReportWriter $writer): StreamedResponse
    {
        $company = $companies->current();
        $path = $writer->write($company);

        return Storage::disk('local')->download($path, 'rapport-opportunites.docx');
    }
}
