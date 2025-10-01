<?php
header('Content-Type: application/json');

// Jika diakses dari front-end berbeda origin, tambahkan ini (opsional)
// header("Access-Control-Allow-Origin: *");
// header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
// header("Access-Control-Allow-Headers: Content-Type");

session_start();

// Pastikan hanya admin yang bisa akses CRUD
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    echo json_encode(["success" => false, "error" => "Akses ditolak."]);
    exit;
}

// Konfigurasi database
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "coffeeshopp";

// Koneksi database
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    echo json_encode(["success" => false, "error" => "Koneksi database gagal: " . $conn->connect_error]);
    exit;
}

// Ambil action
$action = $_GET['action'] ?? 'get';

switch ($action) {

    // CREATE: menambahkan reservasi baru
    case 'create':
        $data = json_decode(file_get_contents("php://input"), true);
        $name = $conn->real_escape_string(trim($data['name'] ?? ''));
        $email = $conn->real_escape_string(trim($data['email'] ?? ''));
        $date = $conn->real_escape_string($data['date'] ?? '');
        $time = $conn->real_escape_string($data['time'] ?? '');
        $people = intval($data['people'] ?? 0);
        $note = $conn->real_escape_string(trim($data['note'] ?? ''));
        $status = $conn->real_escape_string(trim($data['status'] ?? 'pending'));

        if (!$name || !$email || !$date || !$time || !$people) {
            echo json_encode(["success" => false, "error" => "Semua field wajib diisi"]);
            exit;
        }

        $sql = "INSERT INTO reservasi (name, email, date, time, people, note, status) 
                VALUES ('$name', '$email', '$date', '$time', $people, '$note', '$status')";
        if ($conn->query($sql) === TRUE) {
            echo json_encode(["success" => true, "message" => "Reservasi berhasil dibuat"]);
        } else {
            echo json_encode(["success" => false, "error" => "Gagal menyimpan data: " . $conn->error]);
        }
        break;

    // READ: ambil semua reservasi
    case 'get':
        $result = $conn->query("SELECT id, name, email, date, time, people, note, IFNULL(status,'pending') as status 
                                FROM reservasi ORDER BY date DESC, time DESC");
        $reservations = [];
        while ($row = $result->fetch_assoc()) {
            $reservations[] = $row;
        }
        echo json_encode(["success" => true, "data" => $reservations]);
        break;

    // UPDATE: approve reservasi
    case 'approve':
        $id = intval($_GET['id'] ?? 0);
        if ($id > 0) {
            $stmt = $conn->prepare("UPDATE reservasi SET status='approved' WHERE id=?");
            $stmt->bind_param("i", $id);
            if ($stmt->execute()) {
                echo json_encode(["success" => true, "message" => "Reservasi disetujui"]);
            } else {
                echo json_encode(["success" => false, "error" => "Gagal approve: " . $stmt->error]);
            }
            $stmt->close();
        } else {
            echo json_encode(["success" => false, "error" => "ID reservasi tidak valid"]);
        }
        break;

    // DELETE: hapus reservasi
    case 'delete':
        $id = intval($_GET['id'] ?? 0);
        if ($id > 0) {
            $stmt = $conn->prepare("DELETE FROM reservasi WHERE id=?");
            $stmt->bind_param("i", $id);
            if ($stmt->execute()) {
                echo json_encode(["success" => true, "message" => "Reservasi dihapus"]);
            } else {
                echo json_encode(["success" => false, "error" => "Gagal menghapus: " . $stmt->error]);
            }
            $stmt->close();
        } else {
            echo json_encode(["success" => false, "error" => "ID reservasi tidak valid"]);
        }
        break;

    default:
        echo json_encode(["success" => false, "error" => "Action tidak dikenal"]);
        break;
}

$conn->close();
?>