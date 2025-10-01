<?php
header('Content-Type: application/json');

// Konfigurasi database
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "coffeeshopp";

// Koneksi ke database
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    echo json_encode(["success" => false, "message" => "Connection failed: " . $conn->connect_error]);
    exit;
}

// =====================
// POST: Tambah menu baru
// =====================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);

    if (!empty($data['name']) && !empty($data['price']) && !empty($data['category_id'])) {
        $stmt = $conn->prepare(
            "INSERT INTO menu_items (name, description, price, image, category_id, created_at, updated_at) 
             VALUES (?, ?, ?, ?, ?, NOW(), NOW())"
        );
        $stmt->bind_param(
            "ssdsi",
            $data['name'],
            $data['description'],
            $data['price'],
            $data['image'],
            $data['category_id']
        );

        if ($stmt->execute()) {
            echo json_encode(["success" => true, "message" => "Menu item added successfully"]);
        } else {
            echo json_encode(["success" => false, "message" => "Error: " . $stmt->error]);
        }
        $stmt->close();
    } else {
        echo json_encode(["success" => false, "message" => "Missing required fields"]);
    }

    $conn->close();
    exit;
}

// =====================
// GET: Ambil semua menu dengan nama kategori
// =====================
$sql = "SELECT m.id, m.name, m.description, m.price, m.image, c.name AS category
        FROM menu_items m
        JOIN categories c ON m.category_id = c.id
        ORDER BY m.category_id, m.id";

$result = $conn->query($sql);

$menu_data = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $menu_data[] = $row;
    }
}

echo json_encode(["success" => true, "data" => $menu_data]);
$conn->close();
?>