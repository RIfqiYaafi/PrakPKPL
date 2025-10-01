<?php
header('Content-Type: application/json');

// Koneksi database
$conn = new mysqli("localhost", "root", "", "coffeeshopp");
if ($conn->connect_error) {
    echo json_encode(["success" => false, "error" => "Koneksi gagal: " . $conn->connect_error]);
    exit;
}

// Ambil data JSON dari request
$data = json_decode(file_get_contents("php://input"), true);
$name = $conn->real_escape_string(trim($data['name'] ?? ''));
$email = $conn->real_escape_string(trim($data['email'] ?? ''));
$date = $conn->real_escape_string($data['date'] ?? '');
$time = $conn->real_escape_string($data['time'] ?? '');
$people = intval($data['people'] ?? 0);
$note = $conn->real_escape_string(trim($data['note'] ?? ''));

if (!$name || !$email || !$date || !$time || !$people) {
    echo json_encode(["success" => false, "error" => "Semua field wajib diisi"]);
    exit;
}

// Simpan reservasi dengan status pending
$sql = "INSERT INTO reservasi (name, email, date, time, people, note, status)
        VALUES ('$name','$email','$date','$time',$people,'$note','pending')";
if ($conn->query($sql)) {
    echo json_encode(["success" => true, "message" => "Reservasi berhasil dibuat"]);
} else {
    echo json_encode(["success" => false, "error" => "Gagal menyimpan data: " . $conn->error]);
}

$conn->close();
