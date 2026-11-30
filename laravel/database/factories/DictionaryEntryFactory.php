<?php

namespace Database\Factories;

use App\Models\DictionaryEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DictionaryEntry>
 */
class DictionaryEntryFactory extends Factory
{
    public function definition(): array
    {
        $word = fake()->unique()->word();

        return [
            'word' => $word,
            'normalized_word' => DictionaryEntry::normalizeWord($word),
            'pronunciation' => $word,
            'part_of_speech' => 'noun',
            'meaning_bn' => 'নমুনা বাংলা অর্থ',
            'meaning_en' => fake()->sentence(6),
            'example_bn' => null,
        ];
    }
}
