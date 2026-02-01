<?php
// File: htdocs/slimsdb/api_android/search_books.php

error_reporting(0);
header('Content-Type: application/json; charset=utf-8');

// 1. Konfigurasi Database
$host = 'localhost';
$db_name = 'slimsdb'; 
$username = 'root';
$password = '';

// 2. Validasi Input
$keyword = $_GET['query'] ?? ''; 

try {
    $conn = new PDO("mysql:host=$host;dbname=$db_name", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 3. Query Pencarian (LIKE)
    
    $sql = "
        SELECT 
            b.biblio_id, 
            b.title, 
            b.publish_year,
            b.image, 
            p.publisher_name, 
            GROUP_CONCAT(a.author_name SEPARATOR ', ') as author_names
        FROM biblio b
        LEFT JOIN biblio_author ba ON b.biblio_id = ba.biblio_id
        LEFT JOIN mst_author a ON ba.author_id = a.author_id
        LEFT JOIN mst_publisher p ON b.publisher_id = p.publisher_id
        WHERE b.title LIKE :keyword OR a.author_name LIKE :keyword
        GROUP BY b.biblio_id
        LIMIT 20
    ";

    $stmt = $conn->prepare($sql);
    
    $stmt->execute(['keyword' => "%$keyword%"]);
    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 4. Format Output
    $base_image_url = "http://10.0.2.2/slimsdb/images/docs/"; 

    $books = [];
    foreach($result as $row) {
        $img = (!empty($row['image'])) ? $base_image_url . $row['image'] : null;
        
        $books[] = [
            'biblio_id' => strval($row['biblio_id']),
            'title' => $row['title'],
            'author' => $row['author_names'] ?? 'Tanpa Pengarang',
            'publisher' => $row['publisher_name'] ?? 'Tanpa Penerbit',
            'year' => $row['publish_year'],
            'image_url' => $img
        ];
    }

    echo json_encode([
        "status" => "success", 
        "message" => "Ditemukan " . count($books) . " buku", 
        "data" => $books
    ]);

} catch(PDOException $e) {
    echo json_encode(["status" => "error", "message" => "DB Error: " . $e->getMessage()]);
}
?>