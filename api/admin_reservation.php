<?php
// Set header untuk response JSON dan CORS
header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

// Koneksi ke database
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "coffeeshopp";

$conn = new mysqli($servername, $username, $password, $dbname);

// Cek koneksi
if ($conn->connect_error) {
    echo json_encode(["success" => false, "error" => "Koneksi database gagal: " . $conn->connect_error]);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? 'get';
$input = json_decode(file_get_contents("php://input"), true);

switch ($action) {
    // READ
    case 'get':
        $res = $conn->query("SELECT * FROM reservasi ORDER BY created_at DESC");
        $data = [];
        while ($row = $res->fetch_assoc()) {
            $data[] = $row;
        }
        echo json_encode(["success" => true, "data" => $data]);
        break;

    // CREATE
    case 'create':
        if ($method !== 'POST') {
            echo json_encode(["success" => false, "error" => "Gunakan POST untuk membuat data."]);
            break;
        }

        if (!$input) {
            echo json_encode(["success" => false, "error" => "Body JSON kosong."]);
            break;
        }

        $name = $input['name'] ?? '';
        $email = $input['email'] ?? '';
        $date = $input['date'] ?? '';
        $time = $input['time'] ?? '';
        $people = intval($input['people'] ?? 1);
        $note = $input['note'] ?? '';
        $status = 'pending';

        $stmt = $conn->prepare("INSERT INTO reservasi (name, email, date, time, people, note, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssiss", $name, $email, $date, $time, $people, $note, $status);
        if ($stmt->execute()) {
            echo json_encode(["success" => true, "message" => "Reservasi berhasil ditambahkan.", "id" => $stmt->insert_id]);
        } else {
            echo json_encode(["success" => false, "error" => $stmt->error]);
        }
        $stmt->close();
        break;

    // APPROVE
    case 'approve':
        if ($method !== 'POST') {
            echo json_encode(["success" => false, "error" => "Gunakan POST untuk menyetujui."]);
            break;
        }
        $id = intval($_GET['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(["success" => false, "error" => "ID tidak valid."]);
            break;
        }
        $stmt = $conn->prepare("UPDATE reservasi SET status='approved' WHERE id=?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute() && $stmt->affected_rows > 0) {
            echo json_encode(["success" => true, "message" => "Reservasi berhasil disetujui."]);
        } else {
            echo json_encode(["success" => false, "error" => "Reservasi tidak ditemukan."]);
        }
        $stmt->close();
        break;

    // UPDATE
    case 'update':
        if ($method !== 'POST') {
            echo json_encode(["success" => false, "error" => "Gunakan POST untuk update data."]);
            break;
        }

        $id = intval($_GET['id'] ?? $input['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(["success" => false, "error" => "ID reservasi tidak valid."]);
            break;
        }

        $name = $input['name'] ?? ($_POST['name'] ?? '');
        $email = $input['email'] ?? ($_POST['email'] ?? '');
        $date = $input['date'] ?? ($_POST['date'] ?? '');
        $time = $input['time'] ?? ($_POST['time'] ?? '');
        $people = intval($input['people'] ?? ($_POST['people'] ?? 1));
        $note = $input['note'] ?? ($_POST['note'] ?? '');
        $status = $input['status'] ?? ($_POST['status'] ?? 'pending');

        $stmt = $conn->prepare("UPDATE reservasi SET name=?, email=?, date=?, time=?, people=?, note=?, status=? WHERE id=?");
        $stmt->bind_param("ssssissi", $name, $email, $date, $time, $people, $note, $status, $id);

        if ($stmt->execute() && $stmt->affected_rows > 0) {
            echo json_encode(["success" => true, "message" => "Reservasi berhasil diperbarui."]);
        } else {
            echo json_encode(["success" => false, "error" => "Gagal update atau tidak ada perubahan."]);
        }
        $stmt->close();
        break;


    // DELETE
    case 'delete':
        if ($method !== 'POST') {
            echo json_encode(["success" => false, "error" => "Gunakan POST untuk menghapus."]);
            break;
        }
        $id = intval($_GET['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(["success" => false, "error" => "ID reservasi tidak valid."]);
            break;
        }
        $stmt = $conn->prepare("DELETE FROM reservasi WHERE id=?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute() && $stmt->affected_rows > 0) {
            echo json_encode(["success" => true, "message" => "Reservasi berhasil dihapus."]);
        } else {
            echo json_encode(["success" => false, "error" => "Reservasi tidak ditemukan."]);
        }
        $stmt->close();
        break;

    default:
        http_response_code(404);
        echo json_encode(["success" => false, "error" => "Action tidak valid."]);
        break;
}

$conn->close();
?>