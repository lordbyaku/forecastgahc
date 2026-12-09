<?php

namespace Tests;

use App\Enums\Role;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    protected function seedMaster(): void
    {
        $this->seed(MasterDataSeeder::class);
    }

    protected function user(Role $role = Role::Sales, array $attrs = []): User
    {
        return User::factory()->role($role)->create($attrs);
    }
}
