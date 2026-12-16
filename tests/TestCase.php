<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * The tests empty their database. With a cached config, Laravel ignores phpunit.xml and
     * would empty the real one, so refuse to start on anything but a test database.
     */
    public function createApplication(): Application
    {
        $app = parent::createApplication();
        $database = (string) $app['config']->get('database.connections.'.$app['config']->get('database.default').'.database');

        if ($app->configurationIsCached() || ! str_ends_with($database, '_test')) {
            throw new RuntimeException("Tests would empty the database [{$database}]. Run \"php artisan optimize:clear\" first.");
        }

        return $app;
    }
}
