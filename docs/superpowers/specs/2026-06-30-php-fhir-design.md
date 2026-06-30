# romeldev/php-fhir — FHIR R4 Library Generator

## Goal

Generate a PHP 7.4-compatible FHIR R4 library with namespace `RomelDev\FHIR\R4`,
packaged as `romeldev/php-fhir` on Packagist, usable from Laravel 7 via Composer.
All build tooling runs inside Docker — no local PHP or Composer required.

## Architecture

### Repository Structure

```
romeldev/php-fhir/
├── .git/
├── generator/                     # dcarbone/php-fhir v2.x source (forked, dev only)
│   ├── bin/
│   ├── src/
│   ├── template/
│   └── composer.json
├── input/                         # FHIR XSD schemas (gitignored)
│   └── R4/
├── src/                           # GENERATED LIBRARY (published to Packagist)
│   └── RomelDev/
│       └── FHIR/
│           └── R4/
│               ├── FHIR.php                  # Version entry point
│               ├── FHIRClient.php            # REST client
│               ├── Types/
│               │   ├── FHIRElement/          # Primitive + complex elements
│               │   │   ├── FHIRString.php
│               │   │   ├── FHIRPatient.php
│               │   │   └── ...
│               │   └── FHIRResource/         # Domain resources
│               └── ...
├── build/
│   └── config.php                 # Generator configuration
├── Dockerfile                     # php:7.4-cli + composer
├── docker-compose.yml
├── build.php                      # Orchestration script
├── download-schemas.php           # Downloads FHIR XSD
├── composer.json                  # PACKAGE DEFINITION: romeldev/php-fhir
├── .gitignore
└── README.md
```

### Docker Stack

Single service `builder` based on `php:7.4-cli` with required PHP extensions
(ctype, dom, json, libxml, simplexml, xml, xmlreader, xmlwriter, zip).

### Generator Configuration

The `build/config.php` file configures the v2.x generator:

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

### Package Definition (`composer.json`)

- **name**: `romeldev/php-fhir`
- **require**: `php: >=7.4`
- **autoload**: `psr-4` mapping `RomelDev\\FHIR\\` → `src/`

The generated code in `src/` is committed to git and published.
The user of the package does NOT run the generator.

## Components

### 1. Generator (`generator/`)
Forked from `dcarbone/php-fhir` tag `v2.0.10` on `v2.x` branch.
Source code, templates, CLI entrypoint. Runs inside Docker container.
Not loaded by the published package — development tool only.

### 2. Build Infrastructure
- **`Dockerfile`**: php:7.4-cli with extensions + composer
- **`docker-compose.yml`**: single service mapping entire repo as volume
- **`download-schemas.php`**: downloads FHIR XSD zip from HL7 into `input/<version>/`
- **`build.php`**: runs `generator/bin/generate.php` with `build/config.php`
- **`build/config.php`**: version settings, output paths, namespace prefix

### 3. Generated Library (`src/`)
Autoloadable PHP classes representing all FHIR R4 types:
- Primitives: `FHIRString`, `FHIRInteger`, `FHIRBoolean`, etc.
- Complex elements: `FHIRHumanName`, `FHIRCodeableConcept`, etc.
- Resources: `FHIRPatient`, `FHIRObservation`, `FHIRBundle`, etc.
- Infrastructure: `FHIR.php`, `FHIRClient.php`, serialization base classes

### 4. Package (`composer.json` root)
The root `composer.json` defines the Packagist package. It has zero runtime
dependencies beyond PHP 7.4. The generated library is self-contained.

## Data Flow

```
HL7 FHIR R4 XSD ZIP
  │
  ▼
download-schemas.php  ──→ input/R4/*.xsd
  │
  ▼
build.php ──→ generator/bin/generate.php ──→ src/RomelDev/FHIR/R4/*
  │
  ▼
composer.json autoload (psr-4) ←─ App\Laravel 7
```

## Key Decisions

| Decision | Choice | Rationale |
|----------|--------|-----------|
| Generator source | dcarbone/php-fhir v2.x | PHP 7.4 support, R4 support, existing community library |
| Generator location | `generator/` subdir | Single repo, no submodules, easy dev workflow |
| Output directory | `src/` | Standard PSR-4 target, committed to git |
| Docker base image | `php:7.4-cli` | Matches Laravel 7 PHP requirement |
| Build orchestration | Plain PHP scripts | Zero extra dependencies, transparent |
| Skip tests in generated code | `skipTests: true` | Reduce size, user can add own tests later |
| Generator .git | Remove from `generator/` | Prevent confusion with nested .git; flat repo history |

## Constraints

- PHP >= 7.4 only (no 8.x features in generated code)
- No local PHP/Composer required on host machine
- Generated code must pass `composer dump-autoload` without errors
- Future: adding R5 means only adding config entry + regenerating

## Success Criteria

1. `docker-compose run --rm builder php build.php` completes without errors
2. `src/RomelDev/FHIR/R4/` contains all R4 types
3. `composer dump-autoload` (inside container) succeeds
4. A test PHP script inside container can `require vendor/autoload.php` and instantiate a FHIR type
5. `git push` to `github.com:romeldev/php-fhir.git`
