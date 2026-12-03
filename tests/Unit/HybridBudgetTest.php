<?php

namespace Tests\Unit;

use App\Models\AiCall;
use App\Services\Ai\AiGateway;
use App\Services\Ai\HybridBudget;
use App\Services\Qualification\CompanyDirectory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\ActsAsAdministrator;
use Tests\TestCase;

class HybridBudgetTest extends TestCase
{
    use ActsAsAdministrator;
    use RefreshDatabase;

    public function test_the_hybrid_stays_inside_the_simulated_annual_envelope(): void
    {
        $projection = HybridBudget::project(51);

        $this->assertSame(40, $projection['monthly_usd']);
        $this->assertSame(480, $projection['annual_usd']);
        $this->assertSame('flash', HybridBudget::lane('qualification'));
        $this->assertSame('flash', HybridBudget::lane('extraction'));
        $this->assertSame('haiku', HybridBudget::lane('revue'));
        $this->assertSame('haiku', HybridBudget::lane('reponse'));
        $this->assertSame(0, $projection['flash_millionths']);
        $this->assertSame(417, $projection['haiku_calls']);
        $this->assertTrue($projection['within_month']);
        $this->assertTrue($projection['within_year']);
        $this->assertLessThan(480 * 1_000_000, $projection['year_millionths']);
        $this->assertSame(
            HybridBudget::millionths('haiku', 417 * 1500, 417 * 400),
            $projection['haiku_millionths'],
        );
    }

    public function test_a_missing_key_sends_nothing(): void
    {
        Http::fake();
        config([
            'vigimarches.ai.flash.key' => '',
            'vigimarches.ai.haiku.key' => '',
        ]);

        $company = app(CompanyDirectory::class)->filinfo();
        $flash = app(AiGateway::class)->ask($company, 'qualification', 'Consigne', 'Avis public de communication.');
        $haiku = app(AiGateway::class)->ask($company, 'revue', 'Consigne', 'Avis public de communication.');

        $this->assertFalse($flash->called);
        $this->assertFalse($haiku->called);
        $this->assertSame('flash', $flash->lane);
        $this->assertSame('haiku', $haiku->lane);
        $this->assertNull($flash->text);
        $this->assertSame(0, AiCall::query()->count());
        Http::assertNothingSent();

        $this->get('/intelligence?onglet=reglages')
            ->assertOk()
            ->assertSee('480')
            ->assertSee('Gemini Flash')
            ->assertSee('Claude Haiku')
            ->assertSee('Clé absente');
    }
}
