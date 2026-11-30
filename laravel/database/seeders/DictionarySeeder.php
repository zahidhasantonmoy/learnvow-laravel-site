<?php

namespace Database\Seeders;

use App\Models\DictionaryEntry;
use Illuminate\Database\Seeder;

class DictionarySeeder extends Seeder
{
    public function run(): void
    {
        $entries = [
            ['word' => 'অঙ্গীকার', 'pronunciation' => 'ong-gi-kar', 'part_of_speech' => 'বিশেষ্য / Noun', 'meaning_bn' => 'প্রতিজ্ঞা, দৃঢ় সংকল্প বা প্রতিশ্রুতি।', 'meaning_en' => 'A solemn vow, pledge, or firm commitment.', 'example_bn' => 'শেখার অঙ্গীকার নিয়ে প্রতিদিন অন্তত বিশ মিনিট পড়া উচিত।'],
            ['word' => 'কাব্যগ্রন্থ', 'pronunciation' => 'kab-bo-gron-tho', 'part_of_speech' => 'বিশেষ্য / Noun', 'meaning_bn' => 'কবিতার সংকলন বা বই।', 'meaning_en' => 'A published collection or volume of poetry.', 'example_bn' => 'গীতাঞ্জলি বাংলা সাহিত্যের অন্যতম শ্রেষ্ঠ কাব্যগ্রন্থ।'],
            ['word' => 'কোলাহল', 'pronunciation' => 'ko-la-hol', 'part_of_speech' => 'বিশেষ্য / Noun', 'meaning_bn' => 'বহু মানুষের সম্মিলিত শব্দ, গোলমাল বা শোরগোল।', 'meaning_en' => 'Tumult, clamor, or loud urban bustle.', 'example_bn' => 'বৃষ্টি নামলে শহরের কোলাহল কিছুটা কমে আসে।'],
            ['word' => 'মনোযোগ', 'pronunciation' => 'mo-no-jog', 'part_of_speech' => 'বিশেষ্য / Noun', 'meaning_bn' => 'কোনো বিষয়ে মন নিবিষ্ট করা, একাগ্রতা।', 'meaning_en' => 'Deep attention, concentration, or mindfulness.', 'example_bn' => 'গভীর মনোযোগ দিয়ে পড়লে কঠিন অধ্যায়ও সহজ লাগে।'],
            ['word' => 'নিরবচ্ছিন্ন', 'pronunciation' => 'ni-ro-boch-chhin-no', 'part_of_speech' => 'বিশেষণ / Adjective', 'meaning_bn' => 'কোনো বাধা বা বিরতিহীন, একটানা।', 'meaning_en' => 'Uninterrupted, continuous, unbroken.', 'example_bn' => 'নিরবচ্ছিন্ন চর্চাই দক্ষতা তৈরি করে।'],
            ['word' => 'চিরায়ত', 'pronunciation' => 'chi-ra-yo-to', 'part_of_speech' => 'বিশেষণ / Adjective', 'meaning_bn' => 'চিরকালীন, কালজয়ী বা সর্বকালের।', 'meaning_en' => 'Timeless, classic, enduring across eras.', 'example_bn' => 'চিরায়ত সাহিত্য প্রজন্ম থেকে প্রজন্মে পাঠককে অনুপ্রাণিত করে।'],
            ['word' => 'বিবর্তন', 'pronunciation' => 'bi-bor-ton', 'part_of_speech' => 'বিশেষ্য / Noun', 'meaning_bn' => 'ধীরে ধীরে পরিবর্তন ও বিকাশ।', 'meaning_en' => 'Evolution, gradual development or transformation.', 'example_bn' => 'বাংলা কবিতার বিবর্তন অত্যন্ত সমৃদ্ধ।'],
            ['word' => 'সম্ভার', 'pronunciation' => 'shom-bhar', 'part_of_speech' => 'বিশেষ্য / Noun', 'meaning_bn' => 'বিপুল সংগ্রহ বা ভাণ্ডার।', 'meaning_en' => 'A rich collection, treasury, or assortment.', 'example_bn' => 'লাইব্রেরিতে দুর্লভ বইয়ের বিশাল সম্ভার রয়েছে।'],
            ['word' => 'ঐতিহ্য', 'pronunciation' => 'oi-tij-jho', 'part_of_speech' => 'বিশেষ্য / Noun', 'meaning_bn' => 'পরম্পরাগত সংস্কৃতি, ইতিহাস ও গৌরবময় উত্তরাধিকার।', 'meaning_en' => 'Heritage, tradition, cultural legacy.', 'example_bn' => 'বাংলার লোকসাহিত্য আমাদের সমৃদ্ধ ঐতিহ্য।'],
            ['word' => 'যুক্তাক্ষর', 'pronunciation' => 'juk-tak-khor', 'part_of_speech' => 'বিশেষ্য / Noun', 'meaning_bn' => 'একাধিক ব্যঞ্জনবর্ণের মিলনে গঠিত বর্ণ।', 'meaning_en' => 'A Bengali conjunct consonant ligature.', 'example_bn' => 'ভালো ফন্টে বাংলা যুক্তাক্ষর স্পষ্টভাবে দেখা যায়।'],
            ['word' => 'অধ্যায়', 'pronunciation' => 'od-dhay', 'part_of_speech' => 'বিশেষ্য / Noun', 'meaning_bn' => 'গ্রন্থের নির্দিষ্ট অংশ বা পরিচ্ছেদ।', 'meaning_en' => 'A chapter or section of a book.', 'example_bn' => 'প্রথম অধ্যায়টি সবার জন্য ফ্রি নমুনা হিসেবে খোলা আছে।'],
            ['word' => 'পাঠক', 'pronunciation' => 'pa-thok', 'part_of_speech' => 'বিশেষ্য / Noun', 'meaning_bn' => 'যিনি বই বা লেখা পাঠ করেন।', 'meaning_en' => 'A reader.', 'example_bn' => 'সচেতন পাঠক ভালো বই খুঁজে নেন।'],
            ['word' => 'প্রজ্ঞা', 'pronunciation' => 'prog-ga', 'part_of_speech' => 'বিশেষ্য / Noun', 'meaning_bn' => 'গভীর জ্ঞান, তীক্ষ্ণ বুদ্ধি ও দূরদর্শিতা।', 'meaning_en' => 'Wisdom, deep insight, and sagacity.', 'example_bn' => 'অভিজ্ঞতা ও অধ্যয়ন মানুষকে প্রজ্ঞা দান করে।'],
            ['word' => 'বৃষ্টি', 'pronunciation' => 'brish-ti', 'part_of_speech' => 'বিশেষ্য / Noun', 'meaning_bn' => 'মেঘ থেকে ঝরে পড়া জলবিন্দু, বর্ষণ।', 'meaning_en' => 'Rain, rainfall.', 'example_bn' => 'শ্রাবণের বৃষ্টিতে পুরান ঢাকা নতুন রূপ পায়।'],
            ['word' => 'সংকলন', 'pronunciation' => 'shong-ko-lon', 'part_of_speech' => 'বিশেষ্য / Noun', 'meaning_bn' => 'বিভিন্ন লেখা একত্র করে তৈরি গ্রন্থ বা সংগ্রহ।', 'meaning_en' => 'Anthology or compilation.', 'example_bn' => 'এটি সমকালীন ছোটগল্পের একটি নির্বাচিত সংকলন।'],
            ['word' => 'architecture', 'pronunciation' => 'ahr-ki-tek-cher', 'part_of_speech' => 'Noun', 'meaning_bn' => 'স্থাপত্য বা সফটওয়্যার সিস্টেমের সুবিন্যস্ত কাঠামো।', 'meaning_en' => 'The structured design and organization of a building or software system.', 'example_bn' => 'সার্ভিস লেয়ার আর্কিটেকচার কোডকে পরিষ্কার রাখে।'],
            ['word' => 'focus', 'pronunciation' => 'foh-kuhs', 'part_of_speech' => 'Noun / Verb', 'meaning_bn' => 'কেন্দ্রবিন্দু বা একনিষ্ঠ মনোযোগ দেওয়া।', 'meaning_en' => 'The center of interest or concentrated mental effort.', 'example_bn' => 'Deep focus builds lasting mastery.'],
            ['word' => 'heritage', 'pronunciation' => 'her-i-tij', 'part_of_speech' => 'Noun', 'meaning_bn' => 'ঐতিহ্য বা পূর্বপুরুষদের সাংস্কৃতিক উত্তরাধিকার।', 'meaning_en' => 'Cultural traditions, achievements, and history passed down through generations.', 'example_bn' => 'Bangla literary heritage spans centuries.'],
        ];

        foreach ($entries as $entry) {
            DictionaryEntry::query()->updateOrCreate(
                ['word' => $entry['word']],
                $entry + ['normalized_word' => DictionaryEntry::normalizeWord($entry['word'])]
            );
        }
    }
}
