param(
    [string]$OutDir = "e:\My_Projects\LearnVow\Learnvow november 2026\qa-reports\$(Get-Date -Format 'yyyy-MM-dd')\fixtures"
)

New-Item -ItemType Directory -Force -Path $OutDir | Out-Null

# 1. Generate valid tiny PNG images (cover, banner, id-doc) using System.Drawing or PHP GD fallback
$phpScript = @'
<?php
$out = $argv[1];

// Helper: create clean tiny PNG via GD (or minimal valid 1x1 PNG binary if GD unavailable)
function makePng(string $path, int $w, int $h, array $rgb, string $label): void {
    if (function_exists('imagecreatetruecolor')) {
        $im = imagecreatetruecolor($w, $h);
        $bg = imagecolorallocate($im, $rgb[0], $rgb[1], $rgb[2]);
        $fg = imagecolorallocate($im, 253, 248, 238);
        imagefilledrectangle($im, 0, 0, $w, $h, $bg);
        imagestring($im, 4, 20, (int)($h / 2) - 8, $label, $fg);
        imagepng($im, $path);
        imagedestroy($im);
        return;
    }
    // Minimal valid 1x1 PNG fallback
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
    file_put_contents($path, $png);
}

makePng("$out/qa-cover.png", 400, 600, [27, 94, 59], 'QA Cover [QA-TEST]');
makePng("$out/qa-banner.png", 1200, 400, [20, 48, 74], 'QA Banner [QA-TEST]');
makePng("$out/qa-id-doc.png", 600, 380, [100, 80, 50], 'QA NID Sample');

// 2. Valid minimal PDF manuscript
$pdf = "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Count 1/Kids[3 0 R]>>endobj\n3 0 obj<</Type/Page/MediaBox[0 0 612 792]/Parent 2 0 R/Contents 4 0 R/Resources<</Font<</F1 5 0 R>>>>>>endobj\n4 0 obj<</Length 58>>stream\nBT /F1 18 Tf 72 720 Td (LearnVow [QA-TEST] Sample PDF) Tj ET\nendstream\nendobj\n5 0 obj<</Type/Font/Subtype/Type1/BaseFont/Helvetica>>endobj\nxref\n0 6\n0000000000 65535 f \n0000000009 00000 n \n0000000056 00000 n \n0000000111 00000 n \n0000000232 00000 n \n0000000340 00000 n \ntrailer<</Size 6/Root 1 0 R>>\nstartxref\n410\n%%EOF\n";
file_put_contents("$out/qa-manuscript.pdf", $pdf);

// 3. Valid minimal EPUB 3 archive (ZIP with mimetype + container.xml + content.opf + ch1.xhtml)
if (class_exists('ZipArchive')) {
    $epubPath = "$out/qa-book.epub";
    if (file_exists($epubPath)) unlink($epubPath);
    $zip = new ZipArchive();
    if ($zip->open($epubPath, ZipArchive::CREATE) === true) {
        $zip->addFromString('mimetype', 'application/epub+zip');
        $zip->setCompressionName('mimetype', ZipArchive::CM_STORE);
        $zip->addFromString('META-INF/container.xml', '<?xml version="1.0"?><container version="1.0" xmlns="urn:oasis:names:tc:opendocument:xmlns:container"><rootfiles><rootfile full-path="OEBPS/content.opf" media-type="application/oebps-package+xml"/></rootfiles></container>');
        $zip->addFromString('OEBPS/content.opf', '<?xml version="1.0" encoding="UTF-8"?><package xmlns="http://www.idpf.org/2007/opf" version="3.0" unique-identifier="uid"><metadata xmlns:dc="http://purl.org/dc/elements/1.1/"><dc:identifier id="uid">qa-test-epub-1</dc:identifier><dc:title>[QA-TEST] LearnVow Sample Book</dc:title><dc:language>bn</dc:language></metadata><manifest><item id="ch1" href="ch1.xhtml" media-type="application/xhtml+xml"/></manifest><spine><itemref idref="ch1"/></spine></package>');
        $zip->addFromString('OEBPS/ch1.xhtml', '<?xml version="1.0" encoding="UTF-8"?><html xmlns="http://www.w3.org/1999/xhtml"><head><title>Chapter 1</title></head><body><h1>Chapter 1</h1><p>LearnVow [QA-TEST] sample chapter text for automated QA upload verification.</p></body></html>');
        $zip->close();
    }
}

// 4. Sad-path invalid files for upload security / MIME / size testing
file_put_contents("$out/qa-empty-corrupt.pdf", '');
file_put_contents("$out/qa-fake-epub.epub", "This is plain text disguised as an EPUB file for QA MIME rejection testing.\n");

echo "QA_FIXTURES_READY\n";
'@

$tmpPhp = Join-Path $OutDir "_gen_fixtures.php"
Set-Content -Path $tmpPhp -Value $phpScript -Encoding UTF8
php $tmpPhp $OutDir
Remove-Item -Force $tmpPhp -ErrorAction SilentlyContinue

Get-ChildItem -Path $OutDir -File | Select-Object Name, Length
