<?php
header('Content-Type: application/json');
session_start();

// Koneksi database
$conn = new mysqli("localhost", "root", "", "coffeeshopp");
if ($conn->connect_error) {
    echo json_encode(["success" => false, "error" => "Koneksi gagal: " . $conn->connect_error]);
    exit;
}

// ==============================
// LOGIN ADMIN (plain password)
// ==============================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);
    $email = trim($data['username'] ?? '');
    $password = trim($data['password'] ?? '');

    if (!$email || !$password) {
        echo json_encode(["success" => false, "error" => "Email dan password wajib diisi."]);
        exit;
    }

    $stmt = $conn->prepare("SELECT id, username, password FROM admin WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        echo json_encode(["success" => false, "error" => "Username/email tidak ditemukan"]);
        exit;
    }

    $admin = $result->fetch_assoc();

    // Verifikasi password plain text
    if ($password === $admin['password']) {
        $_SESSION['is_admin'] = true;
        $_SESSION['username'] = $admin['username'];
        $_SESSION['role'] = "admin";

        echo json_encode(["success" => true, "message" => "Login admin berhasil."]);
    } else {
        echo json_encode(["success" => false, "error" => "Password salah"]);
    }

    $conn->close();
    exit;
}

// ==============================
// CRUD RESERVASI (GET, approve, delete)
// ==============================

// Pastikan session admin aktif
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    echo json_encode(["success" => false, "error" => "Akses ditolak."]);
    exit;
}

// Ambil action
$action = $_GET['action'] ?? 'get';

switch ($action) {
    case 'approve':
        $id = intval($_GET['id'] ?? 0);
        if ($id > 0) {
            $stmt = $conn->prepare("UPDATE reservasi SET status='approved' WHERE id=?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            echo json_encode(["success" => true, "message" => "Reservasi disetujui"]);
        } else {
            echo json_encode(["success" => false, "error" => "ID reservasi tidak valid"]);
        }
        break;

    case 'delete':
        $id = intval($_GET['id'] ?? 0);
        if ($id > 0) {
            $stmt = $conn->prepare("DELETE FROM reservasi WHERE id=?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            echo json_encode(["success" => true, "message" => "Reservasi dihapus"]);
        } else {
            echo json_encode(["success" => false, "error" => "ID reservasi tidak valid"]);
        }
        break;

    case 'get':
    default:
        $result = $conn->query("SELECT id, name, email, date, time, people, note, IFNULL(status,'pending') as status FROM reservasi ORDER BY date DESC, time DESC");
        $reservations = [];
        while ($row = $result->fetch_assoc()) {
            $reservations[] = $row;
        }
        echo json_encode(["success" => true, "data" => $reservations]);
        break;
}

$conn->close();
