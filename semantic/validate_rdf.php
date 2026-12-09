
<?php

/**
 * ==========================================================
 * VALIDASI RDF - SIM MAHASISWA
 * ==========================================================
 */

require_once __DIR__ . '/config/semantic_config.php';

use EasyRdf\Graph;

// Lokasi file RDF
$fileRDF = SEMANTIC_EXPORT_DIR . '/rdf_mahasiswa.ttl';

echo "<h2>Validasi RDF SIM Mahasiswa</h2>";

try {

    // 1. Memeriksa keberadaan file
    if (!file_exists($fileRDF)) {
        throw new RuntimeException("File RDF tidak ditemukan.");
    }

    // 2. Membaca isi file RDF
    $rdfContent = file_get_contents($fileRDF);

    if ($rdfContent === false || trim($rdfContent) === '') {
        throw new RuntimeException("File RDF kosong atau gagal dibaca.");
    }

    // 3. Membaca kembali RDF menggunakan EasyRdf
    $graph = new Graph();

    $graph->parse($rdfContent, 'turtle');

    // 4. Menghitung jumlah triple
    $jumlahTriple = $graph->countTriples();

    if ($jumlahTriple === 0) {
        throw new RuntimeException("RDF Graph tidak memiliki triple.");
    }

    // 5. Menampilkan hasil validasi
    echo "<p style='color:green'>
        ✓ File RDF ditemukan
    </p>";

    echo "<p style='color:green'>
        ✓ RDF Turtle berhasil dibaca
    </p>";

    echo "<p style='color:green'>
        ✓ RDF Graph berhasil dibentuk kembali
    </p>";

    echo "<hr>";

    echo "<h3>Hasil Validasi</h3>";

    echo "<p>Nama file: rdf_mahasiswa.ttl</p>";

    echo "<p>Ukuran file: " .
        number_format(filesize($fileRDF)) .
        " bytes</p>";

    echo "<p>Jumlah RDF Triple: <strong>" .
        $jumlahTriple .
        "</strong></p>";

    echo "<h3>Status Akhir</h3>";

    echo "<h2 style='color:green'>
        RDF VALID
    </h2>";

} catch (Throwable $e) {

    echo "<h3 style='color:red'>
        VALIDASI GAGAL
    </h3>";

    echo "<pre>" .
        htmlspecialchars($e->getMessage()) .
        "</pre>";
}
