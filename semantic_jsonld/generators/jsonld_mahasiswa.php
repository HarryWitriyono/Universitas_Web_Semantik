<?php
/**
 * JSON-LD GENERATOR - SIM MAHASISWA
 *
 * Menghasilkan node JSON-LD secara independen dari:
 * universitas, fakultas, program_studi, dan mahasiswa.
 *
 * Program studi/fakultas/universitas tetap dihasilkan
 * walaupun belum memiliki mahasiswa.
 */

declare(strict_types=1);

// 1. Konfigurasi JSON-LD
require_once __DIR__ . '/../config/jsonld_config.php';

// 2. Koneksi database utama
require_once dirname(__DIR__, 2) . '/koneksi.php';

/**
 * Menjalankan query dan menghentikan proses jika gagal.
 */
function jsonld_query(mysqli $koneksi, string $sql): mysqli_result
{
    $result = mysqli_query($koneksi, $sql);

    if (!$result) {
        throw new RuntimeException(
            'Query database gagal: ' . mysqli_error($koneksi)
        );
    }

    return $result;
}

/**
 * Membentuk URI JSON-LD berdasarkan jenis entitas dan ID.
 */
function jsonld_uri(string $jenis, $id): string
{
    return JSONLD_BASE_URI . $jenis . '/' .
        rawurlencode((string) $id);
}

try {
    // Menyimpan node dengan key @id agar tidak duplikat.
    $nodeMahasiswa = [];
    $nodeProdi = [];
    $nodeFakultas = [];
    $nodeUniversitas = [];

    /*
     * A. UNIVERSITAS
     * Query langsung dari tabel universitas.
     */
    $sql = "
        SELECT
            id_universitas,
            kode_universitas,
            nama_universitas
        FROM universitas
        ORDER BY id_universitas
    ";

    $result = jsonld_query($koneksi, $sql);

    while ($row = mysqli_fetch_assoc($result)) {
        $uri = jsonld_uri('universitas', $row['id_universitas']);

        $nodeUniversitas[$uri] = [
            '@id' => $uri,
            '@type' => 'sim:Universitas',
            'sim:kodeUniversitas' => $row['kode_universitas'],
            'sim:namaUniversitas' => $row['nama_universitas']
        ];
    }
    mysqli_free_result($result);

    /*
     * B. FAKULTAS
     * Query langsung dari tabel fakultas.
     */
    $sql = "
        SELECT
            id_fakultas,
            kode_fakultas,
            nama_fakultas,
            id_universitas
        FROM fakultas
        ORDER BY id_fakultas
    ";

    $result = jsonld_query($koneksi, $sql);

    while ($row = mysqli_fetch_assoc($result)) {
        $uri = jsonld_uri('fakultas', $row['id_fakultas']);
        $universitasUri = jsonld_uri(
            'universitas',
            $row['id_universitas']
        );

        $nodeFakultas[$uri] = [
            '@id' => $uri,
            '@type' => 'sim:Fakultas',
            'sim:kodeFakultas' => $row['kode_fakultas'],
            'sim:namaFakultas' => $row['nama_fakultas'],
            'sim:bagianDari' => [
                '@id' => $universitasUri
            ]
        ];
    }
    mysqli_free_result($result);

    /*
     * C. PROGRAM STUDI
     * Query langsung dari tabel program_studi.
     */
    $sql = "
        SELECT
            id_program_studi,
            kode_program_studi,
            nama_program_studi,
            jenjang,
            id_fakultas
        FROM program_studi
        ORDER BY id_program_studi
    ";

    $result = jsonld_query($koneksi, $sql);

    while ($row = mysqli_fetch_assoc($result)) {
        $uri = jsonld_uri(
            'program-studi',
            $row['id_program_studi']
        );

        $fakultasUri = jsonld_uri(
            'fakultas',
            $row['id_fakultas']
        );

        $nodeProdi[$uri] = [
            '@id' => $uri,
            '@type' => 'sim:ProgramStudi',
            'sim:kodeProgramStudi' => $row['kode_program_studi'],
            'sim:namaProgramStudi' => $row['nama_program_studi'],
            'sim:jenjang' => $row['jenjang'],
            'sim:bagianDari' => [
                '@id' => $fakultasUri
            ]
        ];
    }
    mysqli_free_result($result);

    /*
     * D. MAHASISWA
     * Query langsung dari tabel mahasiswa.
     * jenis_kelamin ikut dimasukkan ke JSON-LD.
     */
    $sql = "
        SELECT
            npm,
            nama_mahasiswa,
            status_mahasiswa,
            jenis_kelamin,
            id_program_studi
        FROM mahasiswa
        ORDER BY npm ASC
    ";

    $result = jsonld_query($koneksi, $sql);

    while ($row = mysqli_fetch_assoc($result)) {
        $uri = jsonld_uri('mahasiswa', $row['npm']);

        $prodiUri = jsonld_uri(
            'program-studi',
            $row['id_program_studi']
        );

        $node = [
            '@id' => $uri,
            '@type' => 'sim:Mahasiswa',
            'sim:npm' => $row['npm'],
            'sim:nama' => $row['nama_mahasiswa'],
            'sim:statusMahasiswa' => $row['status_mahasiswa'],
            'sim:terdaftarPada' => [
                '@id' => $prodiUri
            ]
        ];

        if ($row['jenis_kelamin'] !== null &&
            $row['jenis_kelamin'] !== '') {
            $node['sim:jenisKelamin'] = $row['jenis_kelamin'];
        }

        $nodeMahasiswa[$uri] = $node;
    }
    mysqli_free_result($result);

    /*
     * E. GABUNGKAN SELURUH NODE KE DALAM @graph.
     */
    $graph = array_merge(
        array_values($nodeUniversitas),
        array_values($nodeFakultas),
        array_values($nodeProdi),
        array_values($nodeMahasiswa)
    );

    $jsonld = [
        '@context' => [
            'sim' => JSONLD_NAMESPACE,
            'schema' => JSONLD_SCHEMA
        ],
        '@graph' => $graph
    ];

    /*
     * F. SIMPAN FILE JSON-LD.
     */
    if (!is_dir(JSONLD_EXPORT_DIR)) {
        if (!mkdir(JSONLD_EXPORT_DIR, 0755, true) &&
            !is_dir(JSONLD_EXPORT_DIR)) {
            throw new RuntimeException(
                'Gagal membuat folder export JSON-LD.'
            );
        }
    }

    $output = json_encode($jsonld, JSONLD_FORMAT);

    if ($output === false) {
        throw new RuntimeException(
            'Gagal membentuk JSON-LD: ' . json_last_error_msg()
        );
    }

    $berhasil = file_put_contents(JSONLD_EXPORT_FILE, $output);

    if ($berhasil === false) {
        throw new RuntimeException(
            'Gagal menyimpan file JSON-LD.'
        );
    }

} catch (Throwable $e) {
    http_response_code(500);
    echo '<h2>JSON-LD Generator gagal</h2>';
    echo '<pre>' . htmlspecialchars(
        $e->getMessage(),
        ENT_QUOTES,
        'UTF-8'
    ) . '</pre>';
    exit;
}

$jumlahUniversitas = count($nodeUniversitas);
$jumlahFakultas = count($nodeFakultas);
$jumlahProdi = count($nodeProdi);
$jumlahMahasiswa = count($nodeMahasiswa);
$jumlahNode = count($graph);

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
    <li>Universitas: <?= $jumlahUniversitas ?></li>
    <li>Fakultas: <?= $jumlahFakultas ?></li>
    <li>Program studi: <?= $jumlahProdi ?></li>
    <li>Mahasiswa: <?= $jumlahMahasiswa ?></li>
    <li>Total node JSON-LD: <?= $jumlahNode ?></li>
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
