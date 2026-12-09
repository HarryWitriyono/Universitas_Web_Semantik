<?php
/**
 * ==========================================================
 * RDF GENERATOR - MAHASISWA
 * SIM MAHASISWA WEB SEMANTIK
 * ==========================================================
 * Sumber data : MySQL sim_mahasiswa
 * Library     : EasyRdf
 * Output      : semantic/exports/rdf_mahasiswa.ttl
 * ==========================================================
 */

declare(strict_types=1);

// 1. Memuat konfigurasi semantik
require_once __DIR__ . '/../config/semantic_config.php';

// 2. Memuat koneksi database utama
require_once SEMANTIC_ROOT . '/koneksi.php';

use EasyRdf\Graph;
use EasyRdf\RdfNamespace;

// 3. Registrasi namespace
RdfNamespace::set('sim', SEMANTIC_ONTOLOGY_NS);
RdfNamespace::set(
    'rdf',
    'http://www.w3.org/1999/02/22-rdf-syntax-ns#'
);
RdfNamespace::set(
    'rdfs',
    'http://www.w3.org/2000/01/rdf-schema#'
);

// 4. Membuat RDF Graph
$graph = new Graph();

// 5. Query data mahasiswa beserta relasinya
$sql = "
    SELECT
        m.id_mahasiswa,
        m.npm,
        m.nama_mahasiswa,
        m.status_mahasiswa,

        ps.id_program_studi,
        ps.kode_program_studi,
        ps.nama_program_studi,
        ps.jenjang,

        f.id_fakultas,
        f.kode_fakultas,
        f.nama_fakultas,

        u.id_universitas,
        u.kode_universitas,
        u.nama_universitas

    FROM mahasiswa m

    INNER JOIN program_studi ps
        ON m.id_program_studi = ps.id_program_studi

    INNER JOIN fakultas f
        ON ps.id_fakultas = f.id_fakultas

    INNER JOIN universitas u
        ON f.id_universitas = u.id_universitas

    ORDER BY m.npm ASC
";

$result = mysqli_query($koneksi, $sql);

if (!$result) {
    die(
        "Query gagal: " . htmlspecialchars(mysqli_error($koneksi))
    );
}

// 6. Membentuk RDF Triple
$jumlahMahasiswa = 0;

while ($row = mysqli_fetch_assoc($result)) {

    // ------------------------------------------
    // URI masing-masing entitas
    // ------------------------------------------

    $mahasiswaUri = SEMANTIC_MAHASISWA_URI .
        rawurlencode($row['npm']);

    $prodiUri = SEMANTIC_PRODI_URI .
        rawurlencode((string) $row['id_program_studi']);

    $fakultasUri = SEMANTIC_FAKULTAS_URI .
        rawurlencode((string) $row['id_fakultas']);

    $universitasUri = SEMANTIC_UNIVERSITAS_URI .
        rawurlencode((string) $row['id_universitas']);

    // ------------------------------------------
    // A. RDF MAHASISWA
    // ------------------------------------------

    $graph->addType($mahasiswaUri, 'sim:Mahasiswa');

    $graph->addLiteral(
        $mahasiswaUri,
        'sim:npm',
        $row['npm']
    );

    $graph->addLiteral(
        $mahasiswaUri,
        'sim:nama',
        $row['nama_mahasiswa']
    );

    $graph->addLiteral(
        $mahasiswaUri,
        'sim:statusMahasiswa',
        $row['status_mahasiswa']
    );

    // Relasi mahasiswa -> program studi
    $graph->addResource(
        $mahasiswaUri,
        'sim:terdaftarPada',
        $prodiUri
    );

    // ------------------------------------------
    // B. RDF PROGRAM STUDI
    // ------------------------------------------

    $graph->addType($prodiUri, 'sim:ProgramStudi');

    $graph->addLiteral(
        $prodiUri,
        'sim:kodeProgramStudi',
        $row['kode_program_studi']
    );

    $graph->addLiteral(
        $prodiUri,
        'sim:namaProgramStudi',
        $row['nama_program_studi']
    );

    $graph->addLiteral(
        $prodiUri,
        'sim:jenjang',
        $row['jenjang']
    );

    // Relasi program studi -> fakultas
    $graph->addResource(
        $prodiUri,
        'sim:bagianDari',
        $fakultasUri
    );

    // ------------------------------------------
    // C. RDF FAKULTAS
    // ------------------------------------------

    $graph->addType($fakultasUri, 'sim:Fakultas');

    $graph->addLiteral(
        $fakultasUri,
        'sim:kodeFakultas',
        $row['kode_fakultas']
    );

    $graph->addLiteral(
        $fakultasUri,
        'sim:namaFakultas',
        $row['nama_fakultas']
    );

    // Relasi fakultas -> universitas
    $graph->addResource(
        $fakultasUri,
        'sim:bagianDari',
        $universitasUri
    );

    // ------------------------------------------
    // D. RDF UNIVERSITAS
    // ------------------------------------------

    $graph->addType($universitasUri, 'sim:Universitas');

    $graph->addLiteral(
        $universitasUri,
        'sim:kodeUniversitas',
        $row['kode_universitas']
    );

    $graph->addLiteral(
        $universitasUri,
        'sim:namaUniversitas',
        $row['nama_universitas']
    );

    $jumlahMahasiswa++;
}

// 7. Membuat folder export jika belum tersedia
if (!is_dir(SEMANTIC_EXPORT_DIR)) {
    mkdir(SEMANTIC_EXPORT_DIR, 0755, true);
}

// 8. Serialisasi RDF ke Turtle
$rdf = $graph->serialise('turtle');

if (!is_string($rdf)) {
    die("Gagal melakukan serialisasi RDF.");
}

// 9. Menyimpan file RDF
$fileOutput = SEMANTIC_EXPORT_DIR . '/rdf_mahasiswa.ttl';

$berhasil = file_put_contents($fileOutput, $rdf);

if ($berhasil === false) {
    die("Gagal menyimpan file RDF.");
}

// 10. Menampilkan hasil
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>RDF Generator Mahasiswa</title>
</head>
<body>

<h2>RDF Generator SIM Mahasiswa</h2>

<p>
    <strong>Status:</strong>
    RDF berhasil dihasilkan.
</p>

<p>
    Jumlah mahasiswa diproses:
    <strong><?= $jumlahMahasiswa ?></strong>
</p>

<p>
    Jumlah RDF Triple:
    <strong><?= $graph->countTriples() ?></strong>
</p>

<p>
    File output:
    <strong>semantic/exports/rdf_mahasiswa.ttl</strong>
</p>

<p>
    Ukuran file:
    <strong><?= number_format($berhasil) ?> bytes</strong>
</p>

<p>
    <a href="../exports/rdf_mahasiswa.ttl" target="_blank">
        Lihat RDF Turtle
    </a>
</p>

</body>
</html>
