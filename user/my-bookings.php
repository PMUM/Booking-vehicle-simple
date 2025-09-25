<?php
require_once '../includes/config.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header('Location: ../login.php');
    exit();
}

$userId = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT b.*, v.vehicle_name, v.registration_number, s.status_name 
                       FROM bookings b
                       JOIN vehicles v ON b.vehicle_id = v.id
                       JOIN booking_statuses s ON b.status_id = s.id
                       WHERE b.user_id = ? ORDER BY b.date_from DESC");
$stmt->execute([$userId]);
$bookings = $stmt->fetchAll();

include '../includes/header.php';
?>

<h2>My Bookings</h2>

<?php if ($bookings): ?>
<table class="table-primary">
<thead>
<tr>
    <th>Vehicle</th>
    <th>Registration</th>
    <th>From</th>
    <th>To</th>
    <th>Status</th>
    <th>Start Mileage</th>
    <th>End Mileage</th>
    <th>Actions</th>
</tr>
</thead>
<tbody>
<?php foreach ($bookings as $b): ?>
<tr data-booking-id="<?= $b['id'] ?>">
    <td><?= htmlspecialchars($b['vehicle_name']) ?></td>
    <td><?= htmlspecialchars($b['registration_number']) ?></td>
    <td><?= date('Y-m-d H:i', strtotime($b['date_from'])) ?></td>
    <td><?= date('Y-m-d H:i', strtotime($b['date_to'])) ?></td>
    <td><?= htmlspecialchars(ucfirst($b['status_name'])) ?></td>
    <td><?= $b['start_mileage'] !== null ? $b['start_mileage'] : '-' ?></td>
    <td><?= $b['end_mileage'] !== null ? $b['end_mileage'] : '-' ?></td>
    <td>
        <?php if (strtolower($b['status_name']) === 'approved'): ?>
            <a href="end-trip.php?booking_id=<?= $b['id'] ?>" class="btn-primary">Close Trip</a>
        <?php elseif (strtolower($b['status_name']) === 'pending'): ?>
            <button class="btn-cancel" data-booking-id="<?= $b['id'] ?>">Cancel</button>
        <?php else: ?>
            N/A
        <?php endif; ?>
    </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<?php else: ?>
<p>You have no bookings yet.</p>
<?php endif; ?>

<script>
document.querySelectorAll('.btn-cancel').forEach(btn => {
    btn.addEventListener('click', () => {
        const bookingId = btn.dataset.bookingId;
        if (!confirm('Are you sure you want to cancel this booking?')) return;

        fetch('cancel_booking.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({ booking_id: bookingId })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                alert('Booking cancelled successfully.');
                // Remove row from table
                const row = btn.closest('tr');
                if (row) row.remove();
            } else {
                alert('Failed to cancel booking: ' + data.error);
            }
        })
        .catch(() => alert('Network error cancelling booking.'));
    });
});
</script>

<style>
.table-primary {
    width: 100%;
    border-collapse: collapse;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}
.table-primary th,
.table-primary td {
    padding: 0.6rem 1rem;
    text-align: center;
    font-weight: 600;
    color: #1e40af;
    border-bottom: 1px solid #dbeafe;
}
.table-primary thead {
    background-color: #1e40af;
    color: white;
}
.table-primary tbody tr:nth-child(even) {
    background-color: #f0f4ff;
}
.btn-primary,
.btn-cancel {
    padding: 0.4rem 1rem;
    border-radius: 12px;
    font-weight: 700;
    border: none;
    cursor: pointer;
    user-select: none;
    font-size: 0.9rem;
    transition: background-color 0.3s ease;
}
.btn-primary {
    background-color: #1e40af;
    color: white;
    text-decoration: none;
}
.btn-primary:hover {
    background-color: #253a64;
}
.btn-cancel {
    background-color: #f87171;
    color: white;
}
.btn-cancel:hover {
    background-color: #b91c1c;
}
</style>

<?php include '../includes/footer.php'; ?>
