
<?php
/**
 * JSON-LD Generator SIM Mahasiswa
 * Membaca data MySQL dan menghasilkan dokumen JSON-LD.
 */

// 1. Memuat konfigurasi JSON-LD
require_once __DIR__ . '/../config/jsonld_config.php';

// 2. Memuat koneksi database utama
require_once dirname(__DIR__, 2) . '/koneksi.php';

// 3. Query data mahasiswa beserta relasi akademiknya
$sql = "
    SELECT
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
        "Query database gagal: " .
        htmlspecialchars(mysqli_error($koneksi))
    );
}

// 4. Menyiapkan graph JSON-LD
$graph = [];

$jumlahMahasiswa = 0;
$jumlahProdi = [];
$jumlahFakultas = [];
$jumlahUniversitas = [];

// 5. Membentuk node JSON-LD
while ($row = mysqli_fetch_assoc($result)) {

    // Membuat URI unik setiap entitas
    $mahasiswaUri = JSONLD_BASE_URI .
        'mahasiswa/' . rawurlencode($row['npm']);

    $prodiUri = JSONLD_BASE_URI .
        'program-studi/' .
        rawurlencode((string) $row['id_program_studi']);

    $fakultasUri = JSONLD_BASE_URI .
        'fakultas/' .
        rawurlencode((string) $row['id_fakultas']);

    $universitasUri = JSONLD_BASE_URI .
        'universitas/' .
        rawurlencode((string) $row['id_universitas']);

    // --------------------------------------
    // A. NODE MAHASISWA
    // --------------------------------------

    $graph[$mahasiswaUri] = [
        '@id' => $mahasiswaUri,
        '@type' => 'sim:Mahasiswa',

        'sim:npm' => $row['npm'],
        'sim:nama' => $row['nama_mahasiswa'],
        'sim:statusMahasiswa' => $row['status_mahasiswa'],

        'sim:terdaftarPada' => [
            '@id' => $prodiUri
        ]
    ];

    // --------------------------------------
    // B. NODE PROGRAM STUDI
    // --------------------------------------

    $jumlahProdi[$prodiUri] = [
        '@id' => $prodiUri,
        '@type' => 'sim:ProgramStudi',

        'sim:kodeProgramStudi' =>
            $row['kode_program_studi'],

        'sim:namaProgramStudi' =>
            $row['nama_program_studi'],

        'sim:jenjang' =>
            $row['jenjang'],

        'sim:bagianDari' => [
            '@id' => $fakultasUri
        ]
    ];

    // --------------------------------------
    // C. NODE FAKULTAS
    // --------------------------------------

    $jumlahFakultas[$fakultasUri] = [
        '@id' => $fakultasUri,
        '@type' => 'sim:Fakultas',

        'sim:kodeFakultas' =>
            $row['kode_fakultas'],

        'sim:namaFakultas' =>
            $row['nama_fakultas'],

        'sim:bagianDari' => [
            '@id' => $universitasUri
        ]
    ];

    // --------------------------------------
    // D. NODE UNIVERSITAS
    // --------------------------------------

    $jumlahUniversitas[$universitasUri] = [
        '@id' => $universitasUri,
        '@type' => 'sim:Universitas',

        'sim:kodeUniversitas' =>
            $row['kode_universitas'],

        'sim:namaUniversitas' =>
            $row['nama_universitas']
    ];

    $jumlahMahasiswa++;
}

// 6. Menggabungkan seluruh node menjadi @graph
$graph = array_merge(
    array_values($graph),
    array_values($jumlahProdi),
    array_values($jumlahFakultas),
    array_values($jumlahUniversitas)
);

// 7. Membentuk dokumen JSON-LD
$jsonld = [
    '@context' => [
        'sim' => JSONLD_NAMESPACE,
        'schema' => JSONLD_SCHEMA
    ],
    '@graph' => $graph
];

// 8. Memastikan folder export tersedia
if (!is_dir(JSONLD_EXPORT_DIR)) {
    if (!mkdir(JSONLD_EXPORT_DIR, 0755, true)) {
        die("Gagal membuat folder exports.");
    }
}

// 9. Mengubah array menjadi JSON
$output = json_encode($jsonld, JSONLD_FORMAT);

if ($output === false) {
    die(
        "Gagal membentuk JSON-LD: " .
        htmlspecialchars(json_last_error_msg())
    );
}

// 10. Menyimpan file JSON-LD
$berhasil = file_put_contents(
    JSONLD_EXPORT_FILE,
    $output
);

if ($berhasil === false) {
    die("Gagal menyimpan file JSON-LD.");
}

mysqli_free_result($result);

// 11. Menampilkan informasi hasil
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>JSON-LD Generator SIM Mahasiswa</title>
</head>
<body>

<h2>JSON-LD Generator SIM Mahasiswa</h2>

<p><strong>Status:</strong> JSON-LD berhasil dihasilkan.</p>

<ul>
    <li>Jumlah mahasiswa: <?= $jumlahMahasiswa ?></li>
    <li>Jumlah program studi: <?= count($jumlahProdi) ?></li>
    <li>Jumlah fakultas: <?= count($jumlahFakultas) ?></li>
    <li>Jumlah universitas: <?= count($jumlahUniversitas) ?></li>
    <li>Ukuran file: <?= number_format($berhasil) ?> byte</li>
</ul>

<p>
    File tersimpan di:
    <code>exports/mahasiswa.jsonld</code>
</p>

<p>
    <a href="../exports/mahasiswa.jsonld" target="_blank">
        Lihat dokumen JSON-LD
    </a>
</p>

</body>
</html>
