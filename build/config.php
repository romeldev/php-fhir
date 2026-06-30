<?php

$baseDir = __DIR__ . '/..';

return [
    'schemaPath'  => $baseDir . '/input',
    'classesPath' => $baseDir . '/src',
    'versions'    => [
        'R4' => [
            'url'       => 'http://hl7.org/fhir/R4/fhir-all-xsd.zip',
            'namespace' => '\\RomelDev\\FHIR\\R4',
        ],
    ],
    'skipTests'   => true,
];
