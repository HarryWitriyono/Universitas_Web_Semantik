<?php

require_once __DIR__ . '/semantic_sync_helper.php';

$hasil = semantic_sync_after_commit();

echo "<h2>Pengujian Semantic Sync Helper</h2>";

echo "<pre>";
print_r($hasil);
echo "</pre>";

if ($hasil['success']) {

    echo "<h3 style='color:green'>
        SEMANTIC SYNC HELPER BERHASIL!
    </h3>";

} else {

    echo "<h3 style='color:red'>
        SEMANTIC SYNC HELPER GAGAL!
    </h3>";

}