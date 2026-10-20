<?php

namespace App\Enums;

enum FaqPlacement: string
{
    case Home = 'home';
    case CourierHighlights = 'courier_highlights';
    case CourierQuestions = 'courier_questions';

    public function label(): string
    {
        return match ($this) {
            self::Home => 'דף הבית',
            self::CourierHighlights => 'שליח — הדגשות',
            self::CourierQuestions => 'שליח — שאלות',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
