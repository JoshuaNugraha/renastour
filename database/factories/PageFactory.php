<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\PageKey;
use App\Models\Page;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Page>
 */
class PageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'page' => PageKey::Home,
            'content' => [],
        ];
    }

    public function home(): static
    {
        return $this->state(fn (): array => [
            'page' => PageKey::Home,
        ]);
    }

    public function footer(): static
    {
        return $this->state(fn (): array => [
            'page' => PageKey::Footer,
        ]);
    }

    public function companyProfile(): static
    {
        return $this->state(fn (): array => [
            'page' => PageKey::CompanyProfile,
        ]);
    }
}
