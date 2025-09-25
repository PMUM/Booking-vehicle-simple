<?php
require_once '../includes/config.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header('Location: ../login.php');
    exit();
}

function userFriendlyStatus($status_name)
{
    $map = [
        'Pending' => 'Pending Approval',
        'Approved' => 'Approved',
        'Rejected' => 'Rejected',
    ];
    return $map[$status_name] ?? $status_name;
}

$stmt = $pdo->prepare("SELECT b.id, v.vehicle_name, b.date_from, b.date_to, s.status_name
                       FROM bookings b 
                       JOIN vehicles v ON b.vehicle_id = v.id
                       JOIN booking_statuses s ON b.status_id = s.id
                       WHERE b.user_id = ? AND b.date_to >= NOW()
                       ORDER BY b.date_from ASC");
$stmt->execute([$_SESSION['user_id']]);
$bookings = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="welcome-container">
  <h2>Hello, <?= htmlspecialchars($_SESSION['username']) ?>!</h2>
  <p class="welcome-note">
    Did you know? Our solutions offer clients the necessary <strong>security reinforcement</strong> for their fleet and products,
    allowing them to remain <em>secure and productive</em> in their working environment.
  </p>
</div>

<div class="dashboard-cards">
    <div class="card">
        <h3>Book a Vehicle</h3>
        <a href="book-vehicle.php" class="btn-primary">New Booking</a>
    </div>
    <div class="card">
        <h3>My Bookings</h3>
        <a href="my-bookings.php" class="btn-primary">View Bookings</a>
    </div>
    <div class="card">
        <h3>Profile</h3>
        <a href="profile.php" class="btn-primary">Edit Profile</a>
    </div>
</div>

<h3>Upcoming Bookings</h3>
<?php if ($bookings): ?>
<table class="table-primary">
<thead>
    <tr>
        <th>Vehicle</th>
        <th>From</th>
        <th>To</th>
        <th>Status</th>
    </tr>
</thead>
<tbody>
    <?php foreach ($bookings as $b): ?>
    <tr>
        <td><?= htmlspecialchars($b['vehicle_name']) ?></td>
        <td><?= date('Y-m-d H:i', strtotime($b['date_from'])) ?></td>
        <td><?= date('Y-m-d H:i', strtotime($b['date_to'])) ?></td>
        <td><?= htmlspecialchars(userFriendlyStatus($b['status_name'])) ?></td>
    </tr>
    <?php endforeach; ?>
</tbody>
</table>
<?php else: ?>
    <p>No upcoming bookings found.</p>
<?php endif; ?>

<style>
.welcome-container {
    max-width: 700px;
    margin: 2rem auto 3rem;
    padding: 1.5rem 2rem;
    background: #e0efff;
    border-radius: 16px;
    box-shadow: 0 3px 10px rgba(30, 64, 175, 0.2);
    text-align: center;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}

.welcome-container h2 {
    font-weight: 900;
    font-size: 2rem;
    color: #1e40af;
    margin-bottom: 0.8rem;
}

.welcome-note {
    font-weight: 600;
    font-size: 1.1rem;
    color: #2563eb;
    line-height: 1.5;
    max-width: 500px;
    margin: 0 auto;
}

.dashboard-cards {
    display: flex;
    gap: 1.8rem;
    margin-bottom: 1.8rem;
    flex-wrap: wrap;
}

.card {
    flex: 1 1 240px;
    background: #f0f4ff;
    border-radius: 18px;
    padding: 1.4rem 1.6rem;
    box-shadow: 0 2px 10px rgba(30,64,175,0.15);
    font-weight: 600;
    color: #1e40af;
    text-align: center;
}

.card h3 {
    margin-top: 0;
    margin-bottom: 1rem;
    font-weight: 900;
}

.card a.btn-primary {
    display: inline-block;
    padding: 0.6rem 1.3rem;
    background-color: #1e40af;
    color: white;
    font-weight: 700;
    border-radius: 12px;
    text-decoration: none;
    transition: background-color 0.3s ease;
}

.card a.btn-primary:hover {
    background-color: #253a64;
}

.table-primary {
    width: 100%;
    border-collapse: collapse;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.table-primary th,
.table-primary td {
    padding: 0.65rem 1rem;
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
</style>

<?php include '../includes/footer.php'; ?>
