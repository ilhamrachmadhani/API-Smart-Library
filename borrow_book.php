<?php
// File: htdocs/slimsdb/api_android/borrow_book.php

// 1. Matikan Error Reporting HTML
error_reporting(0);
header('Content-Type: application/json; charset=utf-8');

// 2. Konfigurasi Database
$host = 'localhost';
$db_name = 'slimsdb'; 
$username = 'root';
$password = '';

// 3. Validasi API Key
if (!isset($_POST['key']) || $_POST['key'] != "rahasia_mahasiswa_si") {
    echo json_encode(["status" => "error", "message" => "Akses ditolak"]);
    exit;
}


$member_id = $_POST['member_id'] ?? $_POST['user_id'] ?? '';
$book_id = $_POST['book_id'] ?? '';

// Cek spesifik mana yang kosong
if (empty($member_id)) {
    echo json_encode(["status" => "error", "message" => "Gagal: Identitas Member tidak ditemukan. Silakan Logout dan Login ulang."]);
    exit;
}

if (empty($book_id)) {
    echo json_encode(["status" => "error", "message" => "Gagal: ID Buku tidak valid."]);
    exit;
}

try {
    $conn = new PDO("mysql:host=$host;dbname=$db_name", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    
    $sql_check = "
        SELECT item_code 
        FROM item 
        WHERE biblio_id = :book_id 
        AND item_code NOT IN (SELECT item_code FROM loan WHERE is_return = 0) 
        LIMIT 1
    ";
    
    $stmt = $conn->prepare($sql_check);
    $stmt->execute(['book_id' => $book_id]);
    $item = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($item) {
        $item_code = $item['item_code'];
        
        // 5. Cek Apakah Member ini Sedang Meminjam Buku yang SAMA?
        $sql_double = "SELECT loan_id FROM loan WHERE member_id = :mid AND item_code = :icode AND is_return = 0";
        $stmt_double = $conn->prepare($sql_double);
        $stmt_double->execute(['mid' => $member_id, 'icode' => $item_code]);
        
        if ($stmt_double->rowCount() > 0) {
            echo json_encode(["status" => "error", "message" => "Anda sedang meminjam buku ini."]);
        } else {
            // 6. Lakukan Peminjaman (Insert ke tabel Loan)
           
            $sql_insert = "
                INSERT INTO loan (
                    item_code, member_id, loan_date, due_date, 
                    renewed, loan_rules_id, input_date, last_update, is_return
                ) VALUES (
                    :icode, :mid, NOW(), DATE_ADD(NOW(), INTERVAL 7 DAY), 
                    0, 1, NOW(), NOW(), 0
                )
            ";
            
            $stmt_insert = $conn->prepare($sql_insert);
            $stmt_insert->execute(['icode' => $item_code, 'mid' => $member_id]);

            echo json_encode([
                "status" => "success",
                "message" => "Peminjaman berhasil. Cek menu Buku Saya."
            ]);
        }
    } else {
        // Jika tidak ada item code yang free
        echo json_encode([
            "status" => "error", 
            "message" => "Stok buku sedang kosong / semua copy sedang dipinjam."
        ]);
    }

} catch(PDOException $e) {
    echo json_encode(["status" => "error", "message" => "DB Error: " . $e->getMessage()]);
}
?>