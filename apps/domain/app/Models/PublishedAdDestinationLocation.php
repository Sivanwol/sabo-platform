<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\PublishedAdDestinationLocationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

class PublishedAdDestinationLocation extends Model
{
    /** @use HasFactory<PublishedAdDestinationLocationFactory> */
    use HasFactory;

    protected $guarded = [];

    protected static function booted(): void
    {
        static::saving(function (PublishedAdDestinationLocation $location): void {
            self::validateTimeWindow($location);
            self::validatePickupPrecedesDestination($location);
        });

        static::creating(function (PublishedAdDestinationLocation $location): void {
            if ($location->sort_order < 1 || $location->sort_order > 5) {
                throw ValidationException::withMessages([
                    'sort_order' => __('validation.between.numeric', [
                        'attribute' => __('admin.fields.sort_order'),
                        'min' => 1,
                        'max' => 5,
                    ]),
                ]);
            }

            $existingCount = static::query()
                ->where('published_ad_id', $location->published_ad_id)
                ->count();

            if ($existingCount >= 5) {
                throw ValidationException::withMessages([
                    'destinationLocations' => __('validation.max.array', [
                        'attribute' => __('admin.fields.destination_locations'),
                        'max' => 5,
                    ]),
                ]);
            }
        });
    }

    public function publishedAd(): BelongsTo
    {
        return $this->belongsTo(PublishedAd::class);
    }

    public function cityRecord(): BelongsTo
    {
        return $this->belongsTo(City::class, 'city_id');
    }

    private static function validateTimeWindow(PublishedAdDestinationLocation $location): void
    {
        $start = self::timeValue($location->window_start_time);
        $end = self::timeValue($location->window_end_time);

        if ($start === null || $end === null) {
            throw ValidationException::withMessages([
                'window_start_time' => __('validation.required', [
                    'attribute' => __('admin.fields.window_start_time'),
                ]),
            ]);
        }

        if ($end->lessThanOrEqualTo($start)) {
            throw ValidationException::withMessages([
                'window_end_time' => __('admin.messages.window_end_after_start_required'),
            ]);
        }
    }

    private static function validatePickupPrecedesDestination(PublishedAdDestinationLocation $location): void
    {
        $destinationStart = self::timeValue($location->window_start_time);

        if ($destinationStart === null) {
            return;
        }

        $pickupEnd = PublishedAdPickupLocation::query()
            ->where('published_ad_id', $location->published_ad_id)
            ->where('sort_order', $location->sort_order)
            ->value('window_end_time');

        if ($pickupEnd === null) {
            $pickupEnd = PublishedAdPickupLocation::query()
                ->where('published_ad_id', $location->published_ad_id)
                ->whereNotNull('window_end_time')
                ->max('window_end_time');
        }

        $pickupEndTime = self::timeValue($pickupEnd);

        if ($pickupEndTime !== null && $destinationStart->lessThan($pickupEndTime->addHour())) {
            throw ValidationException::withMessages([
                'window_start_time' => __('admin.messages.destination_after_pickup_required'),
            ]);
        }
    }

    private static function timeValue(mixed $value): ?CarbonImmutable
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof \DateTimeInterface) {
            return CarbonImmutable::instance($value)->setDate(2000, 1, 1);
        }

        foreach (['H:i:s', 'H:i'] as $format) {
            try {
                $time = CarbonImmutable::createFromFormat($format, (string) $value);
            } catch (\Throwable) {
                $time = false;
            }

            if ($time !== false) {
                return $time->setDate(2000, 1, 1);
            }
        }

        return null;
    }
}
