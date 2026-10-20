<?php

namespace Sabo\Contracts;

/**
 * One logging API for every layer. Lists are summarized, never dumped.
 */
final class ProcessLog
{
    /** @var list<array<string, mixed>> */
    public array $lines = [];

    /**
     * @param  array<string, mixed>  $summary
     */
    public function begin(string $process, array $summary = []): void
    {
        $this->write('begin', $process, $summary);
    }

    /**
     * @param  array<string, mixed>  $summary
     */
    public function step(string $process, string $step, array $summary = []): void
    {
        $this->write('step', $process, ['step' => $step] + $summary);
    }

    /**
     * @param  array<string, mixed>  $summary
     */
    public function mismatch(string $process, string $kind, array $summary = []): void
    {
        $this->write('mismatch', $process, ['kind' => $kind] + $summary);
    }

    /**
     * @param  array<string, mixed>  $summary
     */
    public function end(string $process, string $outcome, array $summary = []): void
    {
        $this->write('end', $process, ['outcome' => $outcome] + $summary);
    }

    /**
     * @param  array<string, mixed>  $summary
     */
    private function write(string $event, string $process, array $summary): void
    {
        $safe = [];
        foreach ($summary as $key => $value) {
            $safe[$key] = LogSummary::of($value);
        }
        $this->lines[] = ['event' => $event, 'process' => $process] + $safe;
    }
}
