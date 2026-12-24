<?php

namespace App\Support;

/**
 * Preload hints for the code-split reader engines.
 *
 * `resources/js/reader.js` loads epub.js + JSZip (reflowable books) and pdf.js
 * (fixed-layout books) through dynamic `import()`, so a book downloads only the engine it
 * needs. Vite emits no preload hints for dynamic imports, which would leave the browser to
 * discover the engine chunk only after it has fetched and parsed reader.js — an avoidable
 * round trip right on the reader's critical path. These hints put the engine request in the
 * very first HTML response instead.
 */
class ReaderAssets
{
    /** @var array<string, mixed>|null */
    private static ?array $manifest = null;

    /**
     * Module URLs for the one engine the given book will actually load.
     *
     * @return list<string>
     */
    public static function enginePreloads(bool $isFixedLayout): array
    {
        $manifest = self::manifest();
        $dynamicImports = $manifest['resources/js/reader.js']['dynamicImports'] ?? null;

        if (! is_array($dynamicImports)) {
            return [];
        }

        // Chunk keys carry a content hash, so match on the source path rather than the key.
        $wanted = array_filter($dynamicImports, static function (string $key) use ($isFixedLayout): bool {
            $isPdfEngine = str_contains($key, 'pdfjs-dist/build/pdf.mjs');
            $isEpubEngine = str_contains($key, 'epubjs') || str_contains($key, 'jszip');

            return $isFixedLayout ? $isPdfEngine : $isEpubEngine;
        });

        $files = [];
        foreach ($wanted as $key) {
            self::collectChunk($manifest, $key, $files);
        }

        return array_values(array_unique($files));
    }

    /**
     * Resolve a chunk and everything it statically imports into asset URLs.
     *
     * @param  array<string, mixed>  $manifest
     * @param  list<string>  $files
     */
    private static function collectChunk(array $manifest, string $key, array &$files, int $depth = 0): void
    {
        // Guards against a malformed manifest with a circular import graph.
        if ($depth > 10 || ! isset($manifest[$key]['file'])) {
            return;
        }

        // Vite::asset() resolves a manifest KEY; these are already built file paths, so
        // build the URL against the configured build directory instead.
        $files[] = asset(self::buildDirectory() . '/' . $manifest[$key]['file']);

        foreach ($manifest[$key]['imports'] ?? [] as $import) {
            self::collectChunk($manifest, $import, $files, $depth + 1);
        }
    }

    private static function buildDirectory(): string
    {
        return trim((string) config('vite.build_path', 'build'), '/') ?: 'build';
    }

    /** @return array<string, mixed> */
    private static function manifest(): array
    {
        if (self::$manifest !== null) {
            return self::$manifest;
        }

        // With `npm run dev` the dev server serves modules directly and no manifest applies.
        if (is_file(public_path('hot'))) {
            return self::$manifest = [];
        }

        $path = public_path(self::buildDirectory() . '/manifest.json');
        if (! is_file($path)) {
            return self::$manifest = [];
        }

        $decoded = json_decode((string) file_get_contents($path), true);

        return self::$manifest = is_array($decoded) ? $decoded : [];
    }
}
