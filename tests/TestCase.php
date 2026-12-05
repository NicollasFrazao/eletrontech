<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

/**
 * Base class of the tests that boot the application.
 */
abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // The pages load the built script with @vite; the tests read the pages, not the build, which CI never runs.
        $this->withoutVite();
    }
}
