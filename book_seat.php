<?php
session_start();
include "db.php";

header('Content-Type: application/json');

$user_id = $_SESSION['id'] ?? 0;
$bus_id = intval($_POST['bus_id'] ?? 0);
$seat_number = intval($_POST['seat_number'] ?? 0);
$price = floatval($_POST['price'] ?? 0); 

if (!$user_id || !$bus_id || !$seat_number || !$price) {
    echo json_encode(['success' => false, 'errors' => ['Missing required data']]);
    exit();
}

$stmt = $conn->prepare("SELECT status FROM seats WHERE bus_id=? AND seat_number=?");
$stmt->bind_param("ii", $bus_id, $seat_number);
$stmt->execute();
$res = $stmt->get_result();
$seat = $res->fetch_assoc();
$stmt->close();

if (!$seat) {
    echo json_encode(['success' => false, 'errors' => ['Seat not found']]);
    exit();
}

if ($seat['status'] === 'occupied') {
    echo json_encode(['success' => false, 'errors' => ['Seat already occupied']]);
    exit();
}

$stmt = $conn->prepare("UPDATE seats SET status='occupied' WHERE bus_id=? AND seat_number=?");
$stmt->bind_param("ii", $bus_id, $seat_number);
$stmt->execute();
$stmt->close();

$booking_date = date('Y-m-d H:i:s');
$payment_status = 'pending';
$stmt = $conn->prepare("
    INSERT INTO bookings 
    (user_id, bus_id, seat_number, price, booking_date, status, payment_status, created_at) 
    VALUES (?, ?, ?, ?, ?, 'booked', ?, NOW())
");
$stmt->bind_param("iiisss", $user_id, $bus_id, $seat_number, $price, $booking_date, $payment_status);
$stmt->execute();
$booking_id = $conn->insert_id; 
$stmt->close();

$transaction_date = date('Y-m-d H:i:s');
$transaction_status = 'pending';
$payment_method = 'cash'; 

$stmt = $conn->prepare("
    INSERT INTO transactions 
    (booking_id, user_id, amount, payment_method, payment_status, transaction_date, created_at) 
    VALUES (?, ?, ?, ?, ?, ?, NOW())
");
$stmt->bind_param("iisdss", $booking_id, $user_id, $price, $payment_method, $transaction_status, $transaction_date);
$stmt->execute();

if ($stmt->error) {
    echo json_encode([
        'success' => false, 
        'errors' => ['Transaction insert failed: ' . $stmt->error]
    ]);
    $stmt->close();
    exit();
}
$stmt->close();

echo json_encode([
    'success' => true,
    'message' => 'Seat booked successfully',
    'seat_number' => $seat_number,
    'booking_id' => $booking_id
]);
?>
