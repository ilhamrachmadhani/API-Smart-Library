<?php
// File: htdocs/slims9/api_android/get_books.php

// Matikan laporan error agar Warning tidak merusak format JSON
error_reporting(0);

// 1. Header Wajib JSON
header('Content-Type: application/json; charset=utf-8');

// 2. Konfigurasi Database (SESUAIKAN NAMA DATABASE ANDA DI SINI)
$host = 'localhost';
$db_name = 'slimsdb'; 
$username = 'root';
$password = '';

try {
    // Koneksi Database
    $conn = new PDO("mysql:host=$host;dbname=$db_name", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 3. Query Data Buku
    
    $sql = "
        SELECT 
            b.biblio_id AS id_buku, 
            b.title, 
            b.publish_year,
            b.image, 
            p.publisher_name, 
            GROUP_CONCAT(a.author_name SEPARATOR ', ') as author_names
        FROM biblio b
        LEFT JOIN biblio_author ba ON b.biblio_id = ba.biblio_id
        LEFT JOIN mst_author a ON ba.author_id = a.author_id
        LEFT JOIN mst_publisher p ON b.publisher_id = p.publisher_id
        GROUP BY b.biblio_id
        ORDER BY b.last_update DESC
        LIMIT 20
    ";

    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 4. URL Gambar (Ganti 'slims9' sesuai nama folder di htdocs)
    
    $base_image_url = "http://10.0.2.2/slimsdb/images/docs/";

    $books = [];
    foreach($result as $row) {
        $img = (!empty($row['image'])) ? $base_image_url . $row['image'] : null;
        
        $books[] = [
            // Pastikan ID dikirim sebagai String dan gunakan alias 'id_buku'
            'biblio_id' => strval($row['id_buku'] ?? ''), 
            'title' => $row['title'],
            'author' => $row['author_names'] ?? 'Tanpa Pengarang',
            'publisher' => $row['publisher_name'] ?? 'Tanpa Penerbit',
            'year' => $row['publish_year'],
            'image_url' => $img
        ];
    }

    // 5. Kirim Response Sukses
    echo json_encode([
        "status" => "success", 
        "message" => "Data berhasil diambil", 
        "data" => $books
    ]);

} catch(PDOException $e) {
    // Jika Error Database, Kirim JSON Error (Bukan HTML)
    echo json_encode([
        "status" => "error", 
        "message" => "Database Error: " . $e->getMessage(),
        "data" => []
    ]);
}
?>