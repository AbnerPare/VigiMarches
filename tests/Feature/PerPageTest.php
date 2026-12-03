<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\Accounts\Board as AccountsBoard;
use App\Models\User;
use App\Support\PageWindow;
use App\Support\PerPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\ActsAsAdministrator;
use Tests\TestCase;

/**
 * Every paginated list offers a "rows per page" selector restricted to known sizes.
 */
class PerPageTest extends TestCase
{
    use ActsAsAdministrator;
    use RefreshDatabase;

    public function test_unknown_sizes_fall_back_to_the_default(): void
    {
        $this->assertSame(50, PerPage::normalize('50'));
        $this->assertSame(PerPage::DEFAULT, PerPage::normalize('7'));
        $this->assertSame(PerPage::DEFAULT, PerPage::normalize('abc'));
        $this->assertSame(PerPage::DEFAULT, PerPage::normalize(['10']));
        $this->assertTrue(PerPage::isPageName('utilisateurs'));
        $this->assertFalse(PerPage::isPageName('x"]'));
    }

    public function test_page_window_keeps_first_last_and_neighbours(): void
    {
        $this->assertSame([1, null, 4, 5, 6, null, 20], PageWindow::make(5, 20));
        $this->assertSame([1, 2, 3, null, 20], PageWindow::make(1, 20));
        $this->assertSame([1, null, 18, 19, 20], PageWindow::make(20, 20));
        $this->assertSame([1, 2, 3, 4, 5], PageWindow::make(3, 5));
        $this->assertSame([1], PageWindow::make(1, 1));
        $this->assertSame([1, null, 6, 7, 8], PageWindow::make(99, 8));
    }

    public function test_pagination_shows_a_window_with_first_and_last_buttons(): void
    {
        User::factory()->count(150)->create();

        Livewire::test(AccountsBoard::class)
            ->set('perPage.utilisateurs', '10')
            ->call('gotoPage', 6, 'utilisateurs')
            ->assertSeeHtml('aria-current="page"')
            ->assertSeeHtml("gotoPage(1, 'utilisateurs')")
            ->assertSeeHtml("gotoPage(5, 'utilisateurs')")
            ->assertSeeHtml("gotoPage(7, 'utilisateurs')")
            ->assertDontSeeHtml("gotoPage(3, 'utilisateurs')")
            ->assertSee('Début')
            ->assertSee('Fin')
            ->assertSee('Page 6 sur 16');
    }

    public function test_the_selector_changes_rows_and_returns_to_the_first_page(): void
    {
        User::factory()->count(30)->create();

        $board = Livewire::test(AccountsBoard::class)
            ->assertSeeHtml('wire:model.live="perPage.utilisateurs"')
            ->assertSee('Lignes par page')
            ->assertSet('perPage.utilisateurs', PerPage::DEFAULT)
            ->call('gotoPage', 2, 'utilisateurs')
            ->set('perPage.utilisateurs', '25')
            ->assertSet('perPage.utilisateurs', 25)
            ->assertSet('paginators.utilisateurs', 1);

        $this->assertSame(25, $board->viewData('users')->perPage());

        $board->set('perPage.utilisateurs', '1000')->assertSet('perPage.utilisateurs', PerPage::DEFAULT);
    }
}
