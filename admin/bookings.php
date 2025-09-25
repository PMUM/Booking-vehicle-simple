<?php
require_once '../includes/config.php';
require_once '../includes/logger.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$errors = [];
$msg = '';

$filter = $_GET['filter'] ?? '';

$whereClause = '';
switch ($filter) {
    case 'pending':
        $whereClause = ' WHERE b.status_id = 1 ';
        break;
    case 'approved':
        $whereClause = ' WHERE b.status_id = 2 ';
        break;
    case 'completed':
        $whereClause = ' WHERE b.status_id = 4 ';
        break;
    default:
        $whereClause = '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bookingId = (int) ($_POST['booking_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($bookingId && in_array($action, ['approve', 'reject'])) {
        $stmt = $pdo->prepare("SELECT * FROM bookings WHERE id=?");
        $stmt->execute([$bookingId]);
        $booking = $stmt->fetch();

        if ($booking) {
            if ($action === 'approve') {
                $pdo->prepare("UPDATE bookings SET status_id=2 WHERE id=?")->execute([$bookingId]);
                $pdo->prepare("UPDATE vehicles SET status_id=2 WHERE id=?")->execute([$booking['vehicle_id']]);

                logActivity($_SESSION['user_id'], "Approved booking_id $bookingId for vehicle_id {$booking['vehicle_id']}");

                $msg = "Booking approved.";
            } elseif ($action === 'reject') {
                $pdo->prepare("UPDATE bookings SET status_id=3 WHERE id=?")->execute([$bookingId]);

                logActivity($_SESSION['user_id'], "Rejected booking_id $bookingId for vehicle_id {$booking['vehicle_id']}");

                $msg = "Booking rejected.";
            }
        }
    }
}

$query = "
    SELECT b.*, u.username, v.vehicle_name, s.status_name 
    FROM bookings b
    JOIN users u ON b.user_id = u.id
    JOIN vehicles v ON b.vehicle_id = v.id
    JOIN booking_statuses s ON b.status_id = s.id
    $whereClause
    ORDER BY b.date_from DESC
";
$bookings = $pdo->query($query)->fetchAll();

include '../includes/header.php';
?>

<h2>Manage Bookings</h2>

<?php if ($msg): ?>
    <div class="msg success"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>

<div class="filter-links">
    <a href="bookings.php">All</a> |
    <a href="bookings.php?filter=pending">Pending</a> |
    <a href="bookings.php?filter=approved">Approved</a> |
    <a href="bookings.php?filter=completed">Completed</a>
</div>

<table class="table-primary">
<thead>
<tr>
    <th>ID</th>
    <th>User</th>
    <th>Vehicle</th>
    <th>From</th>
    <th>To</th>
    <th>Status</th>
    <th>Actions</th>
</tr>
</thead>
<tbody>
<?php foreach ($bookings as $b): ?>
<tr>
    <td><?= $b['id'] ?></td>
    <td><?= htmlspecialchars($b['username']) ?></td>
    <td><?= htmlspecialchars($b['vehicle_name']) ?></td>
    <td><?= date('Y-m-d H:i', strtotime($b['date_from'])) ?></td>
    <td><?= date('Y-m-d H:i', strtotime($b['date_to'])) ?></td>
    <td><?= htmlspecialchars($b['status_name']) ?></td>
    <td>
    <?php if ($b['status_name'] === 'pending'): ?>
        <form method="POST" action="bookings.php" style="display:inline;">
            <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
            <button type="submit" name="action" value="approve" class="btn-primary" onclick="return confirm('Approve this booking?')">Approve</button>
            <button type="submit" name="action" value="reject" class="btn-danger" onclick="return confirm('Reject this booking?')">Reject</button>
        </form>
    <?php else: ?>
        N/A
    <?php endif; ?>
    </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>

<?php include '../includes/footer.php'; ?>
