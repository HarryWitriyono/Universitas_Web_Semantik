
<?php

/**
 * ==========================================================
 * SEMANTIC SYNCHRONIZATION
 * SIM MAHASISWA - WEB SEMANTIK
 * ==========================================================
 * 1. Generate RDF dari MySQL
 * 2. Membaca RDF Turtle
 * 3. Upload ke Apache Jena Fuseki
 * 4. Memeriksa jumlah Triple
 * ==========================================================
 */

require_once __DIR__ . '/config/fuseki_config.php';

// URL RDF Generator
$generatorURL =
    'http://localhost/simmahasiswa/semantic/generators/rdf_mahasiswa.php';

// Lokasi file RDF
$fileRDF = SEMANTIC_EXPORT_DIR . '/rdf_mahasiswa.ttl';

// Status proses
$berhasil = false;
$error = '';
$jumlahTriple = 0;
$ukuranFile = 0;
$waktu = null;

// Fungsi output HTML
function sync_e($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

// Proses hanya ketika tombol ditekan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {

        if (!extension_loaded('curl')) {
            throw new RuntimeException(
                'Ekstensi PHP cURL belum aktif.'
            );
        }

        // ==================================================
        // 1. GENERATE RDF
        // ==================================================

        $ch = curl_init($generatorURL);

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 60
        ]);

        $generatorResponse = curl_exec($ch);

        $generatorStatus = curl_getinfo(
            $ch,
            CURLINFO_HTTP_CODE
        );

        $generatorError = curl_error($ch);

        curl_close($ch);

        if ($generatorResponse === false) {
            throw new RuntimeException(
                'RDF Generator gagal dipanggil: ' .
                $generatorError
            );
        }

        if ($generatorStatus !== 200) {
            throw new RuntimeException(
                'RDF Generator memberikan HTTP Status ' .
                $generatorStatus
            );
        }

        // Memastikan generator benar-benar berhasil
        if (
            stripos(
                $generatorResponse,
                'RDF berhasil dihasilkan'
            ) === false
        ) {
            throw new RuntimeException(
                'Proses RDF Generator belum berhasil. ' .
                'Periksa halaman rdf_mahasiswa.php.'
            );
        }

        // ==================================================
        // 2. MEMBACA FILE RDF TERBARU
        // ==================================================

        if (!file_exists($fileRDF)) {
            throw new RuntimeException(
                'File rdf_mahasiswa.ttl tidak ditemukan.'
            );
        }

        $rdfContent = file_get_contents($fileRDF);

        if (
            $rdfContent === false ||
            trim($rdfContent) === ''
        ) {
            throw new RuntimeException(
                'File RDF kosong atau gagal dibaca.'
            );
        }

        $ukuranFile = strlen($rdfContent);

        // ==================================================
        // 3. UPLOAD RDF KE FUSEKI
        // ==================================================

        $uploadEndpoint =
            FUSEKI_DATA_ENDPOINT . '?default';

        $ch = curl_init($uploadEndpoint);

        curl_setopt_array($ch, [

            CURLOPT_CUSTOMREQUEST => 'PUT',

            CURLOPT_POSTFIELDS => $rdfContent,

            CURLOPT_HTTPHEADER => [
                'Content-Type: text/turtle',
                'Accept: application/json'
            ],

            CURLOPT_RETURNTRANSFER => true,

            CURLOPT_CONNECTTIMEOUT => 10,

            CURLOPT_TIMEOUT => 60

        ]);

        $uploadResponse = curl_exec($ch);

        $uploadStatus = curl_getinfo(
            $ch,
            CURLINFO_HTTP_CODE
        );

        $uploadError = curl_error($ch);

        curl_close($ch);

        if ($uploadResponse === false) {
            throw new RuntimeException(
                'Upload ke Fuseki gagal: ' .
                $uploadError
            );
        }

        if (!in_array(
            $uploadStatus,
            [200, 201, 204],
            true
        )) {
            throw new RuntimeException(
                'Upload Fuseki gagal. HTTP Status: ' .
                $uploadStatus .
                '. Respons: ' .
                $uploadResponse
            );
        }

        // ==================================================
        // 4. MEMERIKSA HASIL UPLOAD
        // ==================================================

        $uploadData = json_decode(
            $uploadResponse,
            true
        );

        if (
            !is_array($uploadData) ||
            !isset($uploadData['tripleCount'])
        ) {
            throw new RuntimeException(
                'Upload diterima, tetapi jumlah triple ' .
                'belum dapat diverifikasi dari respons Fuseki.'
            );
        }

        $jumlahTriple = (int) $uploadData['tripleCount'];

        // ==================================================
        // 5. STATUS AKHIR
        // ==================================================

        $berhasil = true;

        $waktu = date('d-m-Y H:i:s');

    } catch (Throwable $ex) {

        $error = $ex->getMessage();

    }
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Semantic Synchronization</title>

<style>

body {
    font-family: Arial, sans-serif;
    background: #f4f6f9;
    padding: 25px;
    color: #333;
}

.container {
    max-width: 800px;
    margin: auto;
    background: white;
    padding: 25px;
    border-radius: 10px;
}

h2 {
    color: #174b7a;
}

button {
    background: #1769aa;
    color: white;
    padding: 13px 22px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-size: 15px;
}

button:hover {
    background: #104d80;
}

.success {
    background: #e1f5e8;
    border: 1px solid #9bd5aa;
    padding: 15px;
    border-radius: 6px;
}

.error {
    background: #ffe5e5;
    color: #a00000;
    padding: 15px;
    border-radius: 6px;
}

.info {
    background: #e5f3ff;
    padding: 15px;
    border-radius: 6px;
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
}

td {
    border: 1px solid #ddd;
    padding: 11px;
}

td:first-child {
    font-weight: bold;
    background: #f2f6fa;
    width: 40%;
}

</style>

</head>

<body>

<div class="container">

    <h2>Semantic Synchronization</h2>

    <p>
        Sinkronisasi database MySQL SIM Mahasiswa
        dengan RDF Store Apache Jena Fuseki.
    </p>

    <div class="info">

        <strong>Proses sinkronisasi:</strong>

        <ol>
            <li>Generate RDF dari MySQL.</li>
            <li>Membaca file RDF Turtle.</li>
            <li>Upload RDF ke Fuseki.</li>
            <li>Verifikasi jumlah RDF Triple.</li>
        </ol>

    </div>

    <form method="POST">

        <button type="submit"
                onclick="return confirm(
                    'Jalankan sinkronisasi RDF sekarang?'
                )">

            Sinkronisasi RDF Sekarang

        </button>

    </form>

    <?php if ($berhasil): ?>

        <h3 style="color:green">
            SINKRONISASI BERHASIL!
        </h3>

        <div class="success">

            ✓ RDF Generator berhasil dijalankan.

            <br><br>

            ✓ File RDF berhasil dibaca.

            <br><br>

            ✓ RDF berhasil dikirim ke Fuseki.

            <br><br>

            ✓ Jumlah Triple berhasil diverifikasi.

        </div>

        <h3>Hasil Sinkronisasi</h3>

        <table>

            <tr>
                <td>Status</td>
                <td>BERHASIL</td>
            </tr>

            <tr>
                <td>Dataset</td>
                <td>simmahasiswa</td>
            </tr>

            <tr>
                <td>File RDF</td>
                <td>rdf_mahasiswa.ttl</td>
            </tr>

            <tr>
                <td>Ukuran File</td>
                <td>
                    <?= number_format($ukuranFile) ?>
                    bytes
                </td>
            </tr>

            <tr>
                <td>Jumlah RDF Triple</td>
                <td>
                    <strong>
                        <?= number_format($jumlahTriple) ?>
                    </strong>
                </td>
            </tr>

            <tr>
                <td>Waktu Sinkronisasi</td>
                <td><?= sync_e($waktu) ?></td>
            </tr>

        </table>

    <?php elseif ($error !== ''): ?>

        <h3 style="color:red">
            SINKRONISASI GAGAL!
        </h3>

        <div class="error">
            <?= sync_e($error) ?>
        </div>

    <?php endif; ?>

</div>

</body>
</html>
