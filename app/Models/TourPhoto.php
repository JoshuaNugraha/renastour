<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasAuditUsers;
use Database\Factories\TourPhotoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

#[Fillable([
    'tour_id',
    'sequence',
    'alt',
])]
class TourPhoto extends Model implements HasMedia
{
    /** @use HasFactory<TourPhotoFactory> */
    use HasAuditUsers, HasFactory, InteractsWithMedia;

    public const string MEDIA_COLLECTION = 'photo';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tour_id' => 'integer',
            'sequence' => 'integer',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::MEDIA_COLLECTION)
            ->singleFile()
            ->useDisk('public')
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
    }

    /**
     * Get the tour that owns this photo.
     *
     * @return BelongsTo<Tour, $this>
     */
    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class, 'tour_id');
    }

    public function getPhotoMedia(): ?Media
    {
        $media = $this->getFirstMedia(self::MEDIA_COLLECTION);

        return $media instanceof Media ? $media : null;
    }

    public function getImageUrl(): ?string
    {
        return $this->getPhotoMedia()?->getUrl();
    }

    public function getImageAlt(?string $fallback = null): string
    {
        if (trim($this->alt) !== '') {
            return trim($this->alt);
        }

        $media = $this->getPhotoMedia();
        $customAlt = $media?->getCustomProperty('alt');

        if (is_string($customAlt) && trim($customAlt) !== '') {
            return trim($customAlt);
        }

        if ($fallback !== null && trim($fallback) !== '') {
            return trim($fallback);
        }

        return $this->tour?->name ?? 'Foto Paket Tour';
    }
}
