<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PageKey;
use App\Models\Concerns\HasAuditUsers;
use Database\Factories\PageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

#[Fillable(['page', 'content'])]
class Page extends Model implements HasMedia
{
    /** @use HasFactory<PageFactory> */
    use HasAuditUsers, HasFactory, InteractsWithMedia;

    public const string COMPANY_PROFILE_STORY_IMAGE_COLLECTION = 'company_profile_story_image';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'page' => PageKey::class,
            'content' => 'array',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::COMPANY_PROFILE_STORY_IMAGE_COLLECTION)
            ->singleFile()
            ->useDisk('public')
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
    }

    public function getCompanyProfileStoryMedia(): ?Media
    {
        $media = $this->getFirstMedia(self::COMPANY_PROFILE_STORY_IMAGE_COLLECTION);

        return $media instanceof Media ? $media : null;
    }

    /**
     * Get the ordered hero slides belonging to this page.
     *
     * @return HasMany<HomeHero, $this>
     */
    public function homeHeroes(): HasMany
    {
        return $this->hasMany(HomeHero::class, 'page_id')
            ->orderBy('sequence')
            ->orderBy('id');
    }
}
