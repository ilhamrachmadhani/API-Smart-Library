<?php
// File: htdocs/slimsdb/api_android/return_book.php

error_reporting(0);
header('Content-Type: application/json; charset=utf-8');

$host = 'localhost';
$db_name = 'slimsdb'; 
$username = 'root';
$password = '';

// Validasi
if (!isset($_POST['key']) || $_POST['key'] != "rahasia_mahasiswa_si") {
    echo json_encode(["status" => "error", "message" => "Akses ditolak"]);
    exit;
}

$loan_id = $_POST['loan_id'] ?? '';

if (empty($loan_id)) {
    echo json_encode(["status" => "error", "message" => "ID Peminjaman tidak valid"]);
    exit;
}

try {
    $conn = new PDO("mysql:host=$host;dbname=$db_name", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 1. Pindahkan Data ke History (Opsional, tergantung setting SLiMS)
    
    
    $sql = "UPDATE loan SET is_return = '1', return_date = NOW() WHERE loan_id = :lid";
    $stmt = $conn->prepare($sql);
    $stmt->execute(['lid' => $loan_id]);

    if ($stmt->rowCount() > 0) {
        echo json_encode(["status" => "success", "message" => "Buku berhasil dikembalikan."]);
    } else {
        echo json_encode(["status" => "error", "message" => "Gagal mengembalikan. Data tidak ditemukan atau sudah dikembalikan."]);
    }

} catch(PDOException $e) {
    echo json_encode(["status" => "error", "message" => "DB Error: " . $e->getMessage()]);
}
?>