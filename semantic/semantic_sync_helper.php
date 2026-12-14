
<?php

/**
 * ==========================================================
 * SEMANTIC SYNC HELPER
 * SIM MAHASISWA - WEB SEMANTIK
 * ==========================================================
 *
 * Fungsi:
 * 1. Generate RDF dari MySQL
 * 2. Membaca file RDF Turtle
 * 3. Upload RDF ke Apache Jena Fuseki
 * 4. Memverifikasi jumlah triple
 * 5. Mengembalikan status sinkronisasi
 *
 * Pemanggilan dilakukan setelah transaksi MySQL COMMIT.
 *
 * ==========================================================
 */

require_once __DIR__ . '/config/fuseki_config.php';


/**
 * ==========================================================
 * FUNGSI SINKRONISASI RDF
 * ==========================================================
 */

function semantic_sync_after_commit(): array
{
    $result = [
        'success'      => false,
        'message'      => '',
        'triple_count' => 0,
        'file_size'    => 0,
        'timestamp'    => date('Y-m-d H:i:s')
    ];

    try {

        // ==================================================
        // 1. PEMERIKSAAN KONFIGURASI
        // ==================================================

        if (!extension_loaded('curl')) {
            throw new RuntimeException(
                'Ekstensi PHP cURL belum aktif.'
            );
        }

        // URL RDF Generator
        $generatorURL =
            SEMANTIC_BASE_URI .
            '/semantic/generators/rdf_mahasiswa.php';

        // Lokasi RDF Turtle
        $fileRDF =
            SEMANTIC_EXPORT_DIR .
            '/rdf_mahasiswa.ttl';

        // ==================================================
        // 2. MENJALANKAN RDF GENERATOR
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
                'RDF Generator gagal dijalankan: ' .
                $generatorError
            );

        }

        if ($generatorStatus !== 200) {

            throw new RuntimeException(
                'RDF Generator menghasilkan HTTP Status: ' .
                $generatorStatus
            );

        }

        // Memastikan generator memberikan status berhasil
        if (
            stripos(
                $generatorResponse,
                'RDF berhasil dihasilkan'
            ) === false
        ) {

            throw new RuntimeException(
                'RDF Generator belum berhasil. ' .
                'Periksa rdf_mahasiswa.php.'
            );

        }

        // ==================================================
        // 3. MEMBACA FILE RDF
        // ==================================================

        if (!file_exists($fileRDF)) {

            throw new RuntimeException(
                'File RDF Turtle tidak ditemukan.'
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

        $result['file_size'] = strlen($rdfContent);

        // ==================================================
        // 4. UPLOAD RDF KE FUSEKI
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
                'Upload RDF ke Fuseki gagal: ' .
                $uploadError
            );

        }

        if (!in_array(
            $uploadStatus,
            [200, 201, 204],
            true
        )) {

            throw new RuntimeException(
                'Fuseki menolak upload. HTTP Status: ' .
                $uploadStatus .
                '. Respons: ' .
                substr($uploadResponse, 0, 1000)
            );

        }

        // ==================================================
        // 5. VERIFIKASI HASIL UPLOAD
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
                'Upload diterima tetapi jumlah triple ' .
                'belum dapat diverifikasi.'
            );

        }

        $result['triple_count'] =
            (int) $uploadData['tripleCount'];

        // ==================================================
        // 6. STATUS BERHASIL
        // ==================================================

        $result['success'] = true;

        $result['message'] =
            'Sinkronisasi RDF berhasil.';

        $result['timestamp'] = date('Y-m-d H:i:s');

    } catch (Throwable $e) {

        $result['success'] = false;

        $result['message'] = $e->getMessage();

        $result['timestamp'] = date('Y-m-d H:i:s');

    }

    return $result;
}
