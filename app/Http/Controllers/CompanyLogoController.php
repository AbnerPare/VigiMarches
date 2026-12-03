<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Company;
use App\Services\Qualification\CompanyDirectory;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Serves a company logo to the users who may see that company.
 */
class CompanyLogoController extends Controller
{
    public function __invoke(Company $company, CompanyDirectory $companies): StreamedResponse
    {
        $visible = Gate::allows('entreprises.lire')
            || $companies->choices(auth()->user())->contains('id', $company->id);

        abort_unless($visible, 404);
        abort_if(blank($company->logo_path) || ! Storage::disk('local')->exists($company->logo_path), 404);

        return Storage::disk('local')->response($company->logo_path, null, [
            'Cache-Control' => 'private, max-age=604800',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
