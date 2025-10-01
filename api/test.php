<?php
$conn = new mysqli("localhost", "root", "", "coffeeshopp");
if ($conn->connect_error)
    die("Koneksi gagal: " . $conn->connect_error);

$res = $conn->query("SELECT * FROM reservasi");
$data = [];
while ($row = $res->fetch_assoc())
    $data[] = $row;
echo json_encode($data);
