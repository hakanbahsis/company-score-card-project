<?php

namespace Tests;

use App\Modules\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Known traps: RefreshDatabase must never touch a database other than the test one.
        if (config('database.default') !== 'mysql'
            || config('database.connections.mysql.database') !== 'scorecard_test') {
            throw new RuntimeException('Tests run only against the MySQL database scorecard_test.');
        }

        $this->withoutVite();
        fake()->seed(20261212);
        $this->app->make(TenantContext::class)->clear();
    }
}
