<?php
declare(strict_types=1);

$version = $argv[1] ?? 'R4';

switch ($version) {
    case 'R4':
        $url = 'http://hl7.org/fhir/R4/fhir-all-xsd.zip';
        break;
    case 'R4B':
        $url = 'http://hl7.org/fhir/R4B/fhir-all-xsd.zip';
        break;
    case 'R5':
        $url = 'http://hl7.org/fhir/R5/fhir-all-xsd.zip';
        break;
    default:
        throw new \InvalidArgumentException("Unknown FHIR version: $version");
}

$inputDir = __DIR__ . '/input';
$zipFile  = "$inputDir/$version.zip";
$extractDir = "$inputDir/$version";

if (!is_dir($inputDir)) {
    mkdir($inputDir, 0755, true);
}

if (is_dir($extractDir)) {
    echo "Removing existing $extractDir...\n";
    shell_exec("rm -rf " . escapeshellarg($extractDir));
}

echo "Downloading $version from $url...\n";
$fh = fopen($zipFile, 'w');
$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_USERAGENT       => 'php-fhir-builder/1.0',
    CURLOPT_FOLLOWLOCATION  => true,
    CURLOPT_HEADER          => 0,
    CURLOPT_FILE            => $fh,
    CURLOPT_TIMEOUT         => 120,
]);
$resp = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$err  = curl_error($ch);
curl_close($ch);
fclose($fh);

if ($err !== '') {
    fwrite(STDERR, "Download error: $err\n");
    if (file_exists($zipFile)) { unlink($zipFile); }
    exit(1);
}

if ($code !== 200) {
    fwrite(STDERR, "HTTP $code downloading $version\n");
    if (file_exists($zipFile)) { unlink($zipFile); }
    exit(1);
}

echo "Extracting to $extractDir...\n";
$zip = new \ZipArchive();
if ($zip->open($zipFile) !== true) {
    fwrite(STDERR, "Failed to open ZIP file\n");
    if (file_exists($zipFile)) { unlink($zipFile); }
    exit(1);
}
$zip->extractTo($extractDir);
$zip->close();

echo "Cleaning up ZIP...\n";
unlink($zipFile);

echo "Done. Schemas extracted to $extractDir\n";
