<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (app()->environment('testing') && ! str_ends_with((string) config('database.connections.pgsql.database'), '_testing')) {
            throw new \RuntimeException('Os testes devem usar um banco com sufixo _testing; o banco principal foi bloqueado.');
        }
    }
}
