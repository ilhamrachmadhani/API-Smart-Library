<?php
// File: htdocs/slimsdb/api_android/add_queue.php

// 1. Matikan Error HTML
error_reporting(0);
header('Content-Type: application/json; charset=utf-8');

// 2. Konfigurasi Database (KONEKSI LANGSUNG)
$host = 'localhost';
$db_name = 'slimsdb'; 
$username = 'root';
$password = '';

// 3. Validasi API Key
if (!isset($_POST['key']) || $_POST['key'] != "rahasia_mahasiswa_si") {
    echo json_encode(["status" => "error", "message" => "Akses ditolak"]);
    exit;
}

$member_id = $_POST['member_id'] ?? '';
$biblio_id = $_POST['book_id'] ?? '';

if (empty($member_id) || empty($biblio_id)) {
    echo json_encode(["status" => "error", "message" => "Data tidak lengkap"]);
    exit;
}

try {
    $conn = new PDO("mysql:host=$host;dbname=$db_name", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 4. Cek Duplikasi Antrian
    $check = $conn->prepare("SELECT queue_id FROM android_queue WHERE member_id = ? AND biblio_id = ? AND status = 'Menunggu'");
    $check->execute([$member_id, $biblio_id]);
    
    if ($check->rowCount() > 0) {
        echo json_encode(["status" => "error", "message" => "Anda sudah mengantri buku ini."]);
    } else {
        // 5. Insert Antrian
        $sql = "INSERT INTO android_queue (member_id, biblio_id, queue_date, status) VALUES (?, ?, NOW(), 'Menunggu')";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$member_id, $biblio_id]);

        echo json_encode([
            "status" => "success", 
            "message" => "Berhasil masuk antrian."
        ]);
    }

} catch(PDOException $e) {
    echo json_encode(["status" => "error", "message" => "DB Error: " . $e->getMessage()]);
}
?>