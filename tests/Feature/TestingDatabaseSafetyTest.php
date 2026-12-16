<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TestingDatabaseSafetyTest extends TestCase
{
    public function test_testing_database_is_isolated(): void
    {
        $this->assertSame('testing', app()->environment());

        $this->assertSame('mysql', config('database.default'));

        $this->assertSame(
            'ucpms_testing',
            config('database.connections.mysql.database')
        );

        $result = DB::selectOne(
            'SELECT DATABASE() AS database_name'
        );

        $this->assertSame(
            'ucpms_testing',
            $result->database_name
        );
    }
}