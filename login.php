<?php
session_start();
include "db.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST["email"] ?? '');
    $password = trim($_POST["password"] ?? '');

    if (!empty($email) && !empty($password)) {
        $stmt = $conn->prepare("SELECT id, password, role FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $row = $result->fetch_assoc();

            if (password_verify($password, $row['password'])) {
                $_SESSION['id'] = $row['id'];
                $_SESSION['role'] = $row['role'];

                $stmtUser = $conn->prepare("SELECT first_name, last_name, email FROM users WHERE id = ?");
                $stmtUser->bind_param("i", $row['id']);
                $stmtUser->execute();
                $userResult = $stmtUser->get_result();
                $userRow = $userResult->fetch_assoc();
                $stmtUser->close();

                $fullName = $userRow['first_name'] . " " . $userRow['last_name'];

                if ($row['role'] === 'passenger') {
                    $checkPassenger = $conn->prepare("SELECT id FROM passenger WHERE id = ?");
                    $checkPassenger->bind_param("i", $row['id']);
                    $checkPassenger->execute();
                    $passengerResult = $checkPassenger->get_result();

                    if ($passengerResult->num_rows === 0) {
                        $insertPassenger = $conn->prepare("INSERT INTO passenger (id, name, email) VALUES (?, ?, ?)");
                        $insertPassenger->bind_param("iss", $row['id'], $fullName, $userRow['email']);
                        $insertPassenger->execute();
                        $insertPassenger->close();
                    }
                    $checkPassenger->close();
                }

                if ($row['role'] === 'admin') {
                    header("Location: admin.php");
                } else {
                    header("Location: main.php");
                }
                exit();
            } else {
                $_SESSION['error'] = "❌ Incorrect password.";
                header("Location: index.php");
                exit();
            }
        } else {
            $_SESSION['error'] = "❌ No account found with that email.";
            header("Location: index.php");
            exit();
        }
        $stmt->close();
    } else {
        $_SESSION['error'] = "⚠️ Please enter both email and password.";
        header("Location: index.php");
        exit();
    }
}
$conn->close();
?>
