
<?php

/**
 * ==========================================================
 * SPARQL CLIENT TEST
 * SIM MAHASISWA - WEB SEMANTIK
 * ==========================================================
 */

require_once __DIR__ . '/sparql_client.php';

echo "<h2>Pengujian SPARQL Client</h2>";

try {

    // 1. Query mengambil data mahasiswa
    $query = '
        PREFIX sim:
        <http://localhost/simmahasiswa/ontology#>

        SELECT ?npm ?nama
        WHERE {
            ?m a sim:Mahasiswa ;
               sim:npm ?npm ;
               sim:nama ?nama .
        }
        ORDER BY ?npm
    ';

    // 2. Memanggil fungsi SPARQL
    $hasil = sparql_select($query);

    // 3. Menampilkan hasil
    echo "<h3>Hasil Query SPARQL</h3>";

    echo "<table border='1' cellpadding='8'
          cellspacing='0'>";

    echo "<tr>";
    echo "<th>No</th>";
    echo "<th>NPM</th>";
    echo "<th>Nama Mahasiswa</th>";
    echo "</tr>";

    $no = 1;

    foreach ($hasil as $row) {

        echo "<tr>";

        echo "<td>" . $no++ . "</td>";

        echo "<td>" .
            htmlspecialchars($row['npm']['value']) .
            "</td>";

        echo "<td>" .
            htmlspecialchars($row['nama']['value']) .
            "</td>";

        echo "</tr>";
    }

    echo "</table>";

    // 4. Menampilkan jumlah mahasiswa
    echo "<h3>Statistik</h3>";

    echo "Jumlah mahasiswa ditemukan: <strong>" .
        count($hasil) .
        "</strong>";

    echo "<h3 style='color:green'>
        SPARQL CLIENT BERHASIL!
    </h3>";

} catch (Throwable $e) {

    echo "<h3 style='color:red'>
        SPARQL CLIENT GAGAL!
    </h3>";

    echo "<pre>" .
        htmlspecialchars($e->getMessage()) .
        "</pre>";
}

