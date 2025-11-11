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
    $fileDir = null;
    try {
        // Pastikan file terupload
        if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['file'];

            // Validasi ukuran file (maksimum 500MB)
            $maxFileSize = 500 * 1024 * 1024;
            if ($file['size'] > $maxFileSize) {
                throw new Exception('Ukuran file melebihi batas maksimum 500MB.');
            }

            // Validasi jenis file (opsional)
            // $allowedTypes = ['image/jpeg', 'image/png', 'application/pdf'];
            // if (!in_array($file['type'], $allowedTypes)) {
            //     throw new Exception('Jenis file tidak valid. Jenis yang diizinkan: JPEG, PNG, PDF.');
            // }

            // Tentukan lokasi penyimpanan
            // $uploadsDir = __DIR__ . '/download/';
            $uploadsDir = '../download/';
            if (!is_dir($uploadsDir)) {
                mkdir($uploadsDir, 0777, true);
            }
            // Membaca parameter untuk chunking
            $chunkIndex = isset($_POST['chunkIndex']) ? (int)$_POST['chunkIndex'] : 0;
            $totalChunks = isset($_POST['totalChunks']) ? (int)$_POST['totalChunks'] : 1;
            $fileOriginName = isset($_POST['fileName']) ? $_POST['fileName'] : $file['name'];
            $fileName = str_replace(' ', '_', $fileOriginName);
            $fileDir = $uploadsDir . pathinfo($fileName, PATHINFO_FILENAME); // Nama folder berdasarkan nama file (tanpa ekstensi)
            if (!is_dir($fileDir)) {
                mkdir($fileDir, 0777, true);
            }
            // Nama file sementara untuk setiap chunk
            $tempFilePath = $fileDir . '/' . $fileName . '.part' . $chunkIndex;
            if (move_uploaded_file($file['tmp_name'], $tempFilePath)) {
                // Cek apakah ini chunk terakhir
                if ($chunkIndex + 1 === $totalChunks) {
                    // Jika sudah selesai, gabungkan semua bagian file
                    $finalFilePath = $uploadsDir . $fileName;
                    $finalFile = fopen($finalFilePath, 'wb');
                    for ($i = 0; $i < $totalChunks; $i++) {
                        $partFilePath = $fileDir . '/' . $fileName . '.part' . $i;
                        $partFile = fopen($partFilePath, 'rb');
                        while ($buffer = fread($partFile, 1024)) {
                            fwrite($finalFile, $buffer);
                        }
                        fclose($partFile);
                        // Hapus chunk setelah digabungkan
                        unlink($partFilePath);
                    }
                    fclose($finalFile);
                    // Hapus folder chunk setelah penggabungan selesai
                    rmdir($fileDir);
                    $shortCode = createUniqueShortLinkMapping($fileName, $uploadsDir);
                    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
                    $shortLink = $protocol . "://" . $_SERVER["SERVER_NAME"] . "/download/s/" . $shortCode;
                    $link = $protocol . "://" . $_SERVER["SERVER_NAME"] . "/download/" . $fileName;
                    echo json_encode([
                        'message' => 'File ' . $fileOriginName . ' berhasil diunggah.',
                        'file_name' => $fileName,
                        'file_size' => formatFileSize(filesize($finalFilePath)),
                        'path' => $shortLink,
                        'direct_link' => $link,
                    ]);
                } else {
                    echo json_encode([
                        'message' => 'Chunk ' . ($chunkIndex + 1) . ' dari ' . $totalChunks . ' berhasil diunggah.',
                        'chunk_index' => $chunkIndex,
                        'total_chunks' => $totalChunks,
                    ]);
                }
            } else {
                throw new Exception('Gagal menyimpan file potongan yang diunggah.');
            }
        } else {
            throw new Exception('Tidak ada file yang diunggah atau terjadi kesalahan saat mengunggah.');
        }
    } catch (Exception $e) {
        // Hapus folder jika ada error selama proses upload
        if (isset($fileDir) && is_dir($fileDir)) {
            array_map('unlink', glob("$fileDir/*")); // Hapus semua file dalam folder
            rmdir($fileDir); // Hapus foldernya
        }
        http_response_code(400);
        echo json_encode(['message' => $e->getMessage()]);
    }
} else {
    http_response_code(405);
    echo json_encode(['message' => 'Metode tidak diizinkan. Gunakan POST.']);
}

function formatFileSize($bytes)
{
    if ($bytes >= 1073741824) {
        $bytes = number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        $bytes = number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        $bytes = number_format($bytes / 1024, 2) . ' KB';
    } else {
        $bytes = $bytes . ' bytes';
    }
    return $bytes;
}

function generateShortCode($length = 6)
{
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $code = '';
    for ($i = 0; $i < $length; $i++) {
        $code .= $characters[rand(0, strlen($characters) - 1)];
    }
    return $code;
}

function createUniqueShortLinkMapping($fileName, $uploadDir)
{
    $dbLinkDir = $uploadDir . 'dblink/';
    if (!is_dir($dbLinkDir)) {
        mkdir($dbLinkDir, 0777, true);
    }

    $maxAttempts = 10;
    for ($i = 0; $i < $maxAttempts; $i++) {
        $shortCode = generateShortCode();
        $mappingFile = $dbLinkDir . $shortCode . '.txt';

        // Cek apakah kode sudah ada
        if (!file_exists($mappingFile)) {
            // Tulis nama file yang sebenarnya ke dalam file mapping
            if (file_put_contents($mappingFile, $fileName) !== false) {
                return $shortCode;
            } else {
                // Jika gagal menulis file, coba lagi atau throw error
                error_log("Gagal menulis file mapping: " . $mappingFile);
                continue;
            }
        }
    }
    throw new Exception('Gagal membuat kode pendek unik setelah beberapa kali percobaan.');
}
