<?php
// File: htdocs/slimsdb/api_android/read_book.php

// Matikan error reporting agar tidak merusak format PDF
error_reporting(0);

// 1. Konfigurasi
$host = 'localhost';
$db_name = 'slimsdb'; 
$username = 'root';
$password = '';

if (!isset($_GET['id'])) {
    die("ID Buku tidak ditemukan");
}

try {
    $conn = new PDO("mysql:host=$host;dbname=$db_name", $username, $password);
    
    // 2. Ambil Nama File dari Database
   
    $sql = "SELECT f.file_name 
            FROM biblio_attachment ba
            JOIN files f ON ba.file_id = f.file_id
            WHERE ba.biblio_id = :id 
            LIMIT 1";
            
    $stmt = $conn->prepare($sql);
    $stmt->execute(['id' => $_GET['id']]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);

    // Jika tidak ketemu, coba cari di tabel lama 'biblio_attachment' (Fallback)
    if (!$data) {
        $sql2 = "SELECT file_name FROM biblio_attachment WHERE biblio_id = :id LIMIT 1";
        $stmt2 = $conn->prepare($sql2);
        $stmt2->execute(['id' => $_GET['id']]);
        $data = $stmt2->fetch(PDO::FETCH_ASSOC);
    }

    if ($data) {
        $file_name = $data['file_name'];
        
        // 3. Tentukan Lokasi File (PERBAIKAN DI SINI)
       
        $repository_path = __DIR__ . '/../repository/';
        $file_path = $repository_path . $file_name;

        if (file_exists($file_path)) {
            // 4. Kirim File sebagai Stream (Inline)
            header("Content-type: application/pdf");
            header("Content-Disposition: inline; filename=\"Dokumen.pdf\"");
            header("Content-Length: " . filesize($file_path));
            readfile($file_path);
            exit;
        } else {
            // Debugging: Tampilkan path yang dicari jika file tidak ketemu
            echo "Error: File fisik tidak ditemukan.<br>";
            echo "Mencari di: " . realpath($repository_path) . "/" . $file_name . "<br>";
            echo "Path script saat ini: " . __DIR__;
        }
    } else {
        echo "Data file tidak ditemukan di database.";
    }

} catch (Exception $e) {
    echo "Error System";
}
?>