<?php

namespace Database\Factories;

use App\Models\Banner;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Banner>
 */
class BannerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(4),
            'title_bn' => 'নতুন বাংলা ইবুক সংগ্রহ',
            'subtitle' => fake()->sentence(8),
            'subtitle_bn' => 'সাত দিনের ফ্রি ট্রায়াল শুরু করুন আজই।',
            'image_url' => null,
            'link_url' => '/bn',
            'placement' => 'home_hero',
            'sort_order' => 1,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addMonth(),
            'is_active' => true,
        ];
    }
}
