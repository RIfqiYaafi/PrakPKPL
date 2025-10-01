<?php
// Mulai session
session_start();

// Konfigurasi database
$servername = "localhost";
$username = "root"; // Ganti sesuai dengan username database Anda
$password = ""; // Ganti sesuai dengan password database Anda
$dbname = "coffeeshopp"; // Ganti sesuai dengan nama database Anda

// Koneksi ke database
$conn = new mysqli($servername, $username, $password, $dbname);

// Periksa koneksi
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Periksa apakah pengguna sudah login
if (!isset($_SESSION['user_id'])) {
    echo json_encode(["error" => "User not logged in."]);
    exit;
}

// Ambil user_id dari session
$userId = $_SESSION['user_id'];

// Ambil data dari request
$data = json_decode(file_get_contents("php://input"), true);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cartItems = $data['cartItems']; // Data keranjang

    if (!empty($cartItems)) {
        foreach ($cartItems as $item) {
            $totalPrice = $item['price'] * $item['quantity']; // Hitung total harga per item

            // Debugging: Log data
            file_put_contents("query_log.txt", "UserID: $userId, TotalPrice: $totalPrice\n", FILE_APPEND);

            $stmt = $conn->prepare("INSERT INTO orders (users_id, harga, created_at, updated_at) VALUES (?, ?, NOW(), NOW())");
            $stmt->bind_param("id", $userId, $totalPrice);
            $stmt->execute();
        }

        echo json_encode(["message" => "Order placed successfully."]);
    } else {
        echo json_encode(["error" => "Cart is empty."]);
    }
} else {
    echo json_encode(["error" => "Invalid request method."]);
}

// Tutup koneksi
$conn->close();
?>
