<?php

namespace App\Models;

use App\Support\AssetCatalog;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

#[Fillable([
    'code', 'barcode', 'name', 'category', 'brand', 'company', 'specs', 'processor', 'processor_type', 'ram', 'storage', 'gpu', 'gpu_type', 'serial', 'status', 'placement', 'condition',
    'department', 'assigned_to', 'employee_id', 'location', 'purchase_date', 'price',
    'warranty_end', 'last_maintenance',
])]
class Asset extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'purchase_date' => 'date',
            'warranty_end' => 'date',
            'last_maintenance' => 'date',
            'price' => 'integer',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(AssetActivity::class)->orderByDesc('occurred_on')->orderByDesc('id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(AssetImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function printLogs(): MorphMany
    {
        return $this->morphMany(LabelPrint::class, 'printable')->orderByDesc('printed_at')->orderByDesc('id');
    }

    public function repairs(): HasMany
    {
        return $this->hasMany(Repair::class);
    }

    public function rentals(): HasMany
    {
        return $this->hasMany(Rental::class);
    }

    public function nextMaintenance(): ?Carbon
    {
        return $this->last_maintenance?->copy()->addDays(AssetCatalog::maintenanceInterval($this->category));
    }

    public function signedDays(?Carbon $date): ?int
    {
        return $date ? (int) round(today()->diffInDays($date, false)) : null;
    }

    public function isUnderWarranty(): bool
    {
        return $this->warranty_end !== null && $this->warranty_end->gte(today());
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function specSummary(array $data, ?string $fallback = null): ?string
    {
        $parts = array_values(array_filter([
            self::specPart('Prosesor', $data['processor_type'] ?? null, $data['processor'] ?? null),
            self::specPart('GPU', $data['gpu_type'] ?? null, $data['gpu'] ?? null),
            self::specPart('RAM', $data['ram'] ?? null),
            self::specPart('Storage', $data['storage'] ?? null),
        ]));

        if ($parts === []) {
            return filled($data['specs'] ?? null) ? (string) $data['specs'] : $fallback;
        }

        return implode(' · ', $parts);
    }

    private static function specPart(string $label, mixed ...$values): ?string
    {
        foreach ($values as $value) {
            if (filled($value)) {
                return $label.' '.$value;
            }
        }

        return null;
    }

    /**
     * @return list<array{order: int, name: string, department: string|null, assigned_on: string|null, returned_on: string|null, current: bool}>
     */
    public function holderHistory(): array
    {
        $activities = $this->relationLoaded('activities')
            ? $this->activities->sortBy([['occurred_on', 'asc'], ['id', 'asc']])->values()
            : $this->activities()->reorder()->orderBy('occurred_on')->orderBy('id')->get();

        $holders = [];
        $open = null;

        foreach ($activities as $activity) {
            if ($activity->type === 'assign') {
                [$name, $department] = $this->parseHolder($activity->text);

                if ($open !== null && $this->sameHolder($open['name'], $name)) {
                    $open['department'] = $department ?: $open['department'];

                    continue;
                }

                if ($open !== null) {
                    $open['returned_on'] = $activity->occurred_on?->toDateString();
                    $holders[] = $open;
                }

                $open = [
                    'order' => count($holders) + 1,
                    'name' => $name,
                    'department' => $department,
                    'assigned_on' => $activity->occurred_on?->toDateString(),
                    'returned_on' => null,
                    'current' => false,
                ];

                continue;
            }

            if ($activity->type === 'return' && $open !== null) {
                $open['returned_on'] = $activity->occurred_on?->toDateString();
                $holders[] = $open;
                $open = null;
            }
        }

        if ($open !== null) {
            $holders[] = $open;
        }

        if (filled($this->assigned_to)) {
            $lastIndex = array_key_last($holders);
            $last = $lastIndex === null ? null : $holders[$lastIndex];

            if ($last === null || $last['returned_on'] !== null || ! $this->sameHolder($last['name'], $this->assigned_to)) {
                $holders[] = [
                    'order' => count($holders) + 1,
                    'name' => $this->assigned_to,
                    'department' => $this->department,
                    'assigned_on' => null,
                    'returned_on' => null,
                    'current' => true,
                ];
            } else {
                $holders[$lastIndex]['current'] = true;
                $holders[$lastIndex]['department'] ??= $this->department;
            }
        }

        return $holders;
    }

    /**
     * @return array{0: string, 1: string|null}
     */
    private function parseHolder(string $text): array
    {
        if (preg_match('/^Diserahkan ke (.+) \((.+)\)$/u', $text, $matches) === 1) {
            return [$matches[1], $matches[2]];
        }

        if (preg_match('/^Dipinjam sementara oleh (.+)$/u', $text, $matches) === 1) {
            return [$matches[1], null];
        }

        return [$text, null];
    }

    private function sameHolder(?string $left, ?string $right): bool
    {
        return mb_strtolower(trim((string) $left)) === mb_strtolower(trim((string) $right));
    }
}
