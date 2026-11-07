<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

class DomainDoesNotSendTest extends TestCase
{
    public function test_domain_sms_layer_does_not_call_http(): void
    {
        $dir = dirname(__DIR__, 2).'/app/Domain/Sms';
        $this->assertDirectoryExists($dir);

        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir)) as $file) {
            /** @var SplFileInfo $file */
            if (! $file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $source = file_get_contents($file->getPathname());
            $this->assertIsString($source);
            $this->assertStringNotContainsString(
                'Http::',
                $source,
                $file->getPathname().' must not call Http:: (platform-api owns SMS send)',
            );
        }
    }

    public function test_matching_courier_notifier_does_not_call_notify(): void
    {
        $source = file_get_contents(dirname(__DIR__, 2).'/app/Domain/Publishing/MatchingCourierNotifier.php');
        $this->assertStringNotContainsString('->notify(', $source);
    }
}
