<?php
header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");

$rootPath = dirname(dirname(__FILE__));
$dbLinkDir = $rootPath . '/download/dblink/';
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$baseUrl = $protocol . "://" . $_SERVER["SERVER_NAME"] . "/download/s/";

$shortLinks = [];

if (is_dir($dbLinkDir)) {
  $files = scandir($dbLinkDir);

  foreach ($files as $file) {
    if (pathinfo($file, PATHINFO_EXTENSION) === 'txt') {
      $shortCode = pathinfo($file, PATHINFO_FILENAME);
      $originalFileName = trim(file_get_contents($dbLinkDir . $file));

      $shortLinks[] = [
        'code' => $shortCode,
        'short_link' => $baseUrl . $shortCode,
        'original_file' => $originalFileName
      ];
    }
  }
}

echo json_encode($shortLinks);
