<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\ReaderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DictionaryController extends Controller
{
    public function __construct(
        private readonly ReaderService $reader,
    ) {}

    public function lookup(Request $request): JsonResponse
    {
        $word = trim((string) $request->query('word', ''));
        if ($word === '') {
            return response()->json([
                'found' => false,
                'word' => '',
                'entry' => null,
            ]);
        }

        $entry = $this->reader->lookupWord($word);

        if ($entry === null) {
            return response()->json([
                'found' => false,
                'word' => $word,
                'entry' => null,
            ]);
        }

        return response()->json([
            'found' => true,
            'word' => $word,
            'entry' => [
                'word' => $entry->word,
                'pronunciation' => $entry->pronunciation,
                'part_of_speech' => $entry->part_of_speech,
                'meaning_bn' => $entry->meaning_bn,
                'meaning_en' => $entry->meaning_en,
                'example_bn' => $entry->example_bn,
            ],
        ]);
    }
}
