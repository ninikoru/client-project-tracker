<?php

namespace App\Enums;

/**
 * Valid project priorities, ordered low to high so callers can sort on
 * the enum's declaration order if they ever need to (e.g. `orderBy` on
 * a derived weight column).
 */
enum ProjectPriority: string
{
    case Low = 'Low';
    case Medium = 'Medium';
    case High = 'High';

    /**
     * All raw values, e.g. for validation rules and the frontend filter list.
     *
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function slug(): string
    {
        return match ($this) {
            self::Low => 'low',
            self::Medium => 'medium',
            self::High => 'high',
        };
    }
}
