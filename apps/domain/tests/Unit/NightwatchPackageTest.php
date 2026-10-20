<?php

namespace Tests\Unit;

use Laravel\Nightwatch\NightwatchServiceProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NightwatchPackageTest extends TestCase
{
    #[Test]
    public function nightwatch_is_installed_and_enabled_via_env(): void
    {
        $this->assertTrue(class_exists(NightwatchServiceProvider::class));
        $this->assertFalse((bool) config('nightwatch.enabled'));
    }
}
