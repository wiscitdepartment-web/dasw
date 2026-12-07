<?php
declare(strict_types=1);

/**
 * Build docs/company-profile.txt + docs/company-profile-chunks.json
 * from docs/company-profile.pdf when text is extractable.
 *
 * Image-only PDFs: keep/edit docs/company-profile.txt (or regenerate via
 * tools/render_pdf_pages.ps1 + tools/ocr_pdf_pages.ps1), then re-run this
 * script to refresh chunks from the text file.
 *
 * CLI:  php tools/extract_company_profile.php
 * Web:  open once while signed in as manager.
 */

$root = dirname(__DIR__);
$pdfPath = $root . '/docs/company-profile.pdf';
$txtPath = $root . '/docs/company-profile.txt';
$chunksPath = $root . '/docs/company-profile-chunks.json';
$ocrRawPath = $root . '/docs/company-profile-ocr-raw.txt';

if (PHP_SAPI !== 'cli') {
    require_once $root . '/includes/bootstrap.php';
    require_manager();
    header('Content-Type: text/plain; charset=utf-8');
}

$text = '';
$source = '';

$autoload = $root . '/vendor/autoload.php';
if (is_file($pdfPath) && is_file($autoload)) {
    require_once $autoload;
    try {
        $parser = new \Smalot\PdfParser\Parser();
        $pdf = $parser->parseFile($pdfPath);
        $raw = trim((string) $pdf->getText());
        if ($raw !== '') {
            $text = $raw;
            $source = 'docs/company-profile.pdf';
        }
    } catch (Throwable $e) {
        // Fall through to existing text extract.
    }
}

if ($text === '' && is_file($txtPath)) {
    $text = (string) file_get_contents($txtPath);
    $source = 'docs/company-profile.txt';
}

if ($text === '' && is_file($ocrRawPath)) {
    $text = (string) file_get_contents($ocrRawPath);
    $source = 'docs/company-profile-ocr-raw.txt';
}

// Normalize whitespace while keeping paragraph breaks.
$text = preg_replace("/\r\n?/", "\n", $text) ?? $text;
$text = preg_replace("/[ \t]+/", ' ', $text) ?? $text;
$text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;
$text = trim($text);

if ($text === '') {
    $msg = "No company profile text found.\n"
        . "Add docs/company-profile.pdf with extractable text, or docs/company-profile.txt,\n"
        . "or run tools/render_pdf_pages.ps1 then tools/ocr_pdf_pages.ps1 for image-only PDFs.\n";
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $msg);
        exit(1);
    }
    echo $msg;
    exit;
}

if ($source !== 'docs/company-profile.txt' || !is_file($txtPath)) {
    file_put_contents($txtPath, $text . "\n");
} elseif ($source === 'docs/company-profile.pdf') {
    file_put_contents($txtPath, $text . "\n");
}

$maxChunkChars = 1800;

function company_profile_first_line(string $text): string
{
    $lines = preg_split('/\n/', $text, 2);
    return trim((string) ($lines[0] ?? ''));
}

function company_profile_chunk_text(string $text, int $maxChunkChars): array
{
    $sections = preg_split('/\n\s*\n/', $text) ?: [];
    $units = [];
    foreach ($sections as $section) {
        $section = trim($section);
        if ($section === '') {
            continue;
        }
        if (mb_strlen($section) <= $maxChunkChars) {
            $units[] = $section;
            continue;
        }
        $lines = preg_split('/\n/', $section) ?: [];
        $buf = '';
        foreach ($lines as $line) {
            $candidate = $buf === '' ? $line : $buf . "\n" . $line;
            if ($buf !== '' && mb_strlen($candidate) > $maxChunkChars) {
                $units[] = $buf;
                $buf = $line;
            } else {
                $buf = $candidate;
            }
        }
        if (trim($buf) !== '') {
            $units[] = $buf;
        }
    }

    $chunks = [];
    $current = '';
    $currentSection = '';
    foreach ($units as $unit) {
        $unit = trim($unit);
        if ($unit === '') {
            continue;
        }
        $candidate = $current === '' ? $unit : $current . "\n\n" . $unit;
        if ($current !== '' && mb_strlen($candidate) > $maxChunkChars) {
            $chunks[] = [
                'id' => count($chunks),
                'section' => $currentSection,
                'text' => trim($current),
            ];
            $current = $unit;
            $currentSection = company_profile_first_line($unit);
        } else {
            if ($current === '') {
                $currentSection = company_profile_first_line($unit);
            }
            $current = $candidate;
        }
    }
    if (trim($current) !== '') {
        $chunks[] = [
            'id' => count($chunks),
            'section' => $currentSection,
            'text' => trim($current),
        ];
    }
    return $chunks;
}

$chunks = company_profile_chunk_text($text, $maxChunkChars);

file_put_contents(
    $chunksPath,
    json_encode(
        [
            'source' => $source !== '' ? $source : 'docs/company-profile.txt',
            'extracted_at' => date('c'),
            'chunk_count' => count($chunks),
            'chunks' => $chunks,
        ],
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    ) . "\n"
);

$summary = 'Using source: ' . ($source !== '' ? $source : 'text') . "\n"
    . 'Chunked ' . strlen($text) . ' bytes into ' . count($chunks) . " chunks.\n"
    . "Wrote docs/company-profile.txt\n"
    . "Wrote docs/company-profile-chunks.json\n";
echo $summary;
