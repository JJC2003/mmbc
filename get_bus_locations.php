<?php
session_start();
header('Content-Type: application/json');
include "db.php";

if (!isset($_SESSION['id'])) {
    echo json_encode(["error" => "User not logged in"]);
    exit();
}

$user_id = $_SESSION['id'];
$search = isset($_GET['search']) ? trim($_GET['search']) : "";

$query = "
    SELECT 
        b.bus_id,
        b.bus_number,
        b.destination,
        b.latitude,
        b.longitude,
        b.status,
        b.speed,
        b.driver_name,
        b.timedeparture
    FROM bus AS b
    INNER JOIN bookings AS bk ON b.bus_id = bk.bus_id
    WHERE bk.user_id = ?
";

if (!empty($search)) {
    $query .= " AND (b.bus_number LIKE ? OR b.destination LIKE ?)";
}

$stmt = $conn->prepare($query);

if (!empty($search)) {
    $searchTerm = "%$search%";
    $stmt->bind_param("iss", $user_id, $searchTerm, $searchTerm);
} else {
    $stmt->bind_param("i", $user_id);
}

$stmt->execute();
$result = $stmt->get_result();

$buses = [];
while ($row = $result->fetch_assoc()) {
    if (!empty($row['latitude']) && !empty($row['longitude'])) {
        $buses[] = [
            'bus_id' => $row['bus_id'],
            'bus_number' => $row['bus_number'],
            'destination' => $row['destination'],
            'latitude' => floatval($row['latitude']),
            'longitude' => floatval($row['longitude']),
            'status' => $row['status'],
            'speed' => floatval($row['speed']),
            'driver_name' => $row['driver_name'],
            'timedeparture' => $row['timedeparture']
        ];
    }
}

echo json_encode($buses, JSON_PRETTY_PRINT);
?>
