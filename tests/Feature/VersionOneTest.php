<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Alert;
use App\Models\Company;
use App\Models\Notice;
use App\Models\Qualification;
use App\Models\Review;
use App\Models\User;
use App\Models\UserGroup;
use App\Services\Qualification\RelevanceScorer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\ActsAsAdministrator;
use Tests\TestCase;

class VersionOneTest extends TestCase
{
    use ActsAsAdministrator;
    use RefreshDatabase;

    public function test_a_matching_notice_is_proposed_then_kept_in_the_daily_review(): void
    {
        Notice::query()->create([
            'fingerprint' => 'ref:CAMPAGNE',
            'kind' => 'avis',
            'object' => 'Production audiovisuelle d’une campagne de communication',
            'authority' => 'Ministère',
            'requirements' => [['kind' => 'retirer', 'label' => 'Dossier de l’appel']],
        ]);
        Notice::query()->create([
            'fingerprint' => 'ref:FOURNITURES',
            'kind' => 'avis',
            'object' => 'Fourniture de papier pour les bureaux',
        ]);

        $this->post('/qualification')->assertRedirect('/qualification');

        $kept = Qualification::query()->whereHas('notice', fn ($query) => $query->where('fingerprint', 'ref:CAMPAGNE'))->first();
        $ignored = Qualification::query()->whereHas('notice', fn ($query) => $query->where('fingerprint', 'ref:FOURNITURES'))->first();

        $this->assertGreaterThan(0, $kept->score);
        $this->assertStringContainsString('communication', $kept->justification);
        $this->assertSame(0, $ignored->score);
        $this->assertNull($kept->opportunity);

        $this->post('/qualification/'.$kept->id, ['status' => 'retenu'])->assertRedirect('/qualification');
        $this->assertSame('retenu', $kept->fresh()->status);

        $this->post('/revue')->assertRedirect('/revue');
        $this->get('/revue')->assertOk()->assertSee('Production audiovisuelle')->assertDontSee('Fourniture de papier');

        $review = Review::query()->first();
        $this->assertSame('proposee', $review->status);
        $this->assertSame(1, $review->notice_count);
        $this->assertNotNull($review->document_path);

        $this->post('/revue/valider')->assertRedirect('/revue');
        $this->assertSame('validee', $review->fresh()->status);

        $company = Company::query()->where('slug', 'filinfo')->first();
        $company->forceFill([
            'profile' => array_merge($company->profile ?? [], [
                'regions' => ['Ouagadougou'],
                'amount_min' => 1000000,
                'amount_max' => 5000000,
            ]),
        ])->save();
        $priced = Notice::query()->create([
            'fingerprint' => 'ref:MONTANT',
            'kind' => 'avis',
            'object' => 'Campagne de communication à Ouagadougou',
            'details' => ['estimated_amount' => '12 000 000'],
        ]);
        $scored = app(RelevanceScorer::class)->propose($priced, $company->fresh());
        $this->assertStringContainsString('Ouagadougou', $scored->justification);
        $this->assertStringContainsString('en dehors de la fourchette du profil', $scored->justification);
        $this->assertNull($scored->opportunity);
    }

    public function test_a_retained_notice_gets_a_reminder_ten_days_before_the_deadline(): void
    {
        $company = Company::query()->create([
            'name' => 'Filinfo',
            'slug' => 'filinfo',
            'schema_name' => 'filinfo',
            'profile' => config('vigimarches.companies.0.profile'),
        ]);
        $notice = Notice::query()->create([
            'fingerprint' => 'ref:DELAI',
            'kind' => 'avis',
            'object' => 'Campagne de communication',
            'deadline_on' => Carbon::now()->timezone(config('vigimarches.timezone'))->addDays(10)->toDateString(),
        ]);
        Qualification::query()->create([
            'company_id' => $company->id,
            'notice_id' => $notice->id,
            'score' => 25,
            'justification' => 'Mots du profil écrits dans l’avis : communication.',
            'status' => 'retenu',
        ]);
        User::factory()->create([
            'company_id' => $company->id,
            'group_id' => UserGroup::idFor(UserRole::Responsable),
            'email' => 'responsable@filinfo.test',
        ]);

        $this->artisan('vigimarches:alertes')->assertSuccessful();

        $mail = Alert::query()->where('channel', 'courriel')->first();
        $this->assertNotNull($mail);
        $this->assertSame(10, $mail->offset_days);
        $this->assertSame('Courriel conservé dans le journal : aucun serveur configuré.', $mail->status);
        $this->assertSame('WhatsApp non configuré.', Alert::query()->where('channel', 'whatsapp')->value('status'));
        $this->assertSame('SMS non configuré.', Alert::query()->where('channel', 'sms')->value('status'));

        $this->artisan('vigimarches:alertes')->assertSuccessful();
        $this->assertSame(3, Alert::query()->count());
    }
}
