<?php

namespace App\Http\Resources;

use App\Models\Asset;
use App\Support\AssetCatalog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Asset */
class AssetResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $ownedDays = max(0, -1 * ($this->signedDays($this->purchase_date) ?? 0));
        $bookValue = (int) round(((int) ($this->price ?? 0)) * max(0.1, 1 - ($ownedDays / (4 * 365))));

        return [
            'id' => $this->id,
            'code' => $this->code,
            'barcode' => $this->barcode ?: $this->code,
            'name' => $this->name,
            'category' => $this->category,
            'brand' => $this->brand,
            'company' => $this->company ?: 'aeris',
            'company_name' => AssetCatalog::companyName($this->company),
            'specs' => $this->specs,
            'processor' => $this->processor,
            'processor_type' => $this->processor_type,
            'ram' => $this->ram,
            'storage' => $this->storage,
            'gpu' => $this->gpu,
            'gpu_type' => $this->gpu_type,
            'serial' => $this->serial,
            'status' => $this->status,
            'placement' => $this->placement,
            'condition' => $this->condition,
            'department' => $this->department,
            'assigned_to' => $this->assigned_to,
            'location' => $this->location,
            'purchase_date' => $this->purchase_date?->toDateString(),
            'price' => $this->price,
            'warranty_end' => $this->warranty_end?->toDateString(),
            'last_maintenance' => $this->last_maintenance?->toDateString(),
            'warranty_days' => $this->signedDays($this->warranty_end),
            'next_maintenance' => $this->nextMaintenance()?->toDateString(),
            'maintenance_days' => $this->signedDays($this->nextMaintenance()),
            'book_value' => $bookValue,
            'age_days' => $ownedDays,
            'activities' => $this->whenLoaded('activities', fn () => $this->activities->map(fn ($activity) => [
                'type' => $activity->type,
                'text' => $activity->text,
                'occurred_on' => $activity->occurred_on?->toDateString(),
            ])->values()),
            'holders' => $this->whenLoaded('activities', fn () => $this->holderHistory()),
            'images' => $this->whenLoaded('images', fn () => $this->images->map(fn ($image) => [
                'id' => $image->id,
                'name' => $image->original_name,
                'url' => '/assets/'.$this->id.'/images/'.$image->id,
            ])->values()),
            'print_logs' => $this->whenLoaded('printLogs', fn () => $this->printLogs->take(50)->map(fn ($log) => $log->toLogArray())->values()),
            'assigned_parts' => $this->whenLoaded('assignedParts', fn () => $this->assignedParts->map(fn ($part) => [
                'id' => $part->id,
                'code' => $part->code,
                'name' => $part->name,
                'serial' => $part->serial,
                'barcode' => $part->barcode,
                'category' => $part->category,
                'spec' => $part->spec,
                'quantity' => $part->quantity,
                'images' => $part->relationLoaded('images')
                    ? $part->images->map(fn ($image) => [
                        'id' => $image->id,
                        'name' => $image->original_name,
                        'url' => '/parts/'.$part->id.'/images/'.$image->id,
                    ])->values()
                    : [],
            ])->values()),
        ];
    }
}
