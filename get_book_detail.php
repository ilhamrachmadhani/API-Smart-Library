<?php
// File: htdocs/slimsdb/api_android/get_book_detail.php

error_reporting(0);
header('Content-Type: application/json; charset=utf-8');

// 1. Konfigurasi Database
$host = 'localhost';
$db_name = 'slimsdb'; 
$username = 'root';
$password = '';

// 2. Validasi ID
if (!isset($_GET['id'])) {
    echo json_encode(["status" => "error", "message" => "ID Kosong"]);
    exit;
}

$book_id = $_GET['id'];

try {
    $conn = new PDO("mysql:host=$host;dbname=$db_name", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

   
    
    $sql = "
        SELECT 
            b.biblio_id,
            b.title,
            b.publish_year,
            b.image,
            b.notes,
            b.collation, 
            p.publisher_name,
            -- HITUNG STOK TERSEDIA (Available Stock)
            (
                SELECT COUNT(*) 
                FROM item i 
                WHERE i.biblio_id = b.biblio_id 
                AND i.item_code NOT IN (
                    SELECT item_code FROM loan WHERE is_return = 0
                )
            ) as total_stock,
            
            -- Ambil File PDF
            (
                SELECT f.file_name 
                FROM biblio_attachment ba
                JOIN files f ON ba.file_id = f.file_id
                WHERE ba.biblio_id = b.biblio_id
                LIMIT 1
            ) as pdf_file
        FROM biblio b
        LEFT JOIN mst_publisher p ON b.publisher_id = p.publisher_id
        WHERE b.biblio_id = :id
        LIMIT 1
    ";

    $stmt = $conn->prepare($sql);
    $stmt->execute(['id' => $book_id]);
    $book = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($book) {
        $base_image_url = "http://10.0.2.2/slimsdb/images/docs/";
        $base_reader_url = "http://10.0.2.2/slimsdb/api_android/read_book.php?id=";
        
        $img = (!empty($book['image'])) ? $base_image_url . $book['image'] : null;
        
        $file_url = null;
        if (!empty($book['pdf_file'])) {
            $file_url = $base_reader_url . $book['biblio_id'] . "&key=rahasia_mahasiswa_si";
        }

        $synopsis = strip_tags($book['notes'] ?? '');
        if (empty($synopsis)) $synopsis = "Tidak ada sinopsis.";

        $pages_clean = intval(preg_replace('/[^0-9]/', '', $book['collation'] ?? '0'));

        $response_data = [
            'biblio_id' => strval($book['biblio_id']),
            'title' => $book['title'],
            'publisher' => $book['publisher_name'] ?? 'Tanpa Penerbit',
            'rating' => 4.5,
            'pages' => $pages_clean,
            'stock' => intval($book['total_stock']), 
            'format' => (!empty($file_url)) ? 'E-Book' : 'Buku Cetak',
            'notes' => $synopsis,
            'image' => $img,
            'file_url' => $file_url
        ];

        echo json_encode(["status" => "success", "data" => $response_data]);
    } else {
        echo json_encode(["status" => "error", "message" => "Buku tidak ditemukan"]);
    }

} catch(PDOException $e) {
    echo json_encode(["status" => "error", "message" => "DB Error: " . $e->getMessage()]);
}
?>