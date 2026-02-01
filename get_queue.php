<?php
// File: htdocs/slimsdb/api_android/get_queue.php

error_reporting(0);
header('Content-Type: application/json; charset=utf-8');

// 1. Konfigurasi Database (KONEKSI LANGSUNG)
$host = 'localhost';
$db_name = 'slimsdb'; 
$username = 'root';
$password = '';

$member_id = $_GET['member_id'] ?? '';

if (empty($member_id)) {
    echo json_encode(["status" => "error", "message" => "Member ID kosong"]);
    exit;
}

try {
    $conn = new PDO("mysql:host=$host;dbname=$db_name", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 2. Query Data
    $sql = "
        SELECT 
            q.queue_id,
            q.queue_date,
            q.status,
            b.title,
            b.image
        FROM android_queue q
        JOIN biblio b ON q.biblio_id = b.biblio_id
        WHERE q.member_id = :mid
        ORDER BY q.queue_date DESC
    ";

    $stmt = $conn->prepare($sql);
    $stmt->execute(['mid' => $member_id]);
    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 3. URL Gambar (Sesuaikan nama folder)
    $base_image_url = "http://10.0.2.2/slimsdb/images/docs/"; 

    $queues = [];
    foreach($result as $row) {
        $img = (!empty($row['image'])) ? $base_image_url . $row['image'] : null;
        
        $queues[] = [
            'queue_id' => strval($row['queue_id']),
            'title' => $row['title'],
            'queue_date' => $row['queue_date'],
            'status' => $row['status'],
            'image' => $img
        ];
    }

    echo json_encode([
        "status" => "success",
        "message" => "Data loaded",
        "data" => $queues
    ]);

} catch(PDOException $e) {
    echo json_encode(["status" => "error", "message" => "DB Error: " . $e->getMessage()]);
}
?>