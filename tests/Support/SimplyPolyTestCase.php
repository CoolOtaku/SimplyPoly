<?php

declare(strict_types=1);

namespace SimplyPoly\Tests\Support;

use PHPUnit\Framework\TestCase;

abstract class SimplyPolyTestCase extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        \simplypoly_test_reset();
        \SimplyPoly\Helper::init();
    }
}
