
<?php
/**
 * JSON-LD Viewer SIM Mahasiswa
 * Membaca dan menampilkan data dari file JSON-LD.
 */

require_once __DIR__ . '/config/jsonld_config.php';

// 1. Membaca file JSON-LD
if (!file_exists(JSONLD_EXPORT_FILE)) {
    die("File JSON-LD belum tersedia. Jalankan generator terlebih dahulu.");
}

$content = file_get_contents(JSONLD_EXPORT_FILE);

if ($content === false) {
    die("Gagal membaca file JSON-LD.");
}

// 2. Decode JSON-LD
$data = json_decode($content, true);

if (!is_array($data) || !isset($data['@graph'])) {
    die("Struktur dokumen JSON-LD tidak valid.");
}

// 3. Membuat indeks entitas berdasarkan @id
$entitas = [];

foreach ($data['@graph'] as $node) {
    if (isset($node['@id'])) {
        $entitas[$node['@id']] = $node;
    }
}

// 4. Fungsi mengambil nilai properti
function nilai($node, $property)
{
    return $node[$property] ?? '-';
}

// 5. Mengambil seluruh mahasiswa
$mahasiswa = [];

foreach ($data['@graph'] as $node) {
    if (($node['@type'] ?? '') === 'sim:Mahasiswa') {
        $mahasiswa[] = $node;
    }
}

// 6. Fungsi keamanan output HTML
function e($value)
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>JSON-LD Viewer SIM Mahasiswa</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <style>
        body {
            background: #f4f6f9;
        }

        .header {
            background: #17365d;
            color: white;
            padding: 25px;
            border-radius: 10px;
        }

        .stat-card {
            border: none;
            border-radius: 10px;
        }

        .table th {
            background: #e9eef5;
            white-space: nowrap;
        }

        .uri {
            font-size: 11px;
            color: #6c757d;
            word-break: break-all;
        }
    </style>
</head>

<body>

<div class="container-fluid py-4">

    <!-- HEADER -->
    <div class="header mb-4">
        <h2>JSON-LD Viewer SIM Mahasiswa</h2>
        <p class="mb-0">
            Visualisasi data akademik berbasis Linked Data.
        </p>
    </div>

    <!-- STATISTIK -->
    <div class="row g-3 mb-4">

        <?php
        $jenis = [
            'sim:Mahasiswa' => 'Mahasiswa',
            'sim:ProgramStudi' => 'Program Studi',
            'sim:Fakultas' => 'Fakultas',
            'sim:Universitas' => 'Universitas'
        ];

        foreach ($jenis as $tipe => $label):

            $jumlah = 0;

            foreach ($data['@graph'] as $node) {
                if (($node['@type'] ?? '') === $tipe) {
                    $jumlah++;
                }
            }
        ?>

        <div class="col-md-3">
            <div class="card stat-card shadow-sm">
                <div class="card-body">
                    <div class="text-secondary">
                        <?= e($label) ?>
                    </div>
                    <h2 class="mb-0"><?= $jumlah ?></h2>
                </div>
            </div>
        </div>

        <?php endforeach; ?>

    </div>

    <!-- TABEL MAHASISWA -->
    <div class="card shadow-sm border-0">

        <div class="card-header bg-white py-3">
            <h5 class="mb-0">
                Data Mahasiswa dan Hubungan Semantik
            </h5>
        </div>

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered table-hover align-middle">

                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>NPM</th>
                            <th>Nama Mahasiswa</th>
                            <th>Status</th>
                            <th>Program Studi</th>
                            <th>Fakultas</th>
                            <th>Universitas</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (empty($mahasiswa)): ?>

                        <tr>
                            <td colspan="7" class="text-center">
                                Tidak ada data mahasiswa.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php $no = 1; ?>

                        <?php foreach ($mahasiswa as $mhs): ?>

                            <?php
                            // Mengikuti relasi mahasiswa -> prodi
                            $prodiUri =
                                $mhs['sim:terdaftarPada']['@id'] ?? '';

                            $prodi = $entitas[$prodiUri] ?? [];

                            // Mengikuti relasi prodi -> fakultas
                            $fakultasUri =
                                $prodi['sim:bagianDari']['@id'] ?? '';

                            $fakultas =
                                $entitas[$fakultasUri] ?? [];

                            // Mengikuti relasi fakultas -> universitas
                            $universitasUri =
                                $fakultas['sim:bagianDari']['@id'] ?? '';

                            $universitas =
                                $entitas[$universitasUri] ?? [];
                            ?>

                            <tr>
                                <td><?= $no++ ?></td>

                                <td>
                                    <?= e(nilai($mhs, 'sim:npm')) ?>
                                </td>

                                <td>
                                    <?= e(nilai($mhs, 'sim:nama')) ?>
                                </td>

                                <td>
                                    <span class="badge bg-success">
                                        <?= e(nilai($mhs, 'sim:statusMahasiswa')) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= e(nilai($prodi, 'sim:namaProgramStudi')) ?>
                                    <div class="uri">
                                        <?= e($prodiUri) ?>
                                    </div>
                                </td>

                                <td>
                                    <?= e(nilai($fakultas, 'sim:namaFakultas')) ?>
                                </td>

                                <td>
                                    <?= e(nilai($universitas, 'sim:namaUniversitas')) ?>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>
    </div>

    <!-- INFORMASI -->
    <div class="alert alert-info mt-4">
        <strong>Sumber data:</strong>
        exports/mahasiswa.jsonld
        <br>
        <strong>Jumlah node graph:</strong>
        <?= count($data['@graph']) ?>
        <br>
        <strong>Namespace:</strong>
        <?= e(JSONLD_NAMESPACE) ?>
    </div>

</div>

</body>
</html>
