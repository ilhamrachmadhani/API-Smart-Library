<?php
// File: htdocs/slimsdb/api_android/update_profile.php

// 1. Matikan error display agar JSON bersih
error_reporting(0);
header('Content-Type: application/json; charset=utf-8');

// 2. Konfigurasi Database
$host = 'localhost';
$db_name = 'slimsdb'; 
$username = 'root';
$password = '';

// 3. Validasi Input Dasar
$member_id = $_POST['member_id'] ?? '';
$new_name = $_POST['name'] ?? '';
$new_email = $_POST['email'] ?? '';
$new_photo_base64 = $_POST['photo'] ?? '';

if (empty($member_id)) {
    echo json_encode(["status" => "error", "message" => "Member ID tidak boleh kosong"]);
    exit;
}

try {
    $conn = new PDO("mysql:host=$host;dbname=$db_name", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $image_query_part = "";
    $params = [$new_name, $new_email];
    
    // Array untuk menampung info debug (bantu cari masalah)
    $debug_info = [];

    // --- 4. PROSES UPLOAD FOTO ---
    if (!empty($new_photo_base64)) {
        
        // A. Tentukan Lokasi Penyimpanan
       
        $root_dir = dirname(__DIR__); 
        $target_dir = $root_dir . '/images/persons/';
        
        
        $debug_info['server_path'] = $target_dir;

        // B. Buat folder jika belum ada
        if (!is_dir($target_dir)) {
            if (!mkdir($target_dir, 0777, true)) {
                $debug_info['folder_error'] = "Gagal membuat folder images/persons";
            }
        }

        // C. Proses Data Gambar
        $image_data = base64_decode($new_photo_base64);
        
        if ($image_data !== false) {
            
            $file_name = "member_" . $member_id . "_" . time() . ".jpg";
            $file_path = $target_dir . $file_name;

            // D. Tulis File ke Disk
            if (file_put_contents($file_path, $image_data)) {
                $image_query_part = ", member_image = ?";
                $params[] = $file_name;
                $debug_info['upload_status'] = "Sukses menulis file ke: " . $file_name;
            } else {
                $debug_info['upload_status'] = "Gagal menulis file (Cek Izin Folder)";
            }
        } else {
            $debug_info['upload_status'] = "Gagal decode Base64";
        }
    }

    // --- 5. UPDATE DATABASE ---
    $params[] = $member_id; 
    
    $sql = "UPDATE member SET member_name = ?, member_email = ? $image_query_part WHERE member_id = ?";
    $stmt = $conn->prepare($sql);
    
    if ($stmt->execute($params)) {
        
        // --- 6. AMBIL DATA TERBARU UNTUK RESPON ---
        $stmt_get = $conn->prepare("SELECT member_name, member_email, member_image FROM member WHERE member_id = ?");
        $stmt_get->execute([$member_id]);
        $updated_member = $stmt_get->fetch(PDO::FETCH_ASSOC);
        
        if ($updated_member) {
            
            $project_folder_name = basename($root_dir); 
            
           
            $server_ip = $_SERVER['HTTP_HOST'];
            
            // Susun URL Lengkap
            $base_image_url = "http://" . $server_ip . "/" . $project_folder_name . "/images/persons/";
            
            $photo_url = "";
            if (!empty($updated_member['member_image'])) {
                $photo_url = $base_image_url . $updated_member['member_image'];
            }
            
            $debug_info['generated_url'] = $photo_url;

            echo json_encode([
                "status" => "success",
                "message" => "Profil berhasil diperbarui",
                "data" => [
                    "member_id" => $member_id,
                    "name" => $updated_member['member_name'],
                    "email" => $updated_member['member_email'],
                    "photo" => $photo_url,
                    "debug" => $debug_info 
                ]
            ]);
        } else {
            echo json_encode(["status" => "error", "message" => "Gagal mengambil data terbaru"]);
        }
    } else {
        echo json_encode(["status" => "error", "message" => "Gagal update database"]);
    }

} catch(PDOException $e) {
    echo json_encode(["status" => "error", "message" => "DB Error: " . $e->getMessage()]);
}
?>