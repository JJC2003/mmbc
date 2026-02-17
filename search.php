<?php
include "db.php";

$destination = $_POST['destination'];
$date = $_POST['travel_date'];

$query = $conn->prepare("SELECT * FROM bus WHERE destination = ? AND DATE(timedeparture) = ?");
$query->bind_param("ss", $destination, $date);
$query->execute();
$result = $query->get_result();

if ($result->num_rows === 0) {
    echo "<p style='text-align:center; margin-top:50px;'>No buses available for this route and date.</p>";
} else {
    while ($row = $result->fetch_assoc()) {
    }
}
?>
