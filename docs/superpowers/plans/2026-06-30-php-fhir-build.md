# romeldev/php-fhir Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Build a PHP 7.4-compatible FHIR R4 library with namespace `RomelDev\FHIR\R4`, published as `romeldev/php-fhir` on Packagist.

**Architecture:** Fork `dcarbone/php-fhir` v2.x generator inside `generator/` subdirectory. All tooling runs inside Docker (php:7.4-cli). The generated code in `src/` is committed to git and is the actual package. The generator is only for development.

**Tech Stack:** PHP 7.4, Docker, Composer, dcarbone/php-fhir v2.x, FHIR R4 XSD schemas

---

### Task 1: Clean slate — reset repo for romeldev/php-fhir

**Files:**
- Delete: `.github/`, `bin/`, `composer.lock`, `composer.json`, `files/`, `input/`, `LICENSE`, `output/`, `phpunit/`, `README.md`, `src/`, `template/`, `tests/`, `docs/`, `.gitattributes`
- Create: `docs/superpowers/specs/2026-06-30-php-fhir-design.md` (already done)
- Modify: `.gitignore`

- [ ] **Step 1: Remove all dcarbone/php-fhir files except .git**

```bash
cd /media/Data/projects/laravel/php-fhir
rm -rf .github bin composer.lock composer.json files input LICENSE output phpunit README.md src template tests .gitattributes
```

- [ ] **Step 2: Remove old git history and init fresh**

```bash
rm -rf .git
git init
git remote add origin git@github.com:romeldev/php-fhir.git
```

- [ ] **Step 3: Write fresh .gitignore**

```gitignore
# Generator source (dev only, not part of package)
generator/vendor/
generator/composer.lock

# FHIR XSD schemas (downloaded)
input/

# OS files
.DS_Store
Thumbs.db
```

Write to `/media/Data/projects/laravel/php-fhir/.gitignore`.

- [ ] **Step 4: Initial commit**

```bash
git add .gitignore
git commit -m "chore: init romeldev/php-fhir"
```

---

### Task 2: Add generator (dcarbone/php-fhir v2.x)

**Files:**
- Create: `generator/` directory with v2.x source

- [ ] **Step 1: Clone v2.x into generator/**

```bash
cd /media/Data/projects/laravel/php-fhir
git clone --branch v2.x https://github.com/dcarbone/php-fhir.git generator_temp
cd generator_temp
git checkout tags/v2.0.10
cd ..
rm -rf generator_temp/.git
mkdir -p generator
shopt -s dotglob
mv generator_temp/* generator/
rm -rf generator_temp
```

- [ ] **Step 2: Remove nested .git to flatten history**

Already done in step 1 (`rm -rf generator_temp/.git`).

---

### Task 3: Create Docker infrastructure

**Files:**
- Create: `Dockerfile`
- Create: `docker-compose.yml`

- [ ] **Step 1: Write Dockerfile**

```dockerfile
FROM php:7.4-cli

RUN apt-get update && apt-get install -y --no-install-recommends \
        unzip \
        curl \
        libzip-dev \
        libxml2-dev \
    && docker-php-ext-install \
        ctype \
        dom \
        json \
        libxml \
        simplexml \
        xml \
        xmlreader \
        xmlwriter \
        zip \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

RUN curl -sS https://getcomposer.org/installer | php -- \
        --install-dir=/usr/local/bin \
        --filename=composer

WORKDIR /workspace
```

Write to `/media/Data/projects/laravel/php-fhir/Dockerfile`.

- [ ] **Step 2: Write docker-compose.yml**

```yaml
services:
  builder:
    build: .
    volumes:
      - .:/workspace
    user: "${UID:-1000}:${GID:-1000}"
```

Write to `/media/Data/projects/laravel/php-fhir/docker-compose.yml`.

---

### Task 4: Create build configuration

**Files:**
- Create: `build/config.php`

- [ ] **Step 1: Write build/config.php**

```php
<?php
return [
    'schemaPath'  => __DIR__ . '/../input',
    'classesPath' => __DIR__ . '/../src',
    'versions'    => [
        'R4' => [
            'url'       => 'http://hl7.org/fhir/R4/fhir-all-xsd.zip',
            'namespace' => '\\RomelDev\\FHIR\\R4',
        ],
    ],
    'skipTests'   => true,
];
```

Create `build/` directory and write this file.

---

### Task 5: Create build orchestration scripts

**Files:**
- Create: `build.php`
- Create: `download-schemas.php`

- [ ] **Step 1: Write build.php**

```php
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

$cmd = sprintf(
    'php %s --config %s --versions %s --logLevel info --useExisting',
    escapeshellarg($generatorBin),
    escapeshellarg($configFile),
    escapeshellarg($versions)
);

echo "Running: $cmd\n";
passthru($cmd, $exitCode);
exit($exitCode);
```

- [ ] **Step 2: Write download-schemas.php**

```php
<?php
declare(strict_types=1);

$version = $argv[1] ?? 'R4';
$url     = match ($version) {
    'R4'  => 'http://hl7.org/fhir/R4/fhir-all-xsd.zip',
    'R4B' => 'http://hl7.org/fhir/R4B/fhir-all-xsd.zip',
    'R5'  => 'http://hl7.org/fhir/R5/fhir-all-xsd.zip',
    default => throw new \InvalidArgumentException("Unknown FHIR version: $version"),
};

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
    unlink($zipFile);
    exit(1);
}

if ($code !== 200) {
    fwrite(STDERR, "HTTP $code downloading $version\n");
    unlink($zipFile);
    exit(1);
}

echo "Extracting to $extractDir...\n";
$zip = new \ZipArchive();
if ($zip->open($zipFile) !== true) {
    fwrite(STDERR, "Failed to open ZIP file\n");
    unlink($zipFile);
    exit(1);
}
$zip->extractTo($extractDir);
$zip->close();

echo "Cleaning up ZIP...\n";
unlink($zipFile);

echo "Done. Schemas extracted to $extractDir\n";
```

---

### Task 6: Create package definition

**Files:**
- Create: `composer.json`

- [ ] **Step 1: Write composer.json**

```json
{
    "name": "romeldev/php-fhir",
    "type": "library",
    "description": "PHP 7.4-compatible FHIR R4 classes generated from official HL7 XSD schemas",
    "license": "Apache-2.0",
    "homepage": "https://github.com/romeldev/php-fhir",
    "authors": [
        {
            "name": "RomelDev",
            "homepage": "https://github.com/romeldev"
        }
    ],
    "require": {
        "php": ">=7.4",
        "ext-json": "*",
        "ext-libxml": "*",
        "ext-simplexml": "*",
        "ext-dom": "*",
        "ext-xmlreader": "*",
        "ext-xmlwriter": "*"
    },
    "autoload": {
        "psr-4": {
            "RomelDev\\FHIR\\": "src/"
        }
    }
}
```

---

### Task 7: Create README

**Files:**
- Create: `README.md`

- [ ] **Step 1: Write README.md**

```markdown
# romeldev/php-fhir

PHP 7.4-compatible FHIR R4 classes generated from official HL7 XSD schemas.

## Installation

```bash
composer require romeldev/php-fhir
```

## Usage

```php
<?php
require 'vendor/autoload.php';

use RomelDev\FHIR\R4\FHIRResource\FHIRPatient;
use RomelDev\FHIR\R4\FHIRElement\FHIRHumanName;
use RomelDev\FHIR\R4\FHIRElement\FHIRString;
use RomelDev\FHIR\R4\FHIRElement\FHIRDate;

$patient = new FHIRPatient();
$patient->setActive(true);
$patient->setBirthDate(new FHIRDate('1990-01-15'));

$name = new FHIRHumanName();
$name->setFamily(new FHIRString('Doe'));
$name->addGiven(new FHIRString('John'));
$patient->addName($name);

echo json_encode($patient, JSON_PRETTY_PRINT);
```

## Development

### Prerequisites

- Docker & Docker Compose

### Build the Docker image

```bash
docker compose build
```

### Install generator dependencies

```bash
docker compose run --rm builder composer install -d generator
```

### Download FHIR R4 schemas

```bash
docker compose run --rm builder php download-schemas.php
```

### Generate library classes

```bash
docker compose run --rm builder php build.php
```

### Add another FHIR version (e.g., R5)

1. Add entry in `build/config.php`
2. `docker compose run --rm builder php download-schemas.php R5`
3. `docker compose run --rm builder php build.php R5`
4. Commit

## License

Apache License 2.0
```

---

### Task 8: Install generator dependencies

- [ ] **Step 1: Build Docker image**

```bash
cd /media/Data/projects/laravel/php-fhir
docker compose build
```

- [ ] **Step 2: Install Composer dependencies for generator**

```bash
docker compose run --rm builder composer install -d generator --no-interaction
```

Verify output shows no errors and `generator/vendor/` is created.

---

### Task 9: Download FHIR R4 schemas

- [ ] **Step 1: Download and extract FHIR R4 XSD**

```bash
docker compose run --rm builder php download-schemas.php
```

Verify: `ls -la input/R4/fhir-base.xsd` exists.

---

### Task 10: Generate the library

- [ ] **Step 1: Run code generation**

```bash
docker compose run --rm builder php build.php
```

Expected output: clean generation with no errors, ending with "Generation completed".

- [ ] **Step 2: Verify output structure**

```bash
ls src/RomelDev/FHIR/R4/
# Should see: FHIR.php, Constants.php, Types/, etc.
ls src/RomelDev/FHIR/R4/Types/FHIRElement/ | head -10
# Should see FHIRString.php, FHIRInteger.php, etc.
```

---

### Task 11: Verify generated library

- [ ] **Step 1: Test PHP syntax and autoload**

```bash
docker compose run --rm builder bash -c "
    cd /workspace && \
    composer dump-autoload && \
    php -r '
        require \"vendor/autoload.php\";
        \$patient = new RomelDev\\FHIR\\R4\\FHIRResource\\FHIRPatient();
        echo get_class(\$patient) . PHP_EOL;
        echo \"OK: Library loads successfully\n\";
    '
"
```

Expected: prints class name + "OK: Library loads successfully".

- [ ] **Step 2: Test JSON serialization**

```bash
docker compose run --rm builder php -r '
    require "vendor/autoload.php";
    use RomelDev\FHIR\R4\FHIRResource\FHIRPatient;
    use RomelDev\FHIR\R4\FHIRElement\FHIRString;

    $p = new FHIRPatient();
    $p->setId(new FHIRString("test-123"));
    echo $p->__toString() . PHP_EOL;
    echo "OK: JSON serialization works\n";
'
```

---

### Task 12: Commit and push

- [ ] **Step 1: Stage all files**

```bash
cd /media/Data/projects/laravel/php-fhir
git add -A
git status
```

Verify: generator/vendor must NOT be staged. input/ must NOT be staged.

- [ ] **Step 2: Commit**

```bash
git commit -m "feat: initial FHIR R4 library generation

- dcarbone/php-fhir v2.0.10 generator forked into generator/
- Dockerfile: php:7.4-cli with extensions + composer
- docker-compose.yml: builder service
- build.php and download-schemas.php for build orchestration
- Generated R4 classes under src/RomelDev/FHIR/R4/
- Package: romeldev/php-fhir"

git remote -v  # verify origin
git push -u origin main
```

- [ ] **Step 3: Tag the release**

```bash
git tag v1.0.0
git push origin v1.0.0
```
