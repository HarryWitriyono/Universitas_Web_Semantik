
<?php

require_once __DIR__ . '/config/semantic_config.php';

use EasyRdf\Graph;

echo "<h2>Pengujian Konfigurasi Web Semantik</h2>";

// Membuat graph RDF
$graph = new Graph();

// Membuat resource mahasiswa
$mahasiswa = SEMANTIC_MAHASISWA_URI . '2301001';

// Menambahkan triple
$graph->add(
    $mahasiswa,
    'rdf:type',
    'sim:Mahasiswa'
);

$graph->add(
    $mahasiswa,
    'sim:nama',
    'Budi Santoso'
);

$graph->add(
    $mahasiswa,
    'sim:npm',
    '2301001'
);

// Menampilkan konfigurasi
echo "<h3>Konfigurasi URI</h3>";

echo "Base URI: " . SEMANTIC_BASE_URI . "<br>";
echo "Ontology: " . SEMANTIC_ONTOLOGY_NS . "<br>";
echo "Mahasiswa URI: " . $mahasiswa . "<br>";

echo "<h3>Hasil RDF</h3>";

echo "<pre>";

echo htmlspecialchars(
    $graph->serialise('turtle')
);

echo "</pre>";

echo "<h3>Status</h3>";

echo "<p style='color:green'>
    Konfigurasi Web Semantik berhasil!
</p>";
