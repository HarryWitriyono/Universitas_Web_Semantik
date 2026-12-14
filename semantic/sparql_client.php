
<?php

/**
 * ==========================================================
 * SPARQL CLIENT
 * SIM MAHASISWA - WEB SEMANTIK
 * ==========================================================
 * Fungsi:
 * 1. Menghubungkan PHP dengan Fuseki
 * 2. Mengirim SPARQL Query
 * 3. Menerima hasil JSON
 * 4. Mengolah hasil query menjadi array PHP
 * 5. Menangani error koneksi dan query
 * ==========================================================
 */

// Memuat konfigurasi Fuseki
require_once __DIR__ . '/config/fuseki_config.php';

/**
 * ==========================================================
 * FUNGSI UTAMA SPARQL QUERY
 * ==========================================================
 */

function sparql_query(string $query): array
{
    // 1. Memeriksa ekstensi cURL
    if (!extension_loaded('curl')) {
        throw new RuntimeException(
            'PHP cURL belum diaktifkan.'
        );
    }

    // 2. Memeriksa query kosong
    if (trim($query) === '') {
        throw new InvalidArgumentException(
            'SPARQL Query tidak boleh kosong.'
        );
    }

    // 3. Menyiapkan endpoint Fuseki
    $endpoint = FUSEKI_QUERY_ENDPOINT;

    // 4. Membentuk HTTP Request
    $ch = curl_init($endpoint);

    curl_setopt_array($ch, [
        CURLOPT_POST => true,

        CURLOPT_POSTFIELDS => http_build_query([
            'query' => $query
        ]),

        CURLOPT_HTTPHEADER => [
            'Content-Type: application/x-www-form-urlencoded',
            'Accept: application/sparql-results+json'
        ],

        CURLOPT_RETURNTRANSFER => true,

        CURLOPT_CONNECTTIMEOUT => 10,

        CURLOPT_TIMEOUT => FUSEKI_TIMEOUT
    ]);

    // 5. Mengirim request
    $response = curl_exec($ch);

    $httpCode = curl_getinfo(
        $ch,
        CURLINFO_HTTP_CODE
    );

    $curlError = curl_error($ch);

    curl_close($ch);

    // 6. Memeriksa error koneksi
    if ($response === false) {
        throw new RuntimeException(
            'Koneksi Fuseki gagal: ' . $curlError
        );
    }

    // 7. Memeriksa HTTP Status
    if ($httpCode < 200 || $httpCode >= 300) {
        throw new RuntimeException(
            'SPARQL Query gagal. HTTP Status: ' .
            $httpCode .
            '. Respons: ' .
            substr($response, 0, 1000)
        );
    }

    // 8. Mengubah JSON menjadi array PHP
    try {
        $data = json_decode(
            $response,
            true,
            512,
            JSON_THROW_ON_ERROR
        );

    } catch (JsonException $e) {

        throw new RuntimeException(
            'Respons Fuseki bukan JSON valid: ' .
            $e->getMessage()
        );
    }

    // 9. Mengembalikan hasil
    return $data;
}


/**
 * ==========================================================
 * FUNGSI MENGAMBIL BARIS HASIL SELECT
 * ==========================================================
 */

function sparql_select(string $query): array
{
    $data = sparql_query($query);

    if (!isset($data['results']['bindings'])) {
        throw new RuntimeException(
            'Hasil SPARQL tidak memiliki bindings SELECT.'
        );
    }

    return $data['results']['bindings'];
}


/**
 * ==========================================================
 * FUNGSI MENGHITUNG JUMLAH HASIL SELECT
 * ==========================================================
 */

function sparql_count(string $query): int
{
    $rows = sparql_select($query);

    return count($rows);
}

