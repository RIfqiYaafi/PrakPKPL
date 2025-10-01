<?php
// api/admin_menu.php
header('Content-Type: application/json');
$method = $_SERVER['REQUEST_METHOD'];

// Koneksi DB
$conn = new mysqli("localhost", "root", "", "coffeeshopp");
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(["success" => false, "error" => "Koneksi gagal: " . $conn->connect_error]);
    exit;
}

// Folder upload
$uploadDir = __DIR__ . "uploads/";
if (!file_exists($uploadDir))
    mkdir($uploadDir, 0755, true);

switch ($method) {

    case 'GET':
        $sql = "SELECT m.id, m.name, m.description, m.price, m.image, m.category_id, c.name AS category
                FROM menu_items m
                LEFT JOIN categories c ON m.category_id = c.id
                ORDER BY m.category_id, m.id";
        $result = $conn->query($sql);
        $rows = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $rows[] = $row;
            }
        }
        echo json_encode(["success" => true, "data" => $rows]);
        break;

    case 'POST':
    case 'PUT':
        // Bisa dari FormData (file upload) atau JSON
        $data = json_decode(file_get_contents("php://input"), true);
        $name = trim($_POST['name'] ?? $data['name'] ?? '');
        $description = trim($_POST['description'] ?? $data['description'] ?? '');
        $price = floatval($_POST['price'] ?? $data['price'] ?? 0);
        $category_id = !empty($_POST['category_id'] ?? $data['category_id'] ?? null) ? intval($_POST['category_id'] ?? $data['category_id']) : null;
        $id = intval($_POST['id'] ?? $data['id'] ?? 0);

        if (!$name || !$price) {
            echo json_encode(["success" => false, "error" => "Nama dan harga wajib diisi"]);
            exit;
        }

        // Tangani file upload
        $imagePath = null; // null = tidak ada update
        if (!empty($_FILES['imageFile']['name']) && $_FILES['imageFile']['error'] === 0) {
            $ext = pathinfo($_FILES['imageFile']['name'], PATHINFO_EXTENSION);
            $imagePath = "uploads/" . uniqid() . "." . $ext;
            move_uploaded_file($_FILES['imageFile']['tmp_name'], $uploadDir . basename($imagePath));
        } elseif (!empty($_POST['image'] ?? $data['image'] ?? '')) {
            $imagePath = trim($_POST['image'] ?? $data['image']);
        }

        if ($method === 'POST') {
            $stmt = $conn->prepare("INSERT INTO menu_items (name, description, price, image, category_id, created_at, updated_at)
                                    VALUES (?, ?, ?, ?, ?, NOW(), NOW())");
            $stmt->bind_param("ssdsi", $name, $description, $price, $imagePath, $category_id);
            $msg = "Menu berhasil ditambahkan";
        } else {
            if ($id <= 0) {
                echo json_encode(["success" => false, "error" => "ID tidak valid"]);
                exit;
            }

            // Update query: update image hanya jika ada file/URL baru
            if ($imagePath !== null) {
                $stmt = $conn->prepare("UPDATE menu_items SET name=?, description=?, price=?, image=?, category_id=?, updated_at=NOW() WHERE id=?");
                $stmt->bind_param("ssdsii", $name, $description, $price, $imagePath, $category_id, $id);
            } else {
                $stmt = $conn->prepare("UPDATE menu_items SET name=?, description=?, price=?, category_id=?, updated_at=NOW() WHERE id=?");
                $stmt->bind_param("ssdii", $name, $description, $price, $category_id, $id);
            }
            $msg = "Menu berhasil diupdate";
        }

        if ($stmt->execute()) {
            echo json_encode(["success" => true, "message" => $msg]);
        } else {
            echo json_encode(["success" => false, "error" => $stmt->error]);
        }
        $stmt->close();
        break;

    case 'DELETE':
        $data = json_decode(file_get_contents("php://input"), true);
        $id = intval($data['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(["success" => false, "error" => "ID tidak valid"]);
            exit;
        }
        $stmt = $conn->prepare("DELETE FROM menu_items WHERE id=?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            echo json_encode(["success" => true, "message" => "Menu berhasil dihapus"]);
        } else {
            echo json_encode(["success" => false, "error" => $stmt->error]);
        }
        $stmt->close();
        break;

    default:
        http_response_code(405);
        echo json_encode(["success" => false, "error" => "Method tidak diizinkan"]);
}

$conn->close();
