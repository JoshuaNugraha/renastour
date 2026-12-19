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

#[Fillable(['page', 'content'])]
class Page extends Model
{
    /** @use HasFactory<PageFactory> */
    use HasAuditUsers, HasFactory;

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
