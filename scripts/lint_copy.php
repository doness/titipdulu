<?php

declare(strict_types=1);

/**
 * Linter copywriting Titip Dulu.
 * Gagal (exit code 1) jika ditemukan:
 * - Tanda pisah panjang (U+2014) atau tanda pisah sedang (U+2013)
 * - Tanda hubung dengan spasi (" - ") sebagai jeda pada teks copy
 * - Frasa terlarang / klise / klaim berlebihan
 * - Lebih dari 1 tanda seru dalam satu grup halaman copy
 *
 * Penggunaan: php scripts/lint_copy.php
 */

$basePath = dirname(__DIR__);
$scanDirs = [
    $basePath . '/resources/copy',
    $basePath . '/views',
];

$forbiddenPhrases = [
    'di era digital',
    'solusi terbaik',
    'terdepan',
    'revolusioner',
    'seamless',
    'mengoptimalkan',
    'memberdayakan',
    'tanpa ribet',
    '100% aman',
    'dijamin',
    'tidak hanya',
    'tetapi juga',
    'lorem ipsum',
];

$errors = [];

foreach ($scanDirs as $dir) {
    if (!is_dir($dir)) {
        continue;
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)
    );

    foreach ($iterator as $file) {
        if (!$file instanceof SplFileInfo || $file->getExtension() !== 'php') {
            continue;
        }

        $path = $file->getPathname();
        $relativePath = str_replace($basePath . DIRECTORY_SEPARATOR, '', $path);
        $content = file_get_contents($path);
        if ($content === false) {
            continue;
        }

        $lines = preg_split('/\R/', $content) ?: [];
        foreach ($lines as $idx => $line) {
            $lineNo = $idx + 1;

            if (str_contains($line, "\u{2014}")) {
                $errors[] = "{$relativePath}:{$lineNo} mengandung tanda pisah panjang (U+2014).";
            }
            if (str_contains($line, "\u{2013}")) {
                $errors[] = "{$relativePath}:{$lineNo} mengandung tanda pisah sedang (U+2013).";
            }

            // Larang penggunaan emoji (wajib pakai ikon SVG)
            if (preg_match('/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}]/u', $line) === 1) {
                $errors[] = "{$relativePath}:{$lineNo} mengandung karakter emoji (wajib gunakan ikon SVG).";
            }

            // Cek " - " pada file copy (hindari false positive pada ekspresi matematika PHP di views)
            if (str_contains($relativePath, 'resources' . DIRECTORY_SEPARATOR . 'copy') && str_contains($line, ' - ')) {
                $errors[] = "{$relativePath}:{$lineNo} mengandung tanda hubung dengan spasi (' - ').";
            }

            $lowerLine = mb_strtolower($line, 'UTF-8');
            foreach ($forbiddenPhrases as $phrase) {
                if (str_contains($lowerLine, $phrase)) {
                    $errors[] = "{$relativePath}:{$lineNo} mengandung frasa terlarang '{$phrase}'.";
                }
            }
        }
    }
}

// Cek batas maksimal 1 tanda seru per halaman di resources/copy/id.php
$copyFile = $basePath . '/resources/copy/id.php';
if (is_file($copyFile)) {
    $copyData = require $copyFile;
    if (is_array($copyData)) {
        foreach ($copyData as $section => $entries) {
            $exclamations = 0;
            $counter = static function (mixed $node) use (&$counter, &$exclamations): void {
                if (is_string($node)) {
                    $exclamations += substr_count($node, '!');
                } elseif (is_array($node)) {
                    foreach ($node as $child) {
                        $counter($child);
                    }
                }
            };
            $counter($entries);
            if ($exclamations > 1) {
                $errors[] = "resources/copy/id.php bagian '{$section}' memiliki {$exclamations} tanda seru (maksimal 1).";
            }
        }
    }
}

if ($errors !== []) {
    fwrite(STDERR, "LINT COPY GAGAL (" . count($errors) . " temuan):\n");
    foreach ($errors as $err) {
        fwrite(STDERR, "  - {$err}\n");
    }
    exit(1);
}

echo "LINT COPY LULUS: tidak ditemukan pelanggaran gaya copywriting.\n";
exit(0);
