<?php
session_start();
include "db.php";

$busno = $_GET['busno'] ?? '';
if (!$busno) {
    echo json_encode([]);
    exit();
}

$stmt = $conn->prepare("SELECT bus_id FROM bus WHERE bus_number=?");
$stmt->bind_param("s", $busno);
$stmt->execute();
$stmt->bind_result($bus_id);
$stmt->fetch();
$stmt->close();

$occupiedSeats = [];
if ($bus_id) {
    $stmt = $conn->prepare("SELECT seat_number FROM seats WHERE bus_id=? AND status='occupied'");
    $stmt->bind_param("i", $bus_id);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $occupiedSeats[] = intval($row['seat_number']);
    }
    $stmt->close();
}

echo json_encode($occupiedSeats);
