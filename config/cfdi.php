<?php

declare(strict_types=1);

return [
    'disk' => env('CFDI_DISK', 'local'),
    'input' => env('CFDI_INPUT', 'cfdi/input.json'),
    'output' => env('CFDI_OUTPUT', 'cfdi/output/cfdi.xml'),
    'timezone' => env('CFDI_TIMEZONE', 'America/Monterrey'),

    'schemas' => [
        'official_directory' => 'cfdi/schemas/official',
        'cache_root' => 'cfdi/schemas/cache/cfdv40.xsd',
        'sources' => [
            'cfdv40.xsd' => 'https://www.sat.gob.mx/sitio_internet/cfd/4/cfdv40.xsd',
            'catCFDI.xsd' => 'https://www.sat.gob.mx/sitio_internet/cfd/catalogos/catCFDI.xsd',
            'tdCFDI.xsd' => 'https://www.sat.gob.mx/sitio_internet/cfd/tipoDatos/tdCFDI/tdCFDI.xsd',
        ],
    ],

    'test_certificate' => [
        'number' => '00000000000000000000',
        'seal_text' => 'CFDI DE PRUEBA - SIN SELLO DIGITAL REAL',
        'certificate_text' => 'CFDI DE PRUEBA - SIN CERTIFICADO REAL',
    ],
];
