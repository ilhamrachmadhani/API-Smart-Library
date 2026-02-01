<?php
// File: htdocs/slimsdb/api_android/login_member.php

// 1. Matikan Error HTML (Agar tidak merusak JSON)
error_reporting(0);
// 2. Wajib Header JSON
header('Content-Type: application/json; charset=utf-8');

// 3. Konfigurasi Database (SESUAIKAN DI SINI)
$host = 'localhost';
$db_name = 'slimsdb'; 
$username = 'root';
$password = '';

// 4. Tangkap Input (Support POST dan GET untuk testing)
$member_id = $_POST['member_id'] ?? $_GET['member_id'] ?? '';
$input_pass = $_POST['password'] ?? $_GET['password'] ?? '';


if (empty($member_id) || empty($input_pass)) {
    echo json_encode(["status" => "error", "message" => "ID dan Password wajib diisi"]);
    exit;
}

try {
    // 5. Koneksi Database
    $conn = new PDO("mysql:host=$host;dbname=$db_name", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 6. Query Cari Member
    $stmt = $conn->prepare("SELECT member_id, member_name, member_email, member_image, mpasswd FROM member WHERE member_id = :id LIMIT 1");
    $stmt->execute(['id' => $member_id]);
    $member = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($member) {
        $db_pass = $member['mpasswd'];
        $login_success = false;

        // 7. Cek Password (Coba semua kemungkinan enkripsi SLiMS)
        if ($input_pass === $db_pass) {
            $login_success = true; // Plain Text
        } elseif (md5($input_pass) === $db_pass) {
            $login_success = true; // MD5 (SLiMS Lama)
        } elseif (hash('sha256', $input_pass) === $db_pass) {
            $login_success = true; // SHA256 (SLiMS 9)
        } elseif (password_verify($input_pass, $db_pass)) {
            $login_success = true; // Bcrypt (SLiMS Terbaru)
        }

        if ($login_success) {
            // URL Foto 
            $base_image_url = "http://10.0.2.2/slimsdb/images/persons/";
            $photo = (!empty($member['member_image'])) ? $base_image_url . $member['member_image'] : "";

            echo json_encode([
                "status" => "success",
                "message" => "Login Berhasil",
                "data" => [
                    'member_id' => $member['member_id'],
                    'name' => $member['member_name'],
                    'email' => $member['member_email'],
                    'photo' => $photo
                ]
            ]);
        } else {
            echo json_encode(["status" => "error", "message" => "Password Salah"]);
        }
    } else {
        echo json_encode(["status" => "error", "message" => "ID Anggota tidak ditemukan"]);
    }

} catch(PDOException $e) {
    // 8. Tangkap Error Database dan Jadikan JSON
    echo json_encode([
        "status" => "error", 
        "message" => "Database Error: " . $e->getMessage()
    ]);
}
?>