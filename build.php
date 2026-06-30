<?php
declare(strict_types=1);

$generatorBin = __DIR__ . '/generator/bin/generate.php';
$configFile   = __DIR__ . '/build/config.php';
$versions     = $argv[1] ?? 'R4';

if (!file_exists($generatorBin)) {
    fwrite(STDERR, "Generator not found. Run: docker-compose run --rm builder composer install -d generator\n");
    exit(1);
}

if (!file_exists(__DIR__ . '/input/R4/fhir-base.xsd')) {
    fwrite(STDERR, "FHIR schemas not found. Run: docker-compose run --rm builder php download-schemas.php\n");
    exit(1);
}

// Ensure output directory exists (generator errors if missing)
if (!is_dir(__DIR__ . '/src')) {
    mkdir(__DIR__ . '/src', 0755, true);
}

// v2.x generator checks for zip presence; create stamp file so it skips download
$versionList = explode(',', $versions);
foreach ($versionList as $v) {
    $v = trim($v);
    $zipPath = __DIR__ . '/input/' . $v . '.zip';
    if (!file_exists($zipPath)) {
        touch($zipPath);
    }
}

$cmd = sprintf(
    'php %s --config %s --versions %s --logLevel info --useExisting',
    escapeshellarg($generatorBin),
    escapeshellarg($configFile),
    escapeshellarg($versions)
);

echo "Running: $cmd\n";
passthru($cmd, $exitCode);
exit($exitCode);
