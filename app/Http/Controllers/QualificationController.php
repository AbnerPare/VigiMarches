<?php

namespace App\Http\Controllers;

use App\Models\Notice;
use App\Models\Qualification;
use App\Services\Qualification\CompanyDirectory;
use App\Services\Qualification\RelevanceScorer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class QualificationController extends Controller
{
    public function index(CompanyDirectory $companies): View
    {
        $company = $companies->filinfo();

        return view('qualification.index', [
            'company' => $company,
            'qualifications' => Qualification::query()
                ->where('company_id', $company->id)
                ->with('notice')
                ->orderByDesc('score')
                ->orderByDesc('id')
                ->limit(80)
                ->get(),
        ]);
    }

    public function profile(Request $request, CompanyDirectory $companies): RedirectResponse
    {
        $data = $request->validate([
            'domains' => ['nullable', 'string', 'max:2000'],
            'keywords' => ['nullable', 'string', 'max:2000'],
            'regions' => ['nullable', 'string', 'max:2000'],
            'approvals' => ['nullable', 'string', 'max:2000'],
            'amount_min' => ['nullable', 'integer', 'min:0'],
            'amount_max' => ['nullable', 'integer', 'min:0'],
        ]);

        $company = $companies->filinfo();
        $companies->saveProfile($company, [
            'domains' => $companies->lines($data['domains'] ?? ''),
            'keywords' => $companies->lines($data['keywords'] ?? ''),
            'regions' => $companies->lines($data['regions'] ?? ''),
            'approvals' => $companies->lines($data['approvals'] ?? ''),
            'amount_min' => $data['amount_min'] ?? null,
            'amount_max' => $data['amount_max'] ?? null,
        ]);

        return redirect('/qualification')->with('status', 'Le profil de l’entreprise est enregistré.');
    }

    public function propose(CompanyDirectory $companies, RelevanceScorer $scorer): RedirectResponse
    {
        $company = $companies->filinfo();
        $count = 0;

        foreach (Notice::query()->orderBy('id')->get() as $notice) {
            $scorer->propose($notice, $company);
            $count++;
        }

        return redirect('/qualification')->with('status', $count.' avis ont une note proposée.');
    }

    public function decide(Request $request, Qualification $qualification): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['retenu', 'ecarte'])],
        ]);

        $qualification->forceFill([
            'status' => $data['status'],
            'validated_at' => now(),
        ])->save();

        return redirect('/qualification')->with('status', 'La décision est enregistrée.');
    }
}
