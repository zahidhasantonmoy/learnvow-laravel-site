<?php

declare(strict_types=1);

/**
 * Cross-platform QA upload fixture generator (Windows / Linux / macOS).
 * Usage: php generate-qa-fixtures.php [output_directory]
 */
$outDir = $argv[1] ?? (getcwd().DIRECTORY_SEPARATOR.'qa-fixtures');

if (! is_dir($outDir) && ! mkdir($outDir, 0775, true) && ! is_dir($outDir)) {
    fwrite(STDERR, "Failed to create fixture directory: {$outDir}\n");
    exit(1);
}

function makePng(string $path, int $w, int $h, array $rgb, string $label): void
{
    if (function_exists('imagecreatetruecolor')) {
        $im = imagecreatetruecolor($w, $h);
        $bg = imagecolorallocate($im, $rgb[0], $rgb[1], $rgb[2]);
        $fg = imagecolorallocate($im, 253, 248, 238);
        imagefilledrectangle($im, 0, 0, $w, $h, $bg);
        imagestring($im, 4, 20, (int) ($h / 2) - 8, $label, $fg);
        imagepng($im, $path);
        imagedestroy($im);

        return;
    }

    // Minimal valid 1x1 PNG fallback when GD is unavailable
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
    file_put_contents($path, $png);
}

// 1. Valid image fixtures (Cover, Banner, NID/KYC ID)
makePng($outDir.DIRECTORY_SEPARATOR.'qa-cover.png', 400, 600, [27, 94, 59], 'QA Cover [QA-TEST]');
makePng($outDir.DIRECTORY_SEPARATOR.'qa-banner.png', 1200, 400, [20, 48, 74], 'QA Banner [QA-TEST]');
makePng($outDir.DIRECTORY_SEPARATOR.'qa-id-doc.png', 600, 380, [100, 80, 50], 'QA NID Sample');

// 2. Valid minimal PDF manuscript
$pdf = "%PDF-1.4\n"
    ."1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n"
    ."2 0 obj<</Type/Pages/Count 1/Kids[3 0 R]>>endobj\n"
    ."3 0 obj<</Type/Page/MediaBox[0 0 612 792]/Parent 2 0 R/Contents 4 0 R/Resources<</Font<</F1 5 0 R>>>>>>endobj\n"
    ."4 0 obj<</Length 58>>stream\nBT /F1 18 Tf 72 720 Td (LearnVow [QA-TEST] Sample PDF) Tj ET\nendstream\nendobj\n"
    ."5 0 obj<</Type/Font/Subtype/Type1/BaseFont/Helvetica>>endobj\n"
    ."xref\n0 6\n0000000000 65535 f \n0000000009 00000 n \n0000000056 00000 n \n0000000111 00000 n \n0000000232 00000 n \n0000000340 00000 n \n"
    ."trailer<</Size 6/Root 1 0 R>>\nstartxref\n410\n%%EOF\n";
file_put_contents($outDir.DIRECTORY_SEPARATOR.'qa-manuscript.pdf', $pdf);

// 3. Valid minimal EPUB 3 archive (requires ZipArchive extension)
if (class_exists('ZipArchive')) {
    $epubPath = $outDir.DIRECTORY_SEPARATOR.'qa-book.epub';
    if (file_exists($epubPath)) {
        unlink($epubPath);
    }
    $zip = new ZipArchive;
    if ($zip->open($epubPath, ZipArchive::CREATE) === true) {
        $zip->addFromString('mimetype', 'application/epub+zip');
        $zip->setCompressionName('mimetype', ZipArchive::CM_STORE);
        $zip->addFromString(
            'META-INF/container.xml',
            '<?xml version="1.0"?><container version="1.0" xmlns="urn:oasis:names:tc:opendocument:xmlns:container"><rootfiles><rootfile full-path="OEBPS/content.opf" media-type="application/oebps-package+xml"/></rootfiles></container>'
        );
        $zip->addFromString(
            'OEBPS/content.opf',
            '<?xml version="1.0" encoding="UTF-8"?><package xmlns="http://www.idpf.org/2007/opf" version="3.0" unique-identifier="uid"><metadata xmlns:dc="http://purl.org/dc/elements/1.1/"><dc:identifier id="uid">qa-test-epub-1</dc:identifier><dc:title>[QA-TEST] LearnVow Sample Book</dc:title><dc:language>bn</dc:language></metadata><manifest><item id="ch1" href="ch1.xhtml" media-type="application/xhtml+xml"/></manifest><spine><itemref idref="ch1"/></spine></package>'
        );
        $zip->addFromString(
            'OEBPS/ch1.xhtml',
            '<?xml version="1.0" encoding="UTF-8"?><html xmlns="http://www.w3.org/1999/xhtml"><head><title>Chapter 1</title></head><body><h1>Chapter 1</h1><p>LearnVow [QA-TEST] sample chapter text for automated QA upload verification.</p></body></html>'
        );
        $zip->close();
    }
}

// 4. Sad-path invalid files for upload security / MIME / size rejection testing
file_put_contents($outDir.DIRECTORY_SEPARATOR.'qa-empty-corrupt.pdf', '');
file_put_contents($outDir.DIRECTORY_SEPARATOR.'qa-fake-epub.epub', "Plain text disguised as EPUB for MIME validation QA testing.\n");

echo "QA_FIXTURES_READY: {$outDir}\n";
foreach (scandir($outDir) ?: [] as $file) {
    if ($file === '.' || $file === '..') {
        continue;
    }
    $full = $outDir.DIRECTORY_SEPARATOR.$file;
    if (is_file($full)) {
        printf("  %-24s %d bytes\n", $file, filesize($full));
    }
}
