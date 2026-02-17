<?php
session_start();
include "db.php";

if (!isset($_SESSION['id'])) {
    echo json_encode(["status" => "error", "message" => "User not logged in"]);
    exit();
}

$user_id = $_SESSION['id'];
$busno = $_POST['busno'] ?? '';
$seat_numbers = $_POST['seatno'] ?? '';
$price = $_POST['price'] ?? 0;

if (empty($busno) || empty($seat_numbers)) {
    echo json_encode(["status" => "error", "message" => "Invalid booking data"]);
    exit();
}

$stmt = $conn->prepare("SELECT bus_id FROM bus WHERE bus_number = ?");
$stmt->bind_param("s", $busno);
$stmt->execute();
$stmt->bind_result($bus_id);
$stmt->fetch();
$stmt->close();

if (!$bus_id) {
    echo json_encode(["status" => "error", "message" => "Bus not found"]);
    exit();
}

$seat_array = explode(',', $seat_numbers);
$booked_ids = [];

foreach ($seat_array as $seat_number) {
    $stmt = $conn->prepare("SELECT id FROM seats WHERE bus_id = ? AND seat_number = ?");
    $stmt->bind_param("ii", $bus_id, $seat_number);
    $stmt->execute();
    $stmt->bind_result($seat_id);
    $stmt->fetch();
    $stmt->close();

    if (!$seat_id) continue;

    $stmt = $conn->prepare("INSERT INTO bookings (user_id, bus_id, seat_id, seat_number, price, booking_date, status, payment_status, created_at)
                            VALUES (?, ?, ?, ?, ?, NOW(), 'pending', 'unpaid', NOW())");
    $stmt->bind_param("iiiis", $user_id, $bus_id, $seat_id, $seat_number, $price);
    $stmt->execute();
    $booking_id = $stmt->insert_id;
    $booked_ids[] = $booking_id;
    $stmt->close();

    $update = $conn->prepare("UPDATE seats SET status='occupied' WHERE id=?");
    $update->bind_param("i", $seat_id);
    $update->execute();
    $update->close();
}

echo json_encode([
    "status" => "success",
    "booked_ids" => $booked_ids
]);
