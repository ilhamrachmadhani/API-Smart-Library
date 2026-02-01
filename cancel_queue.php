<?php
// File: htdocs/slimsdb/api_android/cancel_queue.php

error_reporting(0);
header('Content-Type: application/json; charset=utf-8');

// Konfigurasi Database
$host = 'localhost';
$db_name = 'slimsdb'; 
$username = 'root';
$password = '';

// Validasi Key
if (!isset($_POST['key']) || $_POST['key'] != "rahasia_mahasiswa_si") {
    echo json_encode(["status" => "error", "message" => "Akses ditolak"]);
    exit;
}

$queue_id = $_POST['queue_id'] ?? '';

if (empty($queue_id)) {
    echo json_encode(["status" => "error", "message" => "ID Antrian tidak ditemukan"]);
    exit;
}

try {
    $conn = new PDO("mysql:host=$host;dbname=$db_name", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    
    // Opsi A: Hapus Permanen
    $sql = "DELETE FROM android_queue WHERE queue_id = ?";
    
    // Opsi B: Soft Delete (Update Status) - Lebih disarankan untuk history
   

    $stmt = $conn->prepare($sql);
    $stmt->execute([$queue_id]);

    if ($stmt->rowCount() > 0) {
        echo json_encode(["status" => "success", "message" => "Antrian berhasil dibatalkan."]);
    } else {
        echo json_encode(["status" => "error", "message" => "Gagal membatalkan. Data tidak ditemukan."]);
    }

} catch(PDOException $e) {
    echo json_encode(["status" => "error", "message" => "DB Error: " . $e->getMessage()]);
}
?>