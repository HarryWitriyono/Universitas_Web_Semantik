<?php
/**
 * ==========================================================
 * SEMANTIC CONFIGURATION
 * SIM MAHASISWA - WEB SEMANTIK
 * ==========================================================
 * Fungsi:
 * 1. Konfigurasi URI dan Namespace
 * 2. Registrasi RDF Namespace
 * 3. Konfigurasi direktori RDF
 * 4. Memuat library EasyRdf
 * ==========================================================
 */

declare(strict_types=1);

// ==========================================================
// 1. INFORMASI APLIKASI
// ==========================================================

define('SEMANTIC_APP_NAME', 'SIM Mahasiswa - Web Semantik');

define(
    'SEMANTIC_BASE_URI',
    'http://localhost/simmahasiswa'
);

// ==========================================================
// 2. KONFIGURASI NAMESPACE
// ==========================================================

// Namespace ontology
define(
    'SEMANTIC_ONTOLOGY_NS',
    SEMANTIC_BASE_URI . '/ontology#'
);

// Namespace RDF
define(
    'SEMANTIC_RDF_NS',
    'http://www.w3.org/1999/02/22-rdf-syntax-ns#'
);

// Namespace RDFS
define(
    'SEMANTIC_RDFS_NS',
    'http://www.w3.org/2000/01/rdf-schema#'
);

// Namespace OWL
define(
    'SEMANTIC_OWL_NS',
    'http://www.w3.org/2002/07/owl#'
);

// Namespace XSD
define(
    'SEMANTIC_XSD_NS',
    'http://www.w3.org/2001/XMLSchema#'
);

// ==========================================================
// 3. URI RESOURCE
// ==========================================================

define(
    'SEMANTIC_MAHASISWA_URI',
    SEMANTIC_BASE_URI . '/mahasiswa/'
);

define(
    'SEMANTIC_DOSEN_URI',
    SEMANTIC_BASE_URI . '/dosen/'
);

define(
    'SEMANTIC_PRODI_URI',
    SEMANTIC_BASE_URI . '/prodi/'
);

define(
    'SEMANTIC_FAKULTAS_URI',
    SEMANTIC_BASE_URI . '/fakultas/'
);

define(
    'SEMANTIC_UNIVERSITAS_URI',
    SEMANTIC_BASE_URI . '/universitas/'
);

// ==========================================================
// 4. DIREKTORI APLIKASI
// ==========================================================

define(
    'SEMANTIC_ROOT',
    dirname(__DIR__, 2)
);

define(
    'SEMANTIC_AUTOLOAD',
    SEMANTIC_ROOT . '/vendor/autoload.php'
);

define(
    'SEMANTIC_EXPORT_DIR',
    dirname(__DIR__) . '/exports'
);

// ==========================================================
// 5. FORMAT RDF
// ==========================================================

define('SEMANTIC_DEFAULT_FORMAT', 'turtle');

// ==========================================================
// 6. MEMUAT EASYRDF
// ==========================================================

if (!file_exists(SEMANTIC_AUTOLOAD)) {
    throw new RuntimeException(
        'Composer autoload tidak ditemukan. Periksa folder vendor.'
    );
}

require_once SEMANTIC_AUTOLOAD;

// ==========================================================
// 7. REGISTRASI NAMESPACE EASYRDF
// ==========================================================

\EasyRdf\RdfNamespace::set(
    'sim',
    SEMANTIC_ONTOLOGY_NS
);

// ==========================================================
// 8. MEMASTIKAN FOLDER EXPORT TERSEDIA
// ==========================================================

if (!is_dir(SEMANTIC_EXPORT_DIR)) {
    mkdir(SEMANTIC_EXPORT_DIR, 0755, true);
}
