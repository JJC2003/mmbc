<?php
session_start();
include "db.php";

if (!isset($_SESSION['initiated'])) {
    session_regenerate_id(true);
    $_SESSION['initiated'] = true;
}

function generate_csrf_token()
{
    if (empty($_SESSION['csrf_token']))
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}

function verify_csrf_token($token)
{
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

if (!isset($_SESSION['id']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

$messages = ['errors' => [], 'success' => ''];

function sanitize($data)
{
    return htmlspecialchars(strip_tags(trim($data)));
}
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    header("Content-Type: application/json");

    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $messages['errors'][] = "Invalid CSRF token.";
        echo json_encode($messages);
        exit();
    }

    if (isset($_POST['add']) && in_array($_POST['role'], ['admin', 'user'])) {
        $email = filter_var($_POST['email'], FILTER_VALIDATE_EMAIL);
        $password = $_POST['password'];
        $role = $_POST['role'];
        $status = $_POST['status'] ?? 'Normal';


        if (!$email) $messages['errors'][] = "Invalid email format.";
        if (empty($password)) $messages['errors'][] = "Password cannot be empty.";

        if (empty($messages['errors'])) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (email, password, role, status) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $email, $hashed_password, $role, $status);

            if ($stmt->execute())
                $messages['success'] = ucfirst($role) . " added successfully.";
            else
                $messages['errors'][] = "Failed to add " . $role . ".";
        }

        echo json_encode($messages);
        exit();
    }

    if (isset($_POST['update']) && isset($_POST['id'])) {
        $id = intval($_POST['id']);
        $email = filter_var($_POST['email'], FILTER_VALIDATE_EMAIL);
        $role = $_POST['role'];
        $password = $_POST['password'] ?? '';

        if (!$email) $messages['errors'][] = "Invalid email format.";

        if (empty($messages['errors'])) {
            $status = $_POST['status'] ?? 'Normal';

            if (!empty($password)) {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE users SET email=?, password=?, role=?, status=? WHERE id=?");
                $stmt->bind_param("ssssi", $email, $hashed_password, $role, $status, $id);
            } else {
                $stmt = $conn->prepare("UPDATE users SET email=?, role=?, status=? WHERE id=?");
                $stmt->bind_param("sssi", $email, $role, $status, $id);
            }


            if ($stmt->execute())
                $messages['success'] = ucfirst($role) . " updated successfully.";
            else
                $messages['errors'][] = "Failed to update " . $role . ".";
        }

        echo json_encode($messages);
        exit();
    }

    if (isset($_POST['add_schedule'])) {
        $result = $conn->query("SELECT MAX(CAST(bus_id AS UNSIGNED)) as maxBusID FROM bus");
        $row = $result->fetch_assoc();
        $nextBusID = $row['maxBusID'] ? intval($row['maxBusID']) + 1 : 1;
        $destination = sanitize($_POST['destination']);
        $timedeparture = $_POST['timedeparture'];
        $bus_number = sanitize($_POST['bus_number']);
        $driver_name = sanitize($_POST['driver_name']);
        $capacity = filter_var($_POST['capacity'], FILTER_VALIDATE_INT);
        $price = filter_var($_POST['price'], FILTER_VALIDATE_INT);
        $status = $_POST['status'] ?? 'scheduled';

        if (
            !$destination || !$timedeparture || !$bus_number || !$driver_name ||
            !$capacity || $capacity < 1 || $price === false || $price < 1
        ) {
            $messages['errors'][] = "Please fill all fields correctly for bus schedule including seat price.";
        } else {
            $stmt = $conn->prepare("INSERT INTO bus (bus_id, destination, timedeparture, bus_number, driver_name, capacity, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("issssis", $nextBusID, $destination, $timedeparture, $bus_number, $driver_name, $capacity, $status);

            if ($stmt->execute()) {
                $seat_stmt = $conn->prepare("INSERT INTO seats (bus_id, seat_number, price) VALUES (?, ?, ?)");
                for ($i = 1; $i <= $capacity; $i++) {
                    $seat_stmt->bind_param("iii", $nextBusID, $i, $price);
                    $seat_stmt->execute();
                }
                $messages['success'] = "Bus schedule added successfully with seats.";
            } else {
                $messages['errors'][] = "Failed to add bus schedule.";
            }
        }

        echo json_encode($messages);
        exit();
    }

    if (isset($_POST['update_schedule']) && isset($_POST['id'])) {
        $id = intval($_POST['id']);
        $destination = sanitize($_POST['destination']);
        $timedeparture = $_POST['timedeparture'];
        $bus_number = sanitize($_POST['bus_number']);
        $driver_name = sanitize($_POST['driver_name']);
        $capacity = filter_var($_POST['capacity'], FILTER_VALIDATE_INT);
        $price = filter_var($_POST['price'], FILTER_VALIDATE_INT);
        $status = $_POST['status'] ?? 'scheduled';

        if (
            !$destination || !$timedeparture || !$bus_number || !$driver_name ||
            !$capacity || $capacity < 1 || $price === false || $price < 1
        ) {
            $messages['errors'][] = "Please fill all fields correctly for bus schedule including seat price.";
        } else {
            $stmt = $conn->prepare("UPDATE bus SET destination=?, timedeparture=?, bus_number=?, driver_name=?, capacity=?, status=? WHERE bus_id=?");
            $stmt->bind_param("ssssisi", $destination, $timedeparture, $bus_number, $driver_name, $capacity, $status, $id);

            if ($stmt->execute()) {
                $seat_update = $conn->prepare("UPDATE seats SET price=? WHERE bus_id=?");
                $seat_update->bind_param("ii", $price, $id);
                $seat_update->execute();
                $messages['success'] = "Bus schedule updated successfully.";
            } else {
                $messages['errors'][] = "Failed to update bus schedule.";
            }
        }

        echo json_encode($messages);
        exit();
    }
}

if (isset($_GET['delete_schedule'])) {
    header("Content-Type: application/json");
    $id = intval($_GET['delete_schedule']);
    $stmt = $conn->prepare("DELETE FROM bus WHERE bus_id=?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        $conn->query("DELETE FROM seats WHERE bus_id=$id");
        echo json_encode(["success" => "Bus schedule deleted successfully."]);
    } else {
        echo json_encode(["errors" => ["Failed to delete bus schedule."]]);
    }
    exit();
}

if (isset($_GET['delete'])) {
    header("Content-Type: application/json");
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM users WHERE id=?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute())
        echo json_encode(["success" => "User deleted successfully."]);
    else
        echo json_encode(["errors" => ["Failed to delete user."]]);

    exit();
}

if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    header("Location: index.php");
    exit();
}

$usersResult = $conn->query("SELECT * FROM users WHERE role = 'user'");
$adminsResult = $conn->query("SELECT * FROM users WHERE role = 'admin'");
$schedulesResult = $conn->query("
    SELECT 
        b.*, 
        (b.capacity - COUNT(CASE WHEN s.status = 'booked' THEN 1 END)) AS available_capacity
    FROM bus b
    LEFT JOIN seats s ON b.bus_id = s.bus_id
    GROUP BY b.bus_id
    ORDER BY b.timedeparture DESC
");


$csrf_token = generate_csrf_token();
?>
  <!DOCTYPE html>
<html lang="en">    

<head>
    <meta charset="UTF-8" />
    <title>Admin Dashboard</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            background: #b1bfd4ff;
        }

        .sidebar {
            height: 100vh;
            width: 220px;
            position: fixed;
            top: 0;
            left: 0;
            background: #1d3557;
            padding-top: 20px;
            color: white;
        }

        .sidebar h2 {
            text-align: center;
            margin-bottom: 30px;
        }

        .sidebar a {
            display: block;
            padding: 12px 20px;
            text-decoration: none;
            color: white;
            cursor: pointer;
            transition: background 0.1s;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #457b9d;
        }

        .main {
            margin-left: 240px;
            padding: 20px;
            transition: opacity 0.4s ease-in-out;
        }

        .hidden {
            display: none;
        }

        h1 {
            text-align: center;
            color: darkblue;
            font-size: 40px;
            margin-bottom: 20px;
        }

        h2 {
            margin-top: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }

        th,
        td {
            border: 1px solid #ccc;
            padding: 10px;
            text-align: center;
        }

        th {
            background: #333;
            color: white;
        }

        button {
            padding: 6px 12px;
            background: #0077b6;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }

        button:hover {
            background: #023e8a;
        }

        .logout {
            position: absolute;
            bottom: 25px;
            width: 100%;
            text-align: center;
        }

        .logout a {
            padding: 10px 15px;
            background: #e63946;
            color: white;
            border-radius: 5px;
        }

        form.add-form {
            margin-bottom: 20px;
            padding: 15px;
            background: #c6d3daff;
            border: 1px solid #ccc;
            border-radius: 8px;
        }

        form.add-form input,
        form.add-form select {
            margin: 5px;
            padding: 8px;
            width: 150px;
        }

        .message {
            padding: 10px;
            margin-bottom: 10px;
            border-radius: 5px;
            position: fixed;
            top: 10px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 9999;
        }

        .error {
            background-color: #f8d7da;
            color: #842029;
            border: 1px solid #f5c2c7;
        }

        .success {
            background-color: #d1e7dd;
            color: #0f5132;
            border: 1px solid #badbcc;
        }
    </style>
</head>

<body>
    <div class="sidebar">
        <h2>Admin Menu</h2>
        <a class="nav-link active" data-target="dashboard">Dashboard</a>
        <a class="nav-link" data-target="bus_schedule">Bus Schedule</a>
        <a class="nav-link" data-target="admins">Admins</a>
        <a class="nav-link" data-target="users">Users</a>
        <div class="logout">
            <a href="?logout=true">Logout</a>
        </div>
    </div>
    <div class="main">
        <div id="bus_schedule" class="content-section hidden">
            <h2>🚌 Bus Schedule</h2>

            <form id="addScheduleForm" class="add-form" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                <input type="text" name="destination" placeholder="Destination" required>
                <input type="datetime-local" name="timedeparture" required>
                <input type="text" name="bus_number" placeholder="Bus Number" required>
                <input type="text" name="driver_name" placeholder="Driver Name" required>
                <input type="number" name="capacity" placeholder="Capacity" required min="1">
                <input type="number" name="price" placeholder="Seat Price" required min="1" step="1">
                <button type="submit">➕ Add Schedule</button>
            </form>

            <table>
                <tr>
                    <th>Bus ID</th>
                    <th>Destination</th>
                    <th>Departure Time</th>
                    <th>Bus Number</th>
                    <th>Driver Name</th>
                    <th>Capacity</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>

                <?php while ($row = $schedulesResult->fetch_assoc()): ?>
                    <tr>
                        <form class="updateScheduleForm" autocomplete="off">
                            <td>
                                <?= htmlentities($row['bus_id']); ?>
                                <input type="hidden" name="id" value="<?= intval($row['bus_id']); ?>">
                            </td>
                            <td><input type="text" name="destination" value="<?= htmlentities($row['destination']); ?>"></td>
                            <td><input type="datetime-local" name="timedeparture"
                                    value="<?= date('Y-m-d\TH:i', strtotime($row['timedeparture'])); ?>"></td>
                            <td><input type="text" name="bus_number" value="<?= htmlentities($row['bus_number']); ?>"></td>
                            <td><input type="text" name="driver_name" value="<?= htmlentities($row['driver_name']); ?>"></td>
                            <td><input type="number" name="capacity" value="<?= intval($row['capacity']); ?>" min="1"></td>
                            <td>
                                <select name="status">
                                    <option value="scheduled" <?= ($row['status'] == 'scheduled' ? 'selected' : '') ?>>Scheduled</option>
                                    <option value="departing" <?= ($row['status'] == 'departing' ? 'selected' : '') ?>>Departing</option>
                                    <option value="completed" <?= ($row['status'] == 'completed' ? 'selected' : '') ?>>Completed</option>
                                    <option value="cancelled" <?= ($row['status'] == 'cancelled' ? 'selected' : '') ?>>Cancelled</option>
                                </select>
                            </td>
                            <td>
                                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                <input type="number" name="price"
                                    value="<?= intval($row['capacity'] > 0 ? $row['bus_id'] : 1); ?>" hidden>
                                <button type="submit">Update</button>
                                <a href="#" onclick="deleteItem(<?= intval($row['bus_id']); ?>,'schedule');return false;">Delete</a>
                            </td>
                        </form>
                    </tr>
                <?php endwhile; ?>
            </table>
        </div>
        <div id="dashboard" class="content-section">
            <h1>📊 Dashboard</h1>

            <?php
            $total_users = $conn->query("SELECT COUNT(*) AS count FROM users WHERE role='user'")->fetch_assoc()['count'] ?? 0;
            $total_admins = $conn->query("SELECT COUNT(*) AS count FROM users WHERE role='admin'")->fetch_assoc()['count'] ?? 0;
            $total_buses = $conn->query("SELECT COUNT(*) AS count FROM bus")->fetch_assoc()['count'] ?? 0;
            $total_transactions = $conn->query("SELECT COUNT(*) AS count FROM transactions")->fetch_assoc()['count'] ?? 0;

            $bookings_by_date = [];
            $result = $conn->query("SELECT DATE(created_at) as date, COUNT(*) as total FROM transactions GROUP BY DATE(created_at) ORDER BY date ASC");
            while ($row = $result->fetch_assoc()) {
                $bookings_by_date[$row['date']] = $row['total'];
            }

            $payments = [];
            $result = $conn->query("SELECT payment_method, COUNT(*) as total FROM transactions GROUP BY payment_method");
            while ($row = $result->fetch_assoc()) {
                $payments[$row['payment_method']] = $row['total'];
            }
            ?>

            <div
                style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:20px;margin:30px 0;">
                <div
                    style="background:#fff;padding:20px;border-radius:10px;box-shadow:0 2px 6px rgba(0,0,0,0.1);text-align:center;">
                    <h2 style="color:#1d3557;">👥 Users</h2>
                    <p style="font-size:24px;color:#0077b6;"><?= $total_users ?></p>
                </div>
                <div
                    style="background:#fff;padding:20px;border-radius:10px;box-shadow:0 2px 6px rgba(0,0,0,0.1);text-align:center;">
                    <h2 style="color:#1d3557;">🛡️ Admins</h2>
                    <p style="font-size:24px;color:#0077b6;"><?= $total_admins ?></p>
                </div>
                <div
                    style="background:#fff;padding:20px;border-radius:10px;box-shadow:0 2px 6px rgba(0,0,0,0.1);text-align:center;">
                    <h2 style="color:#1d3557;">🚌 Buses</h2>
                    <p style="font-size:24px;color:#0077b6;"><?= $total_buses ?></p>
                </div>
                <div
                    style="background:#fff;padding:20px;border-radius:10px;box-shadow:0 2px 6px rgba(0,0,0,0.1);text-align:center;">
                    <h2 style="color:#1d3557;">💳 Transactions</h2>
                    <p style="font-size:24px;color:#0077b6;"><?= $total_transactions ?></p>
                </div>
            </div>

            <canvas id="barChart" height="100"></canvas>
            <canvas id="lineChart" height="100" style="margin-top:40px;"></canvas>
            <canvas id="pieChart" height="100" style="margin-top:40px;"></canvas>

            <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
            <script>
                const barChart = new Chart(document.getElementById('barChart'), {
                    type: 'bar',
                    data: {
                        labels: ['Users', 'Admins', 'Buses', 'Transactions'],
                        datasets: [{
                            label: 'System Overview',
                            data: [<?= $total_users ?>, <?= $total_admins ?>, <?= $total_buses ?>, <?= $total_transactions ?>],
                            backgroundColor: ['#457b9d', '#1d3557', '#f4b41a', '#e63946']
                        }]
                    },
                    options: {
                        plugins: {
                            title: {
                                display: true,
                                text: 'Overall Record Summary'
                            }
                        },
                        scales: { y: { beginAtZero: true } }
                    }
                });

                const lineChart = new Chart(document.getElementById('lineChart'), {
                    type: 'line',
                    data: {
                        labels: <?= json_encode(array_keys($bookings_by_date)) ?>,
                        datasets: [{
                            label: 'Bookings per Day',
                            data: <?= json_encode(array_values($bookings_by_date)) ?>,
                            borderColor: '#0077b6',
                            backgroundColor: 'rgba(64,124,214,0.2)',
                            tension: 0.3,
                            fill: true
                        }]
                    },
                    options: {
                        plugins: {
                            title: {
                                display: true,
                                text: 'Bookings Trend (Daily)'
                            }
                        },
                        scales: { y: { beginAtZero: true } }
                    }
                });

                const pieChart = new Chart(document.getElementById('pieChart'), {
                    type: 'pie',
                    data: {
                        labels: <?= json_encode(array_keys($payments)) ?>,
                        datasets: [{
                            label: 'Payment Methods',
                            data: <?= json_encode(array_values($payments)) ?>,
                            backgroundColor: ['#1d3557', '#457b9d', '#f4b41a', '#e63946', '#2a9d8f']
                        }]
                    },
                    options: {
                        plugins: {
                            title: {
                                display: true,
                                text: 'Payment Methods Distribution'
                            }
                        }
                    }
                });
            </script>
        </div>

        <div id="admins" class="content-section hidden">
            <h2>🛡️ Admins</h2>
            <form id="addAdminForm" class="add-form" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                <input type="email" name="email" placeholder="Admin Email" required>
                <input type="password" name="password" placeholder="Password" required>
                <input type="hidden" name="role" value="admin">
                <button type="submit">➕ Add Admin</button>
            </form>

            <table>
                <tr>
                    <th>ID</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Actions</th>
                </tr>
                <?php while ($row = $adminsResult->fetch_assoc()): ?>
                    <tr>
                        <form class="updateAdminForm" autocomplete="off">
                            <td><?= intval($row['id']); ?>
                                <input type="hidden" name="id" value="<?= intval($row['id']); ?>">
                            </td>
                            <td><input type="email" name="email" value="<?= htmlentities($row['email']); ?>"></td>
                            <td><?= ucfirst($row['role']); ?>
                                <input type="hidden" name="role" value="<?= htmlentities($row['role']); ?>">
                            </td>
                            <td>
                                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                <button type="submit">Update</button>
                                <a href="#" onclick="deleteItem(<?= intval($row['id']); ?>,'user');return false;">Delete</a>
                            </td>
                        </form>
                    </tr>
                <?php endwhile; ?>
            </table>
        </div>

        <div id="users" class="content-section hidden">
            <h2>👤 Users</h2>
            <table>
                <tr>
                    <th>ID</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
                <?php while ($row = $usersResult->fetch_assoc()): ?>
                    <tr>
                        <form class="updateUserForm" autocomplete="off">
                        <td><?= intval($row['id']); ?>
                            <input type="hidden" name="id" value="<?= intval($row['id']); ?>">
                        </td>
                        <td><input type="email" name="email" value="<?= htmlentities($row['email']); ?>"></td>
                        <td><?= ucfirst(htmlentities($row['role'])); ?>
                            <input type="hidden" name="role" value="<?= htmlentities($row['role']); ?>">
                        </td>
                        <td>
                            <select name="status">
                                <option value="Normal" <?= $row['status'] == 'Normal' ? 'selected' : '' ?>>Normal</option>
                                <option value="Student" <?= $row['status'] == 'Student' ? 'selected' : '' ?>>Student</option>
                                <option value="Senior Citizen" <?= $row['status'] == 'Senior Citizen' ? 'selected' : '' ?>>Senior Citizen</option>
                                <option value="PWD" <?= $row['status'] == 'PWD' ? 'selected' : '' ?>>PWD</option>
                            </select>
                        </td>
                        <td>
                            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                            <button type="submit">Update</button>
                            <a href="#" onclick="deleteItem(<?= intval($row['id']); ?>, 'user'); return false;">Delete</a>
                        </td>
                    </form>
                    </tr>
                <?php endwhile; ?>
            </table>
        </div>

      </div>
    <script>
        const navLinks = document.querySelectorAll(".nav-link");
        const sections = document.querySelectorAll(".content-section");
        const main = document.querySelector(".main");

        navLinks.forEach(link => {
            link.addEventListener("click", () => {
                navLinks.forEach(l => l.classList.remove("active"));
                link.classList.add("active");
                main.style.opacity = 0;
                setTimeout(() => {
                    sections.forEach(sec => sec.classList.add("hidden"));
                    document.getElementById(link.getAttribute("data-target")).classList.remove("hidden");
                    main.style.opacity = 1;
                }, 200);
            });
        });

        function showMessage(text, type = 'success') {
            const div = document.createElement('div');
            div.className = `message ${type}`;
            div.textContent = text;
            document.body.appendChild(div);
            setTimeout(() => div.remove(), 3000);
        }
        function ajaxForm(form, actionName) {
            form.addEventListener("submit", function (e) {
                e.preventDefault();
                const formData = new FormData(this);
                formData.append(actionName, true);
            
                fetch("", { method: "POST", body: formData })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            showMessage(data.success, 'success');
                            refreshCurrentSection();
                        } else if (data.errors && data.errors.length > 0) {
                            showMessage(data.errors.join("\n"), 'error');
                        }
                    })
                    .catch(err => console.error(err));
            });
        }


        ajaxForm(document.getElementById('addScheduleForm'), 'add_schedule');
        document.querySelectorAll('.updateScheduleForm').forEach(f => ajaxForm(f, 'update_schedule'));
        ajaxForm(document.getElementById('addAdminForm'), 'add');
        document.querySelectorAll('.updateAdminForm').forEach(f => ajaxForm(f, 'update'));

        function deleteItem(id, type) {
            if (!confirm("Are you sure you want to delete?")) return;
            let url = type === 'user' ? '?delete=' + id : '?delete_schedule=' + id;
            fetch(url)
                .then(res => res.json())
                .then(data => {
                    showMessage(data.success || data.errors.join(', '));
                    refreshCurrentSection();
                });
        }

        document.querySelectorAll('.updateUserForm').forEach(f => ajaxForm(f, 'update'));
        function refreshCurrentSection() {
    const activeSection = document.querySelector(".nav-link.active").getAttribute("data-target");
    fetch(window.location.href)
        .then(res => res.text())
        .then(html => {
            const parser = new DOMParser();
            const newDoc = parser.parseFromString(html, "text/html");
            const newSection = newDoc.getElementById(activeSection);
            const oldSection = document.getElementById(activeSection);
            if (newSection && oldSection) {
                oldSection.innerHTML = newSection.innerHTML;
                if (activeSection === "bus_schedule") {
                    ajaxForm(document.getElementById('addScheduleForm'), 'add_schedule');
                    document.querySelectorAll('.updateScheduleForm').forEach(f => ajaxForm(f, 'update_schedule'));
                } else if (activeSection === "admins") {
                    ajaxForm(document.getElementById('addAdminForm'), 'add');
                    document.querySelectorAll('.updateAdminForm').forEach(f => ajaxForm(f, 'update'));
                } else if (activeSection === "users") {
                    document.querySelectorAll('.updateUserForm').forEach(f => ajaxForm(f, 'update'));
                }
            }
        });
}


    </script>

</body>
</html>
