
<?php
/**
 * ==========================================================
 * FUSEKI CONFIGURATION
 * SIM MAHASISWA - WEB SEMANTIK
 * ==========================================================
 */

// Memuat konfigurasi utama semantik
require_once __DIR__ . '/semantic_config.php';

// ==========================================================
// 1. ALAMAT SERVER FUSEKI
// ==========================================================

define(
    'FUSEKI_SERVER_URL',
    'http://localhost:3030'
);

// ==========================================================
// 2. KONFIGURASI DATASET
// ==========================================================

define(
    'FUSEKI_DATASET_NAME',
    'simmahasiswa'
);

// Base URL dataset
define(
    'FUSEKI_DATASET_URL',
    FUSEKI_SERVER_URL . '/' . FUSEKI_DATASET_NAME
);

// ==========================================================
// 3. ENDPOINT FUSEKI
// ==========================================================

// SPARQL Query
define(
    'FUSEKI_QUERY_ENDPOINT',
    FUSEKI_DATASET_URL . '/query'
);

// SPARQL Update
define(
    'FUSEKI_UPDATE_ENDPOINT',
    FUSEKI_DATASET_URL . '/update'
);

// RDF Data
define(
    'FUSEKI_DATA_ENDPOINT',
    FUSEKI_DATASET_URL . '/data'
);

// ==========================================================
// 4. PENGATURAN KONEKSI
// ==========================================================

define('FUSEKI_TIMEOUT', 15);

// Autentikasi belum digunakan pada server lokal
// Nantinya dapat ditambahkan jika keamanan Fuseki diaktifkan.
