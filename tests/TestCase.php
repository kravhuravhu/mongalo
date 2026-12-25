<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Refuse to run Laravel tests against a non-isolated database.
     * Some project tests create/drop tables, so a cached live config is unsafe.
     */
    protected function setUp(): void
    {
        $cachedConfigPath = dirname(__DIR__) . '/bootstrap/cache/config.php';
        if (is_file($cachedConfigPath)) {
            $cached = require $cachedConfigPath;
            if (($cached['database']['default'] ?? null) !== 'sqlite'
                || ($cached['database']['connections']['sqlite']['database'] ?? null) !== ':memory:'
                || !empty($cached['database']['connections']['sqlite']['url'])) {
                throw new \RuntimeException(
                    'Unsafe test database in cached configuration. Run php artisan config:clear before testing.'
                );
            }
        }

        // Detect shell overrides before Laravel boots tests or any test traits run.
        if ((getenv('DB_CONNECTION') !== false && getenv('DB_CONNECTION') !== 'sqlite')
            || (getenv('DB_DATABASE') !== false && getenv('DB_DATABASE') !== ':memory:')
            || getenv('DB_URL')) {
            throw new \RuntimeException('Unsafe database environment for tests. Use sqlite :memory:.');
        }

        parent::setUp();

        if (config('database.default') !== 'sqlite'
            || config('database.connections.sqlite.database') !== ':memory:'
            || config('database.connections.sqlite.url')) {
            throw new \RuntimeException(
                'Refusing to run tests against a non-isolated database. Expected sqlite :memory:.'
            );
        }
    }
}
