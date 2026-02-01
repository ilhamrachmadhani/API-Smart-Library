<?php
// File: htdocs/slimsdb/api_android/get_loan_history.php

error_reporting(0);
header('Content-Type: application/json; charset=utf-8');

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

  
    
    $sql = "
        SELECT 
            l.loan_id,
            b.biblio_id,
            b.title, 
            b.image,
            l.loan_date, 
            l.due_date, 
            NULL as return_date, 
            'Sedang Dipinjam' as status,
            (SELECT f.file_name FROM biblio_attachment ba JOIN files f ON ba.file_id = f.file_id WHERE ba.biblio_id = b.biblio_id LIMIT 1) as pdf_file
        FROM loan l
        JOIN item i ON l.item_code = i.item_code
        JOIN biblio b ON i.biblio_id = b.biblio_id
        WHERE l.member_id = :mid1 AND l.is_return = 0
        
        UNION
        
        SELECT 
            l.loan_id,
            b.biblio_id,
            b.title, 
            b.image,
            l.loan_date, 
            l.due_date, 
            l.return_date, 
            'Dikembalikan' as status, -- Status untuk buku yang baru dikembalikan
            NULL as pdf_file
        FROM loan l
        JOIN item i ON l.item_code = i.item_code
        JOIN biblio b ON i.biblio_id = b.biblio_id
        WHERE l.member_id = :mid2 AND l.is_return = 1
        
        UNION
        
        SELECT 
            NULL as loan_id,
            b.biblio_id,
            b.title, 
            b.image,
            lh.loan_date, 
            lh.due_date, 
            lh.return_date, 
            'Dikembalikan' as status,
            NULL as pdf_file
        FROM loan_history lh
        JOIN item i ON lh.item_code = i.item_code
        JOIN biblio b ON i.biblio_id = b.biblio_id
        WHERE lh.member_id = :mid3
        
        ORDER BY loan_date DESC
    ";

    $stmt = $conn->prepare($sql);
    $stmt->execute(['mid1' => $member_id, 'mid2' => $member_id, 'mid3' => $member_id]);
    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $base_image_url = "http://10.0.2.2/slimsdb/images/docs/"; 
    $base_reader_url = "http://10.0.2.2/slimsdb/api_android/read_book.php?id=";

    $history = [];
    foreach($result as $row) {
        $img = (!empty($row['image'])) ? $base_image_url . $row['image'] : null;
        
        $ebook_url = null;
        if (!empty($row['pdf_file']) && $row['status'] == 'Sedang Dipinjam') {
            $ebook_url = $base_reader_url . $row['biblio_id'] . "&key=rahasia_mahasiswa_si";
        }
        
        $history[] = [
            'loan_id' => strval($row['loan_id']),
            'title' => $row['title'],
            'loan_date' => $row['loan_date'],
            'due_date' => $row['due_date'],
            'return_date' => $row['return_date'] ?? '-',
            'status' => $row['status'],
            'image_url' => $img,
            'file_url' => $ebook_url
        ];
    }

    echo json_encode(["status" => "success", "data" => $history]);

} catch(PDOException $e) {
    echo json_encode(["status" => "error", "message" => "DB Error: " . $e->getMessage()]);
}
?>