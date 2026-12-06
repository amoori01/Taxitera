<?php

use PHPUnit\Framework\TestCase;

final class ProjectStructureTest extends TestCase
{
    public function testPublicFrontControllerExists(): void
    {
        $this->assertFileExists(dirname(__DIR__, 2) . '/public/index.php');
    }

    public function testDatabaseMigrationsExist(): void
    {
        $root = dirname(__DIR__, 3);
        $this->assertFileExists($root . '/database/migrations/001_init_schema.sql');
        $this->assertFileExists($root . '/database/migrations/002_seed_data.sql');
    }
}
