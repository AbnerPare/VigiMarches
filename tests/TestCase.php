<?php

namespace Tests;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\UserGroup;
use App\Support\Access;
use App\Support\Vectors;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Tests\Concerns\ActsAsAdministrator;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Access::forget();
        Vectors::forget();

        if (in_array(ActsAsAdministrator::class, class_uses_recursive(static::class), true)) {
            $this->actingAs(User::factory()->create([
                'group_id' => UserGroup::idFor(UserRole::Administrateur),
            ]));
        }
    }
}
