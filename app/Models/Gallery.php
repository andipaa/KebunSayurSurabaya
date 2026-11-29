<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Gallery extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'type',
        'source_type',
        'media_path',
        'thumbnail',
        'video_url',
        'embed_id',
        'description',
        'is_featured',
        'is_active',
        'order_column',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'order_column' => 'integer',
        ];
    }

    public static function boot(): void
    {
        parent::boot();

        static::saving(function (self $gallery) {
            if ($gallery->type === 'video' && ! empty($gallery->video_url)) {
                $parsed = self::parseVideoUrl($gallery->video_url);
                if ($parsed['source_type'] !== 'unknown') {
                    $gallery->source_type = $parsed['source_type'];
                    $gallery->embed_id = $parsed['embed_id'];
                }
            }
        });
    }

    public static function parseVideoUrl(?string $url): array
    {
        if (empty($url)) {
            return ['source_type' => 'unknown', 'embed_id' => null];
        }

        $url = trim($url);

        // YouTube
        if (preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/|youtube\.com\/shorts\/)([^"&?\/ ]{11})/i', $url, $matches)) {
            return [
                'source_type' => 'youtube',
                'embed_id' => $matches[1],
            ];
        }

        // TikTok
        if (preg_match('/tiktok\.com\/@[^\/]+\/video\/(\d+)/i', $url, $matches)) {
            return [
                'source_type' => 'tiktok',
                'embed_id' => $matches[1],
            ];
        }

        // Instagram (Reels, Posts, TV)
        if (preg_match('/instagram\.com\/(?:p|reel|tv)\/([A-Za-z0-9_-]+)/i', $url, $matches)) {
            return [
                'source_type' => 'instagram',
                'embed_id' => $matches[1],
            ];
        }

        return [
            'source_type' => 'unknown',
            'embed_id' => null,
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function getThumbnailUrl(): string
    {
        if (! empty($this->thumbnail)) {
            return str_starts_with($this->thumbnail, 'http') || str_starts_with($this->thumbnail, '/')
                ? $this->thumbnail
                : '/storage/' . $this->thumbnail;
        }

        if (! empty($this->media_path) && $this->type === 'foto') {
            return str_starts_with($this->media_path, 'http') || str_starts_with($this->media_path, '/')
                ? $this->media_path
                : '/storage/' . $this->media_path;
        }

        if ($this->source_type === 'youtube' && ! empty($this->embed_id)) {
            return "https://img.youtube.com/vi/{$this->embed_id}/hqdefault.jpg";
        }

        return '/images/gallery/kebun-skrg.webp';
    }

    public function getMediaUrl(): string
    {
        if (! empty($this->media_path)) {
            return str_starts_with($this->media_path, 'http') || str_starts_with($this->media_path, '/')
                ? $this->media_path
                : '/storage/' . $this->media_path;
        }

        return $this->video_url ?? '';
    }

    public function getEmbedUrl(): ?string
    {
        if ($this->source_type === 'youtube' && ! empty($this->embed_id)) {
            return "https://www.youtube-nocookie.com/embed/{$this->embed_id}?autoplay=1&rel=0";
        }

        if ($this->source_type === 'tiktok' && ! empty($this->embed_id)) {
            return "https://www.tiktok.com/embed/v2/{$this->embed_id}";
        }

        if ($this->source_type === 'instagram' && ! empty($this->embed_id)) {
            return "https://www.instagram.com/p/{$this->embed_id}/embed/";
        }

        return null;
    }

    public function getInstagramPermalink(): ?string
    {
        if ($this->source_type === 'instagram' && ! empty($this->embed_id)) {
            return "https://www.instagram.com/reel/{$this->embed_id}/";
        }

        return $this->video_url;
    }

    public function getBadgeLabel(): string
    {
        return match ($this->source_type) {
            'youtube' => 'YouTube',
            'tiktok' => 'TikTok',
            'instagram' => 'Instagram',
            'file_video' => 'Video Kebun',
            default => 'Foto Kebun',
        };
    }

    public function getBadgeColor(): string
    {
        return match ($this->source_type) {
            'youtube' => 'bg-[#FF0000] text-white',
            'instagram' => 'bg-gradient-to-r from-[#833AB4] via-[#FD1D1D] to-[#F77737] text-white',
            'tiktok' => 'bg-black text-white',
            'file_video' => 'bg-brand-800 text-white',
            default => 'bg-emerald-700 text-white',
        };
    }
}
