<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Banner extends Model
{
    public const CATEGORIES = [
        'outage' => 'Problema en servicio',
        'delay' => 'Demora / Aviso',
        'maintenance' => 'Mantenimiento',
        'info' => 'Información / Novedad',
    ];

    protected $fillable = [
        'title', 'content', 'type', 'category', 'priority',
        'requires_acknowledgement', 'is_active', 'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'priority' => 'integer',
        'requires_acknowledgement' => 'boolean',
    ];

    public function getCategoryAttribute(?string $value): string
    {
        return isset(self::CATEGORIES[$value]) ? $value : match ($this->type) {
            'danger' => 'outage',
            'warning' => 'delay',
            default => 'info',
        };
    }

    public function scopeInAnnouncementOrder(Builder $query): Builder
    {
        return $query->orderByRaw("CASE COALESCE(category, CASE type WHEN 'danger' THEN 'outage' WHEN 'warning' THEN 'delay' ELSE 'info' END)
            WHEN 'outage' THEN 0 WHEN 'delay' THEN 1 WHEN 'maintenance' THEN 2 ELSE 3 END")
            ->orderByDesc('priority')
            ->orderBy('sort_order')
            ->orderByDesc('updated_at')
            ->orderByDesc('id');
    }

    public static function activeAnnouncements(): Collection
    {
        $query = static::query()->where('is_active', true);

        if (Schema::hasColumn('banners', 'category')) {
            return $query->inAnnouncementOrder()->get();
        }

        // Keep older test schemas and deployments readable before the migration.
        $categories = array_flip(array_keys(self::CATEGORIES));

        return $query->get()->sortBy(fn (self $banner) => [
            $categories[$banner->category],
            -($banner->priority ?? 0),
            $banner->sort_order,
            -($banner->updated_at?->getTimestamp() ?? 0),
            -$banner->id,
        ])->values();
    }

    public function announcementHash(): string
    {
        return hash('sha256', json_encode([
            $this->id,
            $this->getRawOriginal('updated_at'),
            $this->title,
            $this->content,
            $this->category,
            $this->priority ?? 0,
            $this->sort_order ?? 0,
            $this->requires_acknowledgement ?? true,
        ], JSON_THROW_ON_ERROR));
    }

    public static function pendingHashes(Collection $announcements, int $userId): array
    {
        $required = $announcements
            ->filter(fn (self $banner) => $banner->requires_acknowledgement ?? true)
            ->map(fn (self $banner) => $banner->announcementHash())
            ->values();

        if ($required->isEmpty() || !Schema::hasTable('banner_acknowledgements')) {
            return $required->all();
        }

        $acknowledged = DB::table('banner_acknowledgements')
            ->where('user_id', $userId)
            ->whereIn('announcement_hash', $required)
            ->pluck('announcement_hash');

        return $required->diff($acknowledged)->values()->all();
    }
}
