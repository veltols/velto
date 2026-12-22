<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Ad extends Model
{
    public const PLACEMENTS = [
        'home' => 'Home page (between the sections)',
        'shop' => 'Shop and category pages (above the shoes)',
        'product' => 'Product pages (above Related products)',
    ];

    public const LABELS = ['Ad', 'Sponsored', 'Advertisement'];

    protected $fillable = [
        'name', 'placement', 'image_path', 'mobile_image_path', 'link_url', 'label',
        'alt_text', 'starts_at', 'ends_at', 'is_active', 'clicks',
    ];

    protected $casts = [
        'starts_at' => 'date',
        'ends_at' => 'date',
        'is_active' => 'boolean',
    ];

    /** Active, and today is inside the start and end dates (the end day counts). */
    public function scopeLive($query)
    {
        $today = now()->toDateString();

        return $query->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $today))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', $today));
    }

    /** One live ad for a place on the site. With several ads for the same place they take turns. */
    public static function pickFor(string $placement): ?self
    {
        try {
            return static::live()->where('placement', $placement)->get()->random(1)->first();
        } catch (\Throwable $e) {
            // No ads yet, or the table is missing: the page must still open
            return null;
        }
    }

    public function isLive(): bool
    {
        return static::live()->whereKey($this->id)->exists();
    }

    public function imageUrl(): string
    {
        return Storage::url($this->image_path);
    }

    public function mobileImageUrl(): ?string
    {
        return $this->mobile_image_path ? Storage::url($this->mobile_image_path) : null;
    }

    public function statusLabel(): string
    {
        if (!$this->is_active) {
            return 'Paused';
        }
        $today = now()->startOfDay();
        if ($this->starts_at && $this->starts_at->gt($today)) {
            return 'Scheduled';
        }
        if ($this->ends_at && $this->ends_at->lt($today)) {
            return 'Ended';
        }
        return 'Live';
    }
}
