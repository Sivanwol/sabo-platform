<?php

namespace App\Support;

use Illuminate\Console\Events\ScheduledTaskFailed;
use Illuminate\Console\Events\ScheduledTaskFinished;
use Illuminate\Console\Events\ScheduledTaskSkipped;
use Illuminate\Console\Events\ScheduledTaskStarting;
use Illuminate\Support\Facades\Event;

/**
 * One listener for all scheduled runs — start / finish / fail / skip with context_id.
 */
class ObserveScheduledRuns
{
    public static function register(): void
    {
        Event::listen(ScheduledTaskStarting::class, function (ScheduledTaskStarting $event): void {
            OperationalLog::ensureContextId();
            OperationalLog::info('schedule_task_started', self::taskContext($event->task->getSummaryForDisplay()));
        });

        Event::listen(ScheduledTaskFinished::class, function (ScheduledTaskFinished $event): void {
            OperationalLog::info('schedule_task_finished', [
                ...self::taskContext($event->task->getSummaryForDisplay()),
                'runtime_ms' => (int) round($event->runtime * 1000),
            ]);
        });

        Event::listen(ScheduledTaskFailed::class, function (ScheduledTaskFailed $event): void {
            OperationalLog::error('schedule_task_failed', [
                ...self::taskContext($event->task->getSummaryForDisplay()),
                'exception_class' => $event->exception::class,
                'exception_message' => $event->exception->getMessage(),
            ]);
        });

        Event::listen(ScheduledTaskSkipped::class, function (ScheduledTaskSkipped $event): void {
            OperationalLog::info('schedule_task_skipped', self::taskContext($event->task->getSummaryForDisplay()));
        });
    }

    /**
     * @return array{area: string, schedule_task: string}
     */
    private static function taskContext(string $summary): array
    {
        return [
            'area' => 'schedule',
            'schedule_task' => $summary,
        ];
    }
}
