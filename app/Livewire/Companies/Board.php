<?php

declare(strict_types=1);

namespace App\Livewire\Companies;

use App\Livewire\Concerns\WithPerPage;
use App\Livewire\Concerns\WithRecordDrawer;
use App\Livewire\Concerns\WithResponsiveLists;
use App\Models\Company;
use App\Support\ListLayout;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

/**
 * Companies of the group: identity written on the bids, logo, and the accounts attached to each one.
 */
class Board extends Component
{
    use WithFileUploads;
    use WithPagination;
    use WithPerPage;
    use WithRecordDrawer;
    use WithResponsiveLists;

    /** Logo formats accepted; SVG stays out because it can carry scripts. */
    private const LOGO_TYPES = 'png,jpg,jpeg,webp';

    private const LOGO_MAX_KB = 2048;

    public ?int $editingId = null;

    /** @var array<string, string|null> */
    public array $form = [];

    public mixed $logo = null;

    public string $search = '';

    public ?string $status = null;

    public function mount(): void
    {
        Gate::authorize('entreprises.lire');

        $this->form = $this->emptyForm();
        $this->openFromQuery('fiche', function (int $id): void {
            if (Company::query()->whereKey($id)->exists()) {
                $this->edit($id);
            }
        });
    }

    public function updatingSearch(): void
    {
        $this->resetPage('entreprises');
    }

    public function create(): void
    {
        Gate::authorize('entreprises.ecrire');

        $this->reset('editingId', 'logo', 'linked', 'related');
        $this->form = $this->emptyForm();
        $this->resetValidation();
        $this->drawer = true;
        $this->status = null;
    }

    public function edit(int $companyId): void
    {
        Gate::authorize('entreprises.lire');

        $company = Company::query()->findOrFail($companyId);
        $this->editingId = $company->id;
        $this->form = $this->emptyForm();

        foreach (Company::IDENTITY as $field) {
            $this->form[$field] = $company->{$field};
        }

        $this->form['tax_regime'] = data_get($company->profile, 'tax_regime');
        $this->reset('logo', 'linked', 'related');
        $this->resetValidation();
        $this->drawer = true;
        $this->status = null;
    }

    public function save(): void
    {
        Gate::authorize('entreprises.ecrire');

        $this->validate($this->rules(), [], $this->attributes());

        $company = $this->editingId === null
            ? new Company
            : Company::query()->findOrFail($this->editingId);

        foreach (Company::IDENTITY as $field) {
            $value = trim((string) ($this->form[$field] ?? ''));
            $company->{$field} = $value === '' ? null : $value;
        }

        if (! $company->exists) {
            $company->slug = $this->uniqueSlug((string) $company->name);
            $company->schema_name = $company->slug;
        }

        $profile = $company->profile ?? $this->emptyProfile();
        $tax = trim((string) ($this->form['tax_regime'] ?? ''));
        $profile['tax_regime'] = $tax === '' ? null : $tax;
        $company->profile = $profile;

        if ($this->logo !== null) {
            $previous = $company->logo_path;
            $company->logo_path = $this->logo->store('logos', 'local');

            if (filled($previous)) {
                Storage::disk('local')->delete($previous);
            }
        }

        $created = ! $company->exists;
        $company->save();

        $this->logo = null;
        $this->editingId = $company->id;
        $this->status = __($created ? 'messages.company_created' : 'messages.company_saved');
    }

    public function removeLogo(): void
    {
        Gate::authorize('entreprises.ecrire');

        $company = Company::query()->findOrFail($this->editingId);

        if (filled($company->logo_path)) {
            Storage::disk('local')->delete($company->logo_path);
        }

        $company->forceFill(['logo_path' => null])->save();
        $this->logo = null;
        $this->status = __('messages.company_logo_removed');
    }

    public function delete(int $companyId): void
    {
        Gate::authorize('entreprises.supprimer');

        $company = Company::query()->findOrFail($companyId);

        if ($company->isDefault()) {
            $this->status = __('messages.company_default_locked');

            return;
        }

        if ($company->holdsRecords()) {
            $this->status = __('messages.company_in_use');

            return;
        }

        if (filled($company->logo_path)) {
            Storage::disk('local')->delete($company->logo_path);
        }

        $company->delete();

        if ((int) session('vigimarches.company_id') === $companyId) {
            session()->forget('vigimarches.company_id');
        }

        $this->status = __('messages.company_deleted');

        if ($this->editingId === $companyId) {
            $this->editingId = null;
            $this->closeDrawer();
        }
    }

    /**
     * @return list<ListLayout>
     */
    protected function listLayouts(): array
    {
        return [
            ListLayout::make('companies', [
                'name' => ['label' => __('ui.name'), 'min' => 14, 'grow' => 2],
                'registry' => ['label' => __('companies.registry'), 'min' => 10, 'grow' => 1.2],
                'contact' => ['label' => __('companies.contact'), 'min' => 10, 'grow' => 1.2],
                'users' => ['label' => __('nav.comptes'), 'min' => 6, 'grow' => null],
            ], actions: true),
        ];
    }

    /**
     * @return array<string, list<mixed>>
     */
    private function rules(): array
    {
        return [
            'form.name' => ['required', 'string', 'max:160', Rule::unique('companies', 'name')->ignore($this->editingId)],
            'form.legal_name' => ['nullable', 'string', 'max:255'],
            'form.legal_form' => ['nullable', 'string', 'max:60'],
            'form.ifu' => ['nullable', 'string', 'max:40'],
            'form.rccm' => ['nullable', 'string', 'max:60'],
            'form.address' => ['nullable', 'string', 'max:255'],
            'form.city' => ['nullable', 'string', 'max:120'],
            'form.phone' => ['nullable', 'string', 'max:40'],
            'form.email' => ['nullable', 'email', 'max:180'],
            'form.website' => ['nullable', 'url:http,https', 'max:255'],
            'form.representative_name' => ['nullable', 'string', 'max:160'],
            'form.representative_title' => ['nullable', 'string', 'max:120'],
            'form.bank_name' => ['nullable', 'string', 'max:160'],
            'form.bank_account' => ['nullable', 'string', 'max:80'],
            'form.tax_regime' => ['nullable', 'string', 'max:180'],
            'logo' => ['nullable', 'image', 'mimes:'.self::LOGO_TYPES, 'max:'.self::LOGO_MAX_KB],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function attributes(): array
    {
        $labels = ['logo' => __('companies.fields.logo')];

        foreach ([...Company::IDENTITY, 'tax_regime'] as $field) {
            $labels['form.'.$field] = __('companies.fields.'.$field);
        }

        return $labels;
    }

    /**
     * @return array<string, null>
     */
    private function emptyForm(): array
    {
        return array_fill_keys([...Company::IDENTITY, 'tax_regime'], null);
    }

    /**
     * Search profile of a new company: empty until it is written in the Qualification screen.
     *
     * @return array<string, mixed>
     */
    private function emptyProfile(): array
    {
        return [
            'domains' => [],
            'keywords' => [],
            'regions' => [],
            'amount_min' => null,
            'amount_max' => null,
            'approvals' => [],
            'tax_regime' => null,
        ];
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'entreprise';
        $slug = $base;
        $suffix = 2;

        while (Company::query()->where('slug', $slug)->orWhere('schema_name', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    public function render(): View
    {
        Gate::authorize('entreprises.lire');

        $term = '%'.mb_strtolower(trim($this->search)).'%';
        $companies = Company::query()
            ->withCount('users')
            ->when(trim($this->search) !== '', fn ($query) => $query->where(function ($query) use ($term): void {
                $query->whereRaw('lower(name) like ?', [$term])
                    ->orWhereRaw('lower(coalesce(legal_name, \'\')) like ?', [$term])
                    ->orWhereRaw('lower(coalesce(ifu, \'\')) like ?', [$term])
                    ->orWhereRaw('lower(coalesce(city, \'\')) like ?', [$term]);
            }))
            ->orderBy('name')
            ->paginate($this->perPageFor('entreprises'), pageName: 'entreprises');

        $editing = $this->drawer && $this->editingId !== null
            ? Company::query()->with(['users' => fn ($query) => $query->with('group')->orderBy('name')])->find($this->editingId)
            : null;

        return view('livewire.companies.board', [
            'companies' => $companies,
            'editing' => $editing,
            'canWrite' => Gate::allows('entreprises.ecrire'),
        ]);
    }
}
