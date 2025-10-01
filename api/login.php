<?php
// api/login.php
session_start();
header('Content-Type: application/json; charset=utf-8');
error_reporting(E_ERROR | E_PARSE);

// Koneksi DB — sesuaikan bila perlu
$conn = new mysqli("localhost", "root", "", "coffeeshopp");
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(["success" => false, "error" => "Koneksi DB gagal: " . $conn->connect_error]);
    exit;
}

// Ambil input JSON
$input = json_decode(file_get_contents('php://input'), true);
$username = trim($input['username'] ?? '');
$password = trim($input['password'] ?? '');

if ($username === '' || $password === '') {
    http_response_code(400);
    echo json_encode(["success" => false, "error" => "Username/email dan password wajib diisi"]);
    exit;
}

// Ambil user berdasar name atau email
$stmt = $conn->prepare("SELECT id, name, email, password, role FROM users WHERE name = ? OR email = ? LIMIT 1");
if (!$stmt) {
    http_response_code(500);
    echo json_encode(["success" => false, "error" => "Prepare query gagal"]);
    exit;
}
$stmt->bind_param("ss", $username, $username);
$stmt->execute();
$res = $stmt->get_result();

if (!$res || $res->num_rows === 0) {
    http_response_code(404);
    echo json_encode(["success" => false, "error" => "Username/email tidak ditemukan"]);
    exit;
}

$user = $res->fetch_assoc();
$dbPass = $user['password'];
$role = $user['role'] ?? 'user';

// --- Authentication logic ---
// Jika role = 'admin' => bandingkan plain-text
// Namun jika DB menyimpan hash (mulai $2y$/$2b$) maka cek dengan password_verify juga
$login_ok = false;

$isHash = (is_string($dbPass) && (substr($dbPass, 0, 4) === '$2y$' || substr($dbPass, 0, 4) === '$2b$'));

// Jika admin yang ingin plain-text login
if ($role === 'admin') {
    // jika DB menyimpan hash, gunakan password_verify
    if ($isHash) {
        if (password_verify($password, $dbPass))
            $login_ok = true;
    } else {
        // bandingkan plain (sesuai permintaan)
        if ($password === $dbPass)
            $login_ok = true;
    }
} else {
    // untuk user: prefer hash verify; jika DB plain (tidak direkomendasikan), juga bandingkan plain sebagai fallback
    if ($isHash) {
        if (password_verify($password, $dbPass))
            $login_ok = true;
    } else {
        if ($password === $dbPass)
            $login_ok = true;
    }
}

if (!$login_ok) {
    http_response_code(401);
    echo json_encode(["success" => false, "error" => "Password salah"]);
    exit;
}

// sukses: set session
$_SESSION['user_id'] = $user['id'];
$_SESSION['username'] = $user['name'];
$_SESSION['role'] = $role;

echo json_encode([
    "success" => true,
    "message" => "Login berhasil",
    "role" => $role
]);
exit;
