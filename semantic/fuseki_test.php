
<?php

/**
 * ==========================================================
 * FUSEKI CONNECTION TEST
 * SIM MAHASISWA - WEB SEMANTIK
 * ==========================================================
 */

require_once __DIR__ . '/config/fuseki_config.php';

echo "<h2>Pengujian Koneksi Apache Jena Fuseki</h2>";

// 1. Menampilkan konfigurasi
echo "<h3>Konfigurasi Server</h3>";

echo "Server URL: " . FUSEKI_SERVER_URL . "<br>";
echo "Dataset: " . FUSEKI_DATASET_NAME . "<br>";
echo "Query Endpoint: " . FUSEKI_QUERY_ENDPOINT . "<br>";

// 2. Menyiapkan query SPARQL sederhana
$query = 'ASK { }';

// Membentuk URL query
$url = FUSEKI_QUERY_ENDPOINT . '?' .
       http_build_query(['query' => $query]);

// 3. Menyiapkan HTTP Request
$options = [
    'http' => [
        'method' => 'GET',
        'header' =>
            "Accept: application/sparql-results+json\r\n",
        'timeout' => FUSEKI_TIMEOUT,
        'ignore_errors' => true
    ]
];

$context = stream_context_create($options);

// 4. Mengirim request ke Fuseki
$response = @file_get_contents(
    $url,
    false,
    $context
);

// 5. Memeriksa respons
if ($response === false) {

    echo "<h3 style='color:red'>Koneksi Gagal!</h3>";

    $error = error_get_last();

    echo "<pre>" .
        htmlspecialchars($error['message'] ?? 'Unknown error') .
        "</pre>";

    exit;
}

// 6. Memeriksa HTTP Status
$statusCode = 0;

if (isset($http_response_header)) {
    foreach ($http_response_header as $header) {
        if (preg_match('/^HTTP\/\S+\s+(\d+)/', $header, $match)) {
            $statusCode = (int) $match[1];
        }
    }
}

echo "<h3>Hasil Pengujian</h3>";

echo "HTTP Status: <strong>" .
    $statusCode . "</strong><br>";

if ($statusCode !== 200) {
    echo "<p style='color:red'>
        Fuseki merespons, tetapi query gagal.
    </p>";

    echo "<pre>" . htmlspecialchars($response) . "</pre>";
    exit;
}

// 7. Membaca hasil JSON
$data = json_decode($response, true);

if (!is_array($data) || !isset($data['boolean'])) {
    echo "<p style='color:red'>
        Respons Fuseki tidak sesuai format SPARQL JSON.
    </p>";

    echo "<pre>" . htmlspecialchars($response) . "</pre>";
    exit;
}

// 8. Menampilkan status
echo "<p style='color:green'>
    ✓ PHP berhasil terhubung dengan Fuseki
</p>";

echo "<p style='color:green'>
    ✓ Dataset simmahasiswa berhasil diakses
</p>";

echo "<p style='color:green'>
    ✓ SPARQL Query berhasil dijalankan
</p>";

echo "<p style='color:green'>
    ✓ Respons JSON berhasil diterima
</p>";

echo "<h3>Status Akhir</h3>";

echo "<h2 style='color:green'>
    FUSEKI CONNECTION SUCCESSFUL
</h2>";

echo "<p>Hasil ASK Query: " .
    ($data['boolean'] ? 'TRUE' : 'FALSE') .
    "</p>";

echo "<p><i>FALSE pada ASK tetap merupakan respons valid.
Query ini hanya menguji koneksi, bukan memeriksa isi dataset.</i></p>";

