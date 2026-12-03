<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\Accounts\Board as AccountsBoard;
use App\Livewire\Notices\Board as NoticesBoard;
use App\Models\User;
use App\Support\ListLayout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\Concerns\ActsAsAdministrator;
use Tests\TestCase;

/**
 * Lists switch from cards to a grid with a container query, never with a horizontal scroll.
 */
class ResponsiveListsTest extends TestCase
{
    use ActsAsAdministrator;
    use RefreshDatabase;

    public function test_layout_puts_primary_columns_first_and_sizes_the_grid(): void
    {
        $layout = ListLayout::make('demo', [
            'kind' => ['label' => 'Type', 'min' => 6, 'grow' => null],
            'object' => ['label' => 'Objet', 'min' => 16, 'grow' => 2, 'primary' => true],
            'date' => ['label' => 'Date', 'min' => 8, 'align' => 'end'],
        ], actions: true);

        $this->assertSame(['object', 'kind', 'date'], $layout->keys());
        $this->assertSame(['object'], $layout->primaryKeys());
        $this->assertSame('end', $layout->align('date'));
        $this->assertSame(
            'minmax(17.5rem, 2fr) minmax(7.5rem, max-content) minmax(9.5rem, 1fr) minmax(6.5rem, max-content)',
            $layout->gridTemplate()
        );
        // 6 + 16 + 8 of content, 1.5rem of padding per column, 6.5rem of actions.
        $this->assertSame(41, $layout->wideFromRem());
    }

    public function test_first_column_becomes_primary_when_none_is_marked(): void
    {
        $layout = ListLayout::make('demo', [
            'name' => ['label' => 'Nom'],
            'email' => ['label' => 'Courriel'],
        ]);

        $this->assertSame(['name'], $layout->primaryKeys());
        $this->assertFalse($layout->actions);
    }

    public function test_layout_rejects_names_unsafe_inside_css(): void
    {
        $this->expectException(InvalidArgumentException::class);

        ListLayout::make('demo"]{}', ['name' => ['label' => 'Nom']]);
    }

    public function test_unknown_column_is_reported(): void
    {
        $this->expectException(InvalidArgumentException::class);

        ListLayout::make('demo', ['name' => ['label' => 'Nom']])->label('email');
    }

    public function test_boards_render_responsive_lists_with_labelled_cells(): void
    {
        User::factory()->create(['name' => 'Awa Ouédraogo', 'email' => 'awa@example.test']);

        Livewire::test(AccountsBoard::class)
            ->assertSeeHtml('data-vm-list="users"')
            ->assertSeeHtml('@container vm-list-users (min-width:')
            ->assertSeeHtml('data-label="Courriel"')
            ->assertSee('awa@example.test');

        Livewire::test(NoticesBoard::class)
            ->assertSeeHtml('data-vm-list="notices"')
            ->assertSeeHtml('data-vm-list="editions"')
            ->assertSeeHtml('data-vm-list="sources"');
    }

    public function test_no_view_relies_on_a_horizontal_scroll(): void
    {
        foreach (File::allFiles(resource_path('views')) as $file) {
            $contents = $file->getContents();

            $this->assertStringNotContainsString('overflow-x-auto', $contents, $file->getRelativePathname());
            $this->assertStringNotContainsString('<table', $contents, $file->getRelativePathname());
        }
    }
}
