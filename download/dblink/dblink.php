<?php

// dblink.php berada di [ROOT]/download/dblink/

// Direktori untuk file mapping TXT (yang ada di folder yang sama)
$dbLinkDir = dirname(__FILE__) . '/';
// Naik satu level ke [ROOT]/download/
$uploadsDir = dirname(dirname(__FILE__)) . '/';
// Ambil kode pendek dari parameter URL
$shortCode = isset($_GET['code']) ? $_GET['code'] : '';
// Periksa validitas kode
if (empty($shortCode) || !preg_match('/^[a-zA-Z0-9]+$/', $shortCode)) {
  header("HTTP/1.0 404 Not Found");
  echo "<h1>404 - Link Tidak Valid</h1>";
  exit;
}

// 1. Cek keberadaan file mapping (L7yR.txt)
$mappingFile = $dbLinkDir . $shortCode . '.txt';
if (!file_exists($mappingFile)) {
  header("HTTP/1.0 404 Not Found");
  echo "<h1>404 - Link Tidak Ditemukan</h1>";
  exit;
}

// 2. Baca isi file mapping (nama file asli)
$originalFileName = trim(file_get_contents($mappingFile));

// 3. Cek apakah file yang dituju benar-benar ada di folder 'download'
$finalFilePath = $uploadsDir . $originalFileName;
if (empty($originalFileName) || !file_exists($finalFilePath)) {
  header("HTTP/1.0 404 Not Found");
  echo "<h1>404 - File Asli Tidak Ditemukan</h1>";
  exit;
}

// Buat URL lengkap untuk redirect
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$fullDownloadUrl = $protocol . "://" . $_SERVER["SERVER_NAME"] . "/download/" . $originalFileName;

// 4. Lakukan Redirect
header("Location: " . $fullDownloadUrl, true, 302); // 302 Found (Temporary Redirect)
exit;
