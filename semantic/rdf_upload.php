
<?php

/**
 * ==========================================================
 * RDF UPLOAD TO APACHE JENA FUSEKI
 * SIM MAHASISWA - WEB SEMANTIK
 * ==========================================================
 */

require_once __DIR__ . '/config/fuseki_config.php';

// 1. Lokasi file RDF
$fileRDF = SEMANTIC_EXPORT_DIR . '/rdf_mahasiswa.ttl';

echo "<h2>RDF Upload SIM Mahasiswa</h2>";

// 2. Memeriksa file RDF
if (!file_exists($fileRDF)) {
    die("<p style='color:red'>File RDF tidak ditemukan!</p>");
}

$rdfContent = file_get_contents($fileRDF);

if ($rdfContent === false || trim($rdfContent) === '') {
    die("<p style='color:red'>File RDF kosong atau gagal dibaca!</p>");
}

// 3. Memeriksa ekstensi cURL
if (!extension_loaded('curl')) {
    die("<p style='color:red'>
        Ekstensi PHP cURL belum aktif.
    </p>");
}

// 4. Endpoint Graph Store Protocol
// PUT digunakan untuk mengganti isi default graph
// dengan RDF terbaru dari file.

$uploadEndpoint = FUSEKI_DATA_ENDPOINT . '?default';

// 5. Menampilkan informasi file
echo "<h3>Informasi RDF</h3>";

echo "File: rdf_mahasiswa.ttl<br>";
echo "Ukuran: " . number_format(strlen($rdfContent)) . " bytes<br>";

echo "<h3>Proses Upload</h3>";

// 6. Mengirim RDF ke Fuseki menggunakan cURL
$ch = curl_init($uploadEndpoint);

curl_setopt_array($ch, [
    CURLOPT_CUSTOMREQUEST  => 'PUT',
    CURLOPT_POSTFIELDS     => $rdfContent,
    CURLOPT_HTTPHEADER     => [
        'Content-Type: text/turtle',
        'Accept: */*'
    ],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_TIMEOUT        => 60
]);

$response = curl_exec($ch);

$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);

curl_close($ch);

// 7. Memeriksa hasil upload
echo "Endpoint: " .
    htmlspecialchars($uploadEndpoint) . "<br>";

echo "HTTP Status: <strong>" .
    $httpCode . "</strong><br>";

if ($response !== false) {
    echo "<p>Respons server:</p>";
    echo "<pre>" .
        htmlspecialchars($response) .
        "</pre>";
}

// 8. Status akhir
if ($response !== false &&
    in_array($httpCode, [200, 201, 204], true)) {

    echo "<h2 style='color:green'>
        RDF UPLOAD BERHASIL!
    </h2>";

    echo "<p>
        Data RDF telah dikirim ke dataset
        <strong>simmahasiswa</strong>.
    </p>";

    echo "<p>
        Metode: PUT (Replace Default Graph)
    </p>";

} else {

    echo "<h2 style='color:red'>
        RDF UPLOAD GAGAL!
    </h2>";

    if ($error !== '') {
        echo "<pre>" . htmlspecialchars($error) . "</pre>";
    }
}

?>
