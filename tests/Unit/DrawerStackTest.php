<?php

namespace Tests\Unit;

use App\Support\DrawerStack;
use PHPUnit\Framework\TestCase;

class DrawerStackTest extends TestCase
{
    public function test_a_third_linked_drawer_closes_the_oldest_one(): void
    {
        $this->assertSame(['decision'], DrawerStack::open([], 'decision'));
        $this->assertSame(['decision', 'tasks'], DrawerStack::open(['decision'], 'tasks'));
        $this->assertSame(['tasks', 'alerts'], DrawerStack::open(['decision', 'tasks'], 'alerts'));
    }

    public function test_reopening_a_drawer_moves_it_last_without_duplicates(): void
    {
        $this->assertSame(['tasks', 'decision'], DrawerStack::open(['decision', 'tasks'], 'decision'));
    }

    public function test_an_extra_drawer_leaves_room_for_one_linked_drawer_and_kept_ones_stay(): void
    {
        $this->assertSame(['users'], DrawerStack::trim(['users', 'permissions'], 1, ['users']));
        $this->assertSame(['permissions'], DrawerStack::open(['users'], 'permissions', 1));
    }
}
