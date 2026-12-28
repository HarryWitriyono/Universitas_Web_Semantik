
<?php

/**
 * ==========================================================
 * JSON-LD CONFIGURATION
 * SIM MAHASISWA - WEB SEMANTIK
 * ==========================================================
 */

// Namespace utama
define(
    'JSONLD_NAMESPACE',
    'http://localhost/simmahasiswa/ontology#'
);

// Base URI untuk identitas resource
define(
    'JSONLD_BASE_URI',
    'http://localhost/simmahasiswa/'
);

// Vocabulary Schema.org
define(
    'JSONLD_SCHEMA',
    'https://schema.org/'
);

// Direktori JSON-LD
define(
    'JSONLD_EXPORT_DIR',
    dirname(__DIR__) . '/exports'
);

// Nama file JSON-LD
define(
    'JSONLD_EXPORT_FILE',
    JSONLD_EXPORT_DIR . '/mahasiswa.jsonld'
);

// Format JSON
define(
    'JSONLD_FORMAT',
    JSON_PRETTY_PRINT |
    JSON_UNESCAPED_SLASHES |
    JSON_UNESCAPED_UNICODE
);

// Zona waktu
date_default_timezone_set('Asia/Jakarta');

