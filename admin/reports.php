<?php
require_once '../includes/config.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Handle CSV export request
if (isset($_GET['export']) && $_GET['export'] == 'csv') {
    $filter_vehicle = $_GET['vehicle_id'] ?? '';
    $filter_user = $_GET['user_id'] ?? '';
    $filter_status = $_GET['status_id'] ?? '';
    $filter_from = $_GET['date_from'] ?? '';
    $filter_to = $_GET['date_to'] ?? '';

    // Build WHERE clause with filters
    $where = " WHERE 1=1 ";
    $params = [];

    if ($filter_vehicle) {
        $where .= " AND b.vehicle_id = ? ";
        $params[] = $filter_vehicle;
    }
    if ($filter_user) {
        $where .= " AND b.user_id = ? ";
        $params[] = $filter_user;
    }
    if ($filter_status) {
        $where .= " AND b.status_id = ? ";
        $params[] = $filter_status;
    }
    if ($filter_from) {
        $where .= " AND b.date_from >= ? ";
        $params[] = $filter_from;
    }
    if ($filter_to) {
        $where .= " AND b.date_to <= ? ";
        $params[] = $filter_to;
    }

    $stmt = $pdo->prepare("
        SELECT b.id, u.username, v.vehicle_name, b.date_from, b.date_to, s.status_name, b.start_mileage, b.end_mileage
        FROM bookings b
        JOIN users u ON b.user_id = u.id
        JOIN vehicles v ON b.vehicle_id = v.id
        JOIN booking_statuses s ON b.status_id = s.id
        $where
        ORDER BY b.date_from DESC
    ");
    $stmt->execute($params);
    $bookings = $stmt->fetchAll();

    // CSV output headers
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment;filename="booking_report.csv"');

    $out = fopen('php://output', 'w');
    fputcsv($out, ['Booking ID', 'Username', 'Vehicle', 'Start Date', 'End Date', 'Status', 'Start Mileage', 'End Mileage']);
    foreach ($bookings as $row) {
        fputcsv($out, [
            $row['id'],
            $row['username'],
            $row['vehicle_name'],
            $row['date_from'],
            $row['date_to'],
            $row['status_name'],
            $row['start_mileage'],
            $row['end_mileage']
        ]);
    }
    fclose($out);
    exit;
}

// Fetch filters options for form
$vehicles = $pdo->query("SELECT id, vehicle_name FROM vehicles ORDER BY vehicle_name")->fetchAll();
$users = $pdo->query("SELECT id, username FROM users ORDER BY username")->fetchAll();
$statuses = $pdo->query("SELECT id, status_name FROM booking_statuses ORDER BY id")->fetchAll();

// Process filters from GET
$filter_vehicle = $_GET['vehicle_id'] ?? '';
$filter_user = $_GET['user_id'] ?? '';
$filter_status = $_GET['status_id'] ?? '';
$filter_from = $_GET['date_from'] ?? '';
$filter_to = $_GET['date_to'] ?? '';

// Build WHERE clause with filters for display
$where = " WHERE 1=1 ";
$params = [];

if ($filter_vehicle) {
    $where .= " AND b.vehicle_id = ? ";
    $params[] = $filter_vehicle;
}
if ($filter_user) {
    $where .= " AND b.user_id = ? ";
    $params[] = $filter_user;
}
if ($filter_status) {
    $where .= " AND b.status_id = ? ";
    $params[] = $filter_status;
}
if ($filter_from) {
    $where .= " AND b.date_from >= ? ";
    $params[] = $filter_from;
}
if ($filter_to) {
    $where .= " AND b.date_to <= ? ";
    $params[] = $filter_to;
}

$stmt = $pdo->prepare("
    SELECT b.id, u.username, v.vehicle_name, b.date_from, b.date_to, s.status_name, b.start_mileage, b.end_mileage
    FROM bookings b
    JOIN users u ON b.user_id = u.id
    JOIN vehicles v ON b.vehicle_id = v.id
    JOIN booking_statuses s ON b.status_id = s.id
    $where
    ORDER BY b.date_from DESC
    LIMIT 100
");
$stmt->execute($params);
$bookings = $stmt->fetchAll();

include '../includes/header.php';
?>

<h2>Booking Reports</h2>

<form method="GET" action="reports.php" class="form-card">
    <label for="vehicle_id">Filter by Vehicle:</label>
    <select name="vehicle_id" id="vehicle_id">
        <option value="">All Vehicles</option>
        <?php foreach ($vehicles as $v): ?>
            <option value="<?= $v['id'] ?>" <?= $filter_vehicle == $v['id'] ? "selected" : "" ?>><?= htmlspecialchars($v['vehicle_name']) ?></option>
        <?php endforeach; ?>
    </select>

    <label for="user_id">Filter by User:</label>
    <select name="user_id" id="user_id">
        <option value="">All Users</option>
        <?php foreach ($users as $u): ?>
            <option value="<?= $u['id'] ?>" <?= $filter_user == $u['id'] ? "selected" : "" ?>><?= htmlspecialchars($u['username']) ?></option>
        <?php endforeach; ?>
    </select>

    <label for="status_id">Filter by Status:</label>
    <select name="status_id" id="status_id">
        <option value="">All Statuses</option>
        <?php foreach ($statuses as $s): ?>
            <option value="<?= $s['id'] ?>" <?= $filter_status == $s['id'] ? "selected" : "" ?>><?= htmlspecialchars(ucfirst($s['status_name'])) ?></option>
        <?php endforeach; ?>
    </select>

    <label for="date_from">From (start date):</label>
    <input type="date" name="date_from" id="date_from" value="<?= htmlspecialchars($filter_from) ?>" />

    <label for="date_to">To (end date):</label>
    <input type="date" name="date_to" id="date_to" value="<?= htmlspecialchars($filter_to) ?>" />

    <button type="submit" class="btn-primary">Filter</button>
    <a href="reports.php?<?= http_build_query($_GET) ?>&export=csv" class="btn-secondary">Export CSV</a>
</form>

<?php if ($bookings): ?>
<table class="table-primary">
<thead>
    <tr>
        <th>ID</th>
        <th>User</th>
        <th>Vehicle</th>
        <th>Date From</th>
        <th>Date To</th>
        <th>Status</th>
        <th>Start Mileage</th>
        <th>End Mileage</th>
    </tr>
</thead>
<tbody>
    <?php foreach ($bookings as $b): ?>
        <tr>
            <td><?= $b['id'] ?></td>
            <td><?= htmlspecialchars($b['username']) ?></td>
            <td><?= htmlspecialchars($b['vehicle_name']) ?></td>
            <td><?= $b['date_from'] ?></td>
            <td><?= $b['date_to'] ?></td>
            <td><?= htmlspecialchars($b['status_name']) ?></td>
            <td><?= $b['start_mileage'] ?? '-' ?></td>
            <td><?= $b['end_mileage'] ?? '-' ?></td>
        </tr>
    <?php endforeach; ?>
</tbody>
</table>
<?php else: ?>
<p>No bookings found with current filters.</p>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
