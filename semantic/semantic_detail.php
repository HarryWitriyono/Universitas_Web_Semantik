
<?php

/**
 * ==========================================================
 * SEMANTIC DETAIL
 * SIM MAHASISWA - WEB SEMANTIK
 * ==========================================================
 */

require_once __DIR__ . '/sparql_client.php';

// Keamanan output HTML
function sd_e($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

// Mengambil NPM dari URL
$npm = trim($_GET['npm'] ?? '');

$mahasiswa = null;
$error = '';

if ($npm === '') {
    $error = 'NPM mahasiswa belum diberikan.';
} else {

    try {

        // Membentuk literal SPARQL dengan aman
        $literal = json_encode(
            $npm,
            JSON_UNESCAPED_UNICODE |
            JSON_UNESCAPED_SLASHES
        );

        if ($literal === false) {
            throw new RuntimeException(
                'NPM tidak dapat diproses.'
            );
        }

        // Query detail mahasiswa dan relasinya
        $query = '
            PREFIX sim:
            <http://localhost/simmahasiswa/ontology#>

            SELECT
                ?uri
                ?npm
                ?nama
                ?status
                ?kodeProdi
                ?prodi
                ?jenjang
                ?kodeFakultas
                ?fakultas
                ?kodeUniversitas
                ?universitas

            WHERE {

                ?m a sim:Mahasiswa ;
                   sim:npm ?npm ;
                   sim:nama ?nama ;
                   sim:statusMahasiswa ?status ;
                   sim:terdaftarPada ?p .

                BIND(STR(?m) AS ?uri)

                ?p sim:kodeProgramStudi ?kodeProdi ;
                   sim:namaProgramStudi ?prodi ;
                   sim:jenjang ?jenjang ;
                   sim:bagianDari ?f .

                ?f sim:kodeFakultas ?kodeFakultas ;
                   sim:namaFakultas ?fakultas ;
                   sim:bagianDari ?u .

                ?u sim:kodeUniversitas ?kodeUniversitas ;
                   sim:namaUniversitas ?universitas .

                FILTER(STR(?npm) = ' . $literal . ')
            }

            LIMIT 1
        ';

        // Mengambil hasil dari Fuseki
        $hasil = sparql_select($query);

        if (count($hasil) > 0) {
            $mahasiswa = $hasil[0];
        } else {
            $error = 'Mahasiswa dengan NPM tersebut tidak ditemukan dalam RDF Store.';
        }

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

<title>Semantic Detail - SIM Mahasiswa</title>

<style>

* {
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f4f6f9;
    margin: 0;
    padding: 25px;
    color: #333;
}

.container {
    max-width: 1000px;
    margin: auto;
    background: white;
    padding: 25px;
    border-radius: 10px;
}

h2 {
    color: #174b7a;
}

h3 {
    color: #1769aa;
    margin-top: 25px;
}

.info {
    background: #e5f3ff;
    padding: 15px;
    border-radius: 6px;
    margin: 15px 0;
}

table {
    width: 100%;
    border-collapse: collapse;
}

td {
    border: 1px solid #ddd;
    padding: 12px;
}

td:first-child {
    width: 230px;
    font-weight: bold;
    background: #f2f6fa;
}

.uri {
    background: #f1f5f9;
    padding: 12px;
    overflow-wrap: anywhere;
    border-radius: 5px;
    font-size: 13px;
}

.relation {
    max-width: 650px;
    margin: 20px auto;
    text-align: center;
}

.node {
    padding: 16px;
    border-radius: 8px;
    margin: 5px 0;
    font-weight: bold;
}

.mahasiswa {
    background: #dceeff;
}

.prodi {
    background: #dff5e5;
}

.fakultas {
    background: #eee5ff;
}

.universitas {
    background: #fff0d9;
}

.arrow {
    color: #666;
    padding: 5px;
    font-size: 13px;
}

.btn {
    display: inline-block;
    background: #1769aa;
    color: white;
    text-decoration: none;
    padding: 11px 18px;
    border-radius: 5px;
    margin-top: 20px;
}

.error {
    background: #ffe5e5;
    color: #a00000;
    padding: 15px;
    border-radius: 6px;
}

@media(max-width: 600px) {
    body {
        padding: 10px;
    }

    .container {
        padding: 15px;
        overflow-x: auto;
    }

    table {
        min-width: 450px;
    }
}

</style>

</head>

<body>

<div class="container">

    <h2>Semantic Detail Mahasiswa</h2>

    <p>
        Informasi mahasiswa berdasarkan
        RDF Knowledge Graph dan SPARQL.
    </p>

    <?php if ($error !== ''): ?>

        <div class="error">
            <?= sd_e($error) ?>
        </div>

    <?php elseif ($mahasiswa !== null): ?>

        <div class="info">
            <strong>Data berhasil ditemukan dari RDF Store.</strong>
            <br>
            NPM: <?= sd_e($mahasiswa['npm']['value']) ?>
        </div>

        <h3>Identitas Mahasiswa</h3>

        <table>

            <tr>
                <td>NPM</td>
                <td>
                    <?= sd_e($mahasiswa['npm']['value']) ?>
                </td>
            </tr>

            <tr>
                <td>Nama Mahasiswa</td>
                <td>
                    <?= sd_e($mahasiswa['nama']['value']) ?>
                </td>
            </tr>

            <tr>
                <td>Status Mahasiswa</td>
                <td>
                    <?= sd_e($mahasiswa['status']['value']) ?>
                </td>
            </tr>

        </table>

        <h3>Informasi Akademik</h3>

        <table>

            <tr>
                <td>Kode Program Studi</td>
                <td>
                    <?= sd_e($mahasiswa['kodeProdi']['value']) ?>
                </td>
            </tr>

            <tr>
                <td>Program Studi</td>
                <td>
                    <?= sd_e($mahasiswa['prodi']['value']) ?>
                </td>
            </tr>

            <tr>
                <td>Jenjang</td>
                <td>
                    <?= sd_e($mahasiswa['jenjang']['value']) ?>
                </td>
            </tr>

            <tr>
                <td>Kode Fakultas</td>
                <td>
                    <?= sd_e($mahasiswa['kodeFakultas']['value']) ?>
                </td>
            </tr>

            <tr>
                <td>Fakultas</td>
                <td>
                    <?= sd_e($mahasiswa['fakultas']['value']) ?>
                </td>
            </tr>

            <tr>
                <td>Kode Universitas</td>
                <td>
                    <?= sd_e($mahasiswa['kodeUniversitas']['value']) ?>
                </td>
            </tr>

            <tr>
                <td>Universitas</td>
                <td>
                    <?= sd_e($mahasiswa['universitas']['value']) ?>
                </td>
            </tr>

        </table>

        <h3>URI Resource Mahasiswa</h3>

        <div class="uri">
            <?= sd_e($mahasiswa['uri']['value']) ?>
        </div>

        <h3>Visualisasi Relasi Semantik</h3>

        <div class="relation">

            <div class="node mahasiswa">
                MAHASISWA
                <br>
                <?= sd_e($mahasiswa['nama']['value']) ?>
            </div>

            <div class="arrow">
                ↓ terdaftarPada
            </div>

            <div class="node prodi">
                PROGRAM STUDI
                <br>
                <?= sd_e($mahasiswa['prodi']['value']) ?>
            </div>

            <div class="arrow">
                ↓ bagianDari
            </div>

            <div class="node fakultas">
                FAKULTAS
                <br>
                <?= sd_e($mahasiswa['fakultas']['value']) ?>
            </div>

            <div class="arrow">
                ↓ bagianDari
            </div>

            <div class="node universitas">
                UNIVERSITAS
                <br>
                <?= sd_e($mahasiswa['universitas']['value']) ?>
            </div>

        </div>

    <?php endif; ?>

    <a href="semantic_search.php" class="btn">
        Kembali ke Semantic Search
    </a>

</div>

</body>
</html>
