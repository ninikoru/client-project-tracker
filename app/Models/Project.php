<?php

namespace App\Models;

use App\Enums\ProjectPriority;
use App\Enums\ProjectStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    /** @use HasFactory<\Database\Factories\ProjectFactory> */
    use HasFactory;

    protected $fillable = [
        'client_name',
        'project_name',
        'description',
        'status',
        'priority',
        'start_date',
        'due_date',
    ];

    protected function casts(): array
    {
        return [
            'status' => ProjectStatus::class,
            'priority' => ProjectPriority::class,
            'start_date' => 'date',
            'due_date' => 'date',
        ];
    }

    /**
     * Restrict to projects whose client or project name contains the given
     * term. Kept on the model (rather than inline in the controller) so the
     * "what counts as a match" rule lives in one place and stays testable
     * on its own.
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(function (Builder $query) use ($term) {
            $query->where('client_name', 'like', "%{$term}%")
                ->orWhere('project_name', 'like', "%{$term}%");
        });
    }

    public function scopeStatus(Builder $query, ?string $status): Builder
    {
        if (blank($status)) {
            return $query;
        }

        return $query->where('status', $status);
    }

    public function scopePriority(Builder $query, ?string $priority): Builder
    {
        if (blank($priority)) {
            return $query;
        }

        return $query->where('priority', $priority);
    }

    public function scopeSorted(Builder $query, ?string $sortBy, ?string $sortDir): Builder
    {
        $direction = strtolower((string) $sortDir) === 'asc' ? 'asc' : 'desc';

        return match ($sortBy) {
            'priority' => $query->orderByRaw(self::rankSql('priority', ProjectPriority::cases()) . " {$direction}"),
            'status' => $query->orderByRaw(self::rankSql('status', ProjectStatus::cases()) . " {$direction}"),
            'due_date', 'start_date', 'client_name', 'project_name', 'created_at' => $query->orderBy($sortBy, $direction),
            default => $query->orderBy('created_at', $direction),
        };
    }

    private static function rankSql(string $column, array $cases): string
    {
        $whens = collect($cases)
            ->map(fn($case, $rank) => "WHEN '{$case->value}' THEN {$rank}")
            ->implode(' ');

        return "CASE {$column} {$whens} END";
    }
}
