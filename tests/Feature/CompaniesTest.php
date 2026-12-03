<?php

namespace Tests\Feature;

use App\Livewire\Companies\Board as CompaniesBoard;
use App\Models\Company;
use App\Models\Decision;
use App\Models\Notice;
use App\Models\User;
use App\Models\UserGroup;
use App\Services\Qualification\CompanyDirectory;
use App\Support\GroupGrants;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Concerns\ActsAsAdministrator;
use Tests\TestCase;

class CompaniesTest extends TestCase
{
    use ActsAsAdministrator;
    use RefreshDatabase;

    public function test_an_administrator_creates_a_company_with_its_identity_and_logo(): void
    {
        Storage::fake('local');

        Livewire::test(CompaniesBoard::class)
            ->call('create')
            ->set('form.name', 'Faso Média')
            ->set('form.legal_form', 'SARL')
            ->set('form.ifu', '00012345X')
            ->set('form.rccm', 'BF-OUA-2020-B-1234')
            ->set('form.city', 'Ouagadougou')
            ->set('form.email', 'contact@fasomedia.bf')
            ->set('form.website', 'https://fasomedia.bf')
            ->set('form.tax_regime', 'RNI')
            ->set('logo', UploadedFile::fake()->image('logo.png', 120, 120))
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('L’entreprise est créée.');

        $company = Company::query()->where('name', 'Faso Média')->firstOrFail();
        $this->assertSame('faso-media', $company->slug);
        $this->assertSame('faso-media', $company->schema_name);
        $this->assertSame('00012345X', $company->ifu);
        $this->assertSame('RNI', $company->profile['tax_regime']);
        $this->assertSame([], $company->profile['keywords']);
        Storage::disk('local')->assertExists($company->logo_path);

        $this->get($company->logoUrl())->assertOk();
        $this->get('/entreprises')->assertOk()->assertSee('Faso Média')->assertSee('IFU 00012345X');
        $this->get('/parametres')->assertOk()->assertSee(route('companies'), false);

        Livewire::test(CompaniesBoard::class)
            ->call('edit', $company->id)
            ->set('form.phone', '+226 70 00 00 00')
            ->call('save')
            ->assertSee('L’entreprise est enregistrée.');
        $this->assertSame('+226 70 00 00 00', $company->fresh()->phone);

        $path = $company->logo_path;
        Livewire::test(CompaniesBoard::class)->call('edit', $company->id)->call('removeLogo');
        Storage::disk('local')->assertMissing($path);
        $this->assertNull($company->fresh()->logo_path);
    }

    public function test_the_form_rejects_a_duplicate_name_a_bad_link_and_an_svg_logo(): void
    {
        Storage::fake('local');
        $default = app(CompanyDirectory::class)->filinfo();

        Livewire::test(CompaniesBoard::class)
            ->call('create')
            ->set('form.name', $default->name)
            ->set('form.website', 'fasomedia')
            ->set('logo', UploadedFile::fake()->create('logo.svg', 4, 'image/svg+xml'))
            ->call('save')
            ->assertHasErrors(['form.name', 'form.website', 'logo']);

        $this->assertSame(1, Company::query()->count());
    }

    public function test_a_company_with_records_or_the_default_one_is_not_deleted(): void
    {
        $default = app(CompanyDirectory::class)->filinfo();
        $busy = Company::query()->create(['name' => 'Occupée', 'slug' => 'occupee', 'schema_name' => 'occupee']);
        $notice = Notice::query()->create(['fingerprint' => 'ref:SUPPR', 'kind' => 'avis', 'object' => 'Spot radio']);
        Decision::query()->create([
            'company_id' => $busy->id,
            'notice_id' => $notice->id,
            'choice' => 'renoncer',
            'motive' => 'Hors domaine',
            'author_name' => 'Awa',
        ]);
        $empty = Company::query()->create(['name' => 'Vide', 'slug' => 'vide', 'schema_name' => 'vide']);

        Livewire::test(CompaniesBoard::class)
            ->call('delete', $default->id)
            ->assertSee('L’entreprise principale ne peut pas être supprimée.')
            ->call('delete', $busy->id)
            ->assertSee('Cette entreprise a des comptes ou des dossiers.')
            ->call('delete', $empty->id)
            ->assertSee('L’entreprise est supprimée.');

        $this->assertNotNull($default->fresh());
        $this->assertNotNull($busy->fresh());
        $this->assertNull($empty->fresh());
    }

    public function test_reading_companies_does_not_allow_writing_them(): void
    {
        $other = Company::query()->create(['name' => 'Autre', 'slug' => 'autre', 'schema_name' => 'autre', 'logo_path' => 'logos/autre.png']);
        $readers = UserGroup::query()->create(['name' => 'Lecture entreprises', 'slug' => 'lecture-entreprises']);
        GroupGrants::save($readers, ['entreprises' => ['lire' => true]]);
        $this->actingAs(User::factory()->create(['group_id' => $readers->id]));

        $this->get('/entreprises')->assertOk()->assertSee('Autre');

        Livewire::test(CompaniesBoard::class)->call('create')->assertForbidden();
        Livewire::test(CompaniesBoard::class)
            ->call('edit', $other->id)
            ->set('form.name', 'Renommée')
            ->call('save')
            ->assertForbidden();
        $this->assertSame('Autre', $other->fresh()->name);

        $this->actingAs(User::factory()->create(['company_id' => app(CompanyDirectory::class)->filinfo()->id]));
        $this->get('/entreprises')->assertForbidden();
        $this->get(route('companies.logo', $other))->assertNotFound();
    }
}
