<?php

namespace App\Enums;

/**
 * Valid project statuses.
 *
 * Backed by the exact strings used in the API and UI, so the enum itself
 * is the single source of truth for "what counts as a valid status" -
 * Eloquent casts to/from it, and Http\Requests validate against it.
 */
enum ProjectStatus: string
{
    case Planning = 'Planning';
    case InProgress = 'In Progress';
    case OnHold = 'On Hold';
    case Completed = 'Completed';

    /**
     * All raw values, e.g. for validation rules and the frontend filter list.
     *
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * A stable slug for CSS classes (e.g. status badge colors), since the
     * label itself contains spaces.
     */
    public function slug(): string
    {
        return match ($this) {
            self::Planning => 'planning',
            self::InProgress => 'in-progress',
            self::OnHold => 'on-hold',
            self::Completed => 'completed',
        };
    }
}
