<?php

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
  http_response_code(200);
  exit;
}

// Cek apakah metode yang digunakan adalah POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Pastikan file terupload
    if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['file'];

        // Validasi ukuran file (maksimum 500MB)
        $maxFileSize = 500 * 1024 * 1024;
        if ($file['size'] > $maxFileSize) {
            http_response_code(400);
            echo json_encode(['message' => 'Ukuran file melebihi batas maksimum 500MB.']);
            exit;
        }

        // Validasi jenis file (opsional)
        // $allowedTypes = ['image/jpeg', 'image/png', 'application/pdf'];
        // if (!in_array($file['type'], $allowedTypes)) {
        //     http_response_code(400);
        //     echo json_encode(['message' => 'Jenis file tidak valid. Jenis yang diizinkan: JPEG, PNG, PDF.']);
        //     exit;
        // }

        // Tentukan lokasi penyimpanan
        // $uploadsDir = __DIR__ . '/download/';
        $uploadsDir = '../download/';
        if (!is_dir($uploadsDir)) {
            mkdir($uploadsDir, 0777, true);
        }

        // Buat nama file unik
        $replaceName = str_replace(' ', '_', $file['name']); // Mengganti spasi dengan underscore
        $fileName = time() . '_' . basename($replaceName);
        $filePath = $uploadsDir . $fileName;

        // Pindahkan file ke folder uploads
        if (move_uploaded_file($file['tmp_name'], $filePath)) {
            $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
            $link = $protocol . "://" . $_SERVER["SERVER_NAME"] . "/download/" . $fileName;
            echo json_encode([
                'message' => $file['name'].' berhasil diunggah.',
                'file_name' => $fileName,
                'file_size' => formatFileSize($file['size']),
                'path' => $link,
            ]);
        } else {
            http_response_code(500);
            echo json_encode(['message' => 'Gagal menyimpan file yang diunggah.']);
        }
    } else {
        http_response_code(400);
        echo json_encode(['message' => 'Tidak ada file yang diunggah atau terjadi kesalahan saat mengunggah.']);
    }
} else {
    http_response_code(405);
    echo json_encode(['message' => 'Metode tidak diizinkan. Gunakan POST.']);
}

function formatFileSize($bytes) {
    if ($bytes >= 1073741824) {
        $bytes = number_format($bytes / 1073741824, 1) . ' GB';
    } elseif ($bytes >= 1048576) {
        $bytes = number_format($bytes / 1048576, 1) . ' MB';
    } elseif ($bytes >= 1024) {
        $bytes = number_format($bytes / 1024, 1) . ' KB';
    } else {
        $bytes = $bytes . ' bytes';
    }
    return $bytes;
}

?>
