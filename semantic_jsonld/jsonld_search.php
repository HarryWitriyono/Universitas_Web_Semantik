
<?php
/**
 * JSON-LD Semantic Search
 * Pencarian data berdasarkan entitas dan relasi JSON-LD.
 */

require_once __DIR__ . '/config/jsonld_config.php';

// 1. Membaca dokumen JSON-LD
if (!file_exists(JSONLD_EXPORT_FILE)) {
    die("File JSON-LD belum tersedia. Jalankan generator terlebih dahulu.");
}

$content = file_get_contents(JSONLD_EXPORT_FILE);
$data = json_decode($content, true);

if (!is_array($data) || !isset($data['@graph'])) {
    die("Dokumen JSON-LD tidak valid.");
}

// 2. Membuat indeks entitas berdasarkan URI
$entitas = [];

foreach ($data['@graph'] as $node) {
    if (isset($node['@id'])) {
        $entitas[$node['@id']] = $node;
    }
}

// 3. Mengambil kata kunci
$keyword = trim($_GET['q'] ?? '');

$hasil = [];

// 4. Fungsi normalisasi teks
function normalisasi($teks)
{
    return mb_strtolower(trim((string) $teks), 'UTF-8');
}

// 5. Proses pencarian
if ($keyword !== '') {

    $cari = normalisasi($keyword);

    foreach ($data['@graph'] as $mhs) {

        if (($mhs['@type'] ?? '') !== 'sim:Mahasiswa') {
            continue;
        }

        // Data mahasiswa
        $npm = $mhs['sim:npm'] ?? '';
        $nama = $mhs['sim:nama'] ?? '';
        $status = $mhs['sim:statusMahasiswa'] ?? '';

        // Mengikuti relasi mahasiswa -> prodi
        $prodiUri =
            $mhs['sim:terdaftarPada']['@id'] ?? '';

        $prodi = $entitas[$prodiUri] ?? [];

        // Mengikuti relasi prodi -> fakultas
        $fakultasUri =
            $prodi['sim:bagianDari']['@id'] ?? '';

        $fakultas = $entitas[$fakultasUri] ?? [];

        // Mengikuti relasi fakultas -> universitas
        $universitasUri =
            $fakultas['sim:bagianDari']['@id'] ?? '';

        $universitas = $entitas[$universitasUri] ?? [];

        // Data seluruh entitas yang akan dicari
        $fieldPencarian = [
            $npm,
            $nama,
            $status,
            $prodi['sim:kodeProgramStudi'] ?? '',
            $prodi['sim:namaProgramStudi'] ?? '',
            $prodi['sim:jenjang'] ?? '',
            $fakultas['sim:kodeFakultas'] ?? '',
            $fakultas['sim:namaFakultas'] ?? '',
            $universitas['sim:kodeUniversitas'] ?? '',
            $universitas['sim:namaUniversitas'] ?? ''
        ];

        // Memeriksa kecocokan kata kunci
        foreach ($fieldPencarian as $field) {

            if (
                $field !== '' &&
                mb_strpos(
                    normalisasi($field),
                    $cari
                ) !== false
            ) {
                $hasil[] = [
                    'npm' => $npm,
                    'nama' => $nama,
                    'status' => $status,
                    'prodi' => $prodi['sim:namaProgramStudi'] ?? '-',
                    'fakultas' => $fakultas['sim:namaFakultas'] ?? '-',
                    'universitas' => $universitas['sim:namaUniversitas'] ?? '-',
                    'uri' => $mhs['@id']
                ];

                // Satu mahasiswa cukup ditampilkan sekali
                break;
            }
        }
    }
}

// 6. Fungsi keamanan output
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

    <title>JSON-LD Semantic Search</title>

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

        .uri {
            font-size: 11px;
            color: #6c757d;
            word-break: break-all;
        }
    </style>
</head>

<body>

<div class="container-fluid py-4">

    <div class="header mb-4">
        <h2>JSON-LD Semantic Search</h2>
        <p class="mb-0">
            Pencarian mahasiswa berdasarkan entitas dan hubungan semantik.
        </p>
    </div>

    <!-- FORM PENCARIAN -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">

            <form method="GET">

                <label class="form-label fw-bold">
                    Masukkan kata kunci pencarian
                </label>

                <div class="input-group">
                    <input
                        type="text"
                        name="q"
                        class="form-control"
                        placeholder="Nama, NPM, Prodi, Fakultas, Universitas..."
                        value="<?= e($keyword) ?>"
                    >

                    <button class="btn btn-primary" type="submit">
                        Cari
                    </button>

                    <a
                        href="jsonld_search.php"
                        class="btn btn-secondary"
                    >
                        Reset
                    </a>
                </div>

            </form>

            <div class="form-text mt-2">
                Contoh: Andre Kurniawan, Teknik Informatika,
                Fakultas Teknik, atau Universitas Muhammadiyah Bengkulu.
            </div>

        </div>
    </div>

    <!-- HASIL PENCARIAN -->
    <?php if ($keyword !== ''): ?>

        <div class="card shadow-sm border-0">

            <div class="card-header bg-white py-3">
                <h5 class="mb-0">
                    Hasil Pencarian:
                    <?= e($keyword) ?>
                </h5>
            </div>

            <div class="card-body">

                <p>
                    Ditemukan
                    <strong><?= count($hasil) ?></strong>
                    mahasiswa yang cocok.
                </p>

                <?php if (empty($hasil)): ?>

                    <div class="alert alert-warning">
                        Data tidak ditemukan.
                    </div>

                <?php else: ?>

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

                            <?php foreach ($hasil as $i => $row): ?>

                                <tr>
                                    <td><?= $i + 1 ?></td>
                                    <td><?= e($row['npm']) ?></td>
                                    <td><?= e($row['nama']) ?></td>
                                    <td><?= e($row['status']) ?></td>
                                    <td><?= e($row['prodi']) ?></td>
                                    <td><?= e($row['fakultas']) ?></td>
                                    <td><?= e($row['universitas']) ?></td>
                                </tr>

                                <tr>
                                    <td colspan="7" class="bg-light">
                                        <div class="uri">
                                            URI Mahasiswa: <?= e($row['uri']) ?>
                                        </div>
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php endif; ?>

            </div>
        </div>

    <?php endif; ?>

    <div class="alert alert-info mt-4">
        <strong>Informasi:</strong>
        Pencarian dilakukan terhadap node Mahasiswa dan entitas
        yang terhubung melalui URI pada dokumen JSON-LD.
        Tidak ada query SQL atau koneksi Fuseki dalam proses pencarian ini.
    </div>

</div>

</body>
</html>
