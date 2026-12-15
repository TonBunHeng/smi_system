<?php

namespace Tests;

use Database\Seeders\StarterSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * In-memory SQLite is migrated once and shared between test classes, and a class using
     * DatabaseMigrations resets it. Whichever class migrates next must therefore seed the
     * starter accounts, so every class seeds them by default.
     */
    protected string $seeder = StarterSeeder::class;
}
