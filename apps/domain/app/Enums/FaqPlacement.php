<?php

namespace App\Enums;

enum FaqPlacement: string
{
    case Home = 'home';
    case CourierHighlights = 'courier_highlights';
    case CourierQuestions = 'courier_questions';

    public function maxPublished(): int
    {
        return match ($this) {
            self::Home, self::CourierQuestions => 6,
            self::CourierHighlights => 4,
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $placement): string => $placement->value, self::cases());
    }
}
