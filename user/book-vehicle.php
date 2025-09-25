<?php
require_once '../includes/config.php';
require_once '../includes/logger.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header('Location: ../login.php');
    exit();
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vehicle_id = (int) ($_POST['vehicle_id'] ?? 0);
    $date_from = trim($_POST['date_from'] ?? '');
    $date_to = trim($_POST['date_to'] ?? '');

    if ($vehicle_id <= 0)
        $errors[] = "Please select a vehicle.";
    if (!$date_from)
        $errors[] = "Start date/time is required.";
    if (!$date_to)
        $errors[] = "End date/time is required.";
    if ($date_from && $date_to && strtotime($date_to) <= strtotime($date_from)) {
        $errors[] = "End date/time must be after start date/time.";
    }

    if (!$errors) {
        $stmt = $pdo->prepare("SELECT status_id FROM vehicles WHERE id = ?");
        $stmt->execute([$vehicle_id]);
        $status_id = $stmt->fetchColumn();
        if (!$status_id || $status_id != 1) {
            $errors[] = "Vehicle is not available for booking.";
        }
    }

    if (!$errors) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE vehicle_id = ? AND status_id IN (1,2) AND (date_from < ? AND date_to > ?)");
        $stmt->execute([$vehicle_id, $date_to, $date_from]);
        $count = $stmt->fetchColumn();
        if ($count > 0) {
            $errors[] = "Vehicle is already booked for the selected time range.";
        }
    }

    if (!$errors) {
        $stmt = $pdo->prepare("SELECT end_mileage FROM bookings WHERE vehicle_id = ? AND status_id = 4 ORDER BY date_to DESC LIMIT 1");
        $stmt->execute([$vehicle_id]);
        $lastEndMileage = $stmt->fetchColumn();

        $stmt = $pdo->prepare("INSERT INTO bookings (user_id, vehicle_id, date_from, date_to, status_id, start_mileage) VALUES (?, ?, ?, ?, 1, ?)");
        $stmt->execute([$_SESSION['user_id'], $vehicle_id, $date_from, $date_to, $lastEndMileage]);

        logActivity($_SESSION['user_id'], "Submitted booking request for vehicle_id $vehicle_id from $date_from to $date_to");

        $success = "Booking request submitted successfully and awaiting approval.";
    }
}

$vehicles = $pdo->query("SELECT * FROM vehicles WHERE status_id = 1")->fetchAll();

include '../includes/header.php';
?>

<div class="booking-page-container">

    <form method="POST" action="book-vehicle.php" class="form-card">

        <h2>Book a Vehicle</h2>

        <?php if ($success): ?>
            <div class="msg success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <?php if ($errors): ?>
            <div class="errors">
                <ul>
                    <?php foreach ($errors as $err): ?>
                        <li><?= htmlspecialchars($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <label for="vehicle_id">Select Vehicle</label>
        <select name="vehicle_id" id="vehicle_id" required>
            <option value="">-- Select Vehicle --</option>
            <?php foreach ($vehicles as $v): ?>
                <option value="<?= $v['id'] ?>" <?= (isset($_POST['vehicle_id']) && $_POST['vehicle_id'] == $v['id']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($v['vehicle_name']) ?> (<?= htmlspecialchars($v['registration_number']) ?>)
                </option>
            <?php endforeach; ?>
        </select>

        <label for="date_from">Start Date & Time</label>
        <input type="datetime-local" name="date_from" id="date_from" value="<?= $_POST['date_from'] ?? '' ?>" required />

        <label for="date_to">End Date & Time</label>
        <input type="datetime-local" name="date_to" id="date_to" value="<?= $_POST['date_to'] ?? '' ?>" required />

        <button type="submit" class="btn-primary">Submit Booking Request</button>
    </form>

    <aside class="booking-info-panel">
        <h3>SafeTrac Vehicle Booking</h3>
        <p>This system is for staff to book company vehicles for authorized work-related duties.</p>
        <p><strong>Please Note:</strong></p>
        <ul>
            <li>Vehicles are for official company business only.</li>
            <li>Booking requests are subject to approval.</li>
            <li>Adhere to safe driving and vehicle care policies.</li>
            <li>Report incidents or maintenance issues immediately.</li>
            <li>Return vehicles on time and in good condition.</li>
        </ul>
        <p>Thank you for helping us maintain and manage our fleet effectively.</p>
    </aside>

</div>

<style>
.booking-page-container {
    display: flex;
    flex-wrap: wrap;
    gap: 2rem;
    max-width: 900px;
    margin: 1.5rem auto 3rem;
}

.form-card {
    flex: 1 1 480px;
    padding: 1.5rem 2rem;
    border-radius: 18px;
    box-shadow: 0 2px 12px rgba(0,0,0,0.1);
    font-family: Arial, sans-serif;
}

.form-card h2 {
    margin-bottom: 1rem;
}

label {
    display: block;
    margin-bottom: 0.5rem;
    font-weight: 600;
}

input[type="datetime-local"],
select {
    width: 100%;
    padding: 0.7rem 1rem;
    border-radius: 12px;
    border: 2px solid #1e40af;
    outline: none;
    margin-bottom: 1rem;
    font-weight: 600;
    color: #1e40af;
}

input[type="datetime-local"]:focus,
select:focus {
    border-color: #253a64;
}

.btn-primary {
    padding: 1rem 2rem;
    width: 100%;
    font-weight: 900;
    font-size: 1.1rem;
    color: #fff;
    background-color: #1e40af;
    border: none;
    border-radius: 18px;
    cursor: pointer;
}

.btn-primary:hover,
.btn-primary:focus {
    background-color: #253a64;
    outline: none;
}

.msg.success {
    background: #dcfce7;
    color: #166534;
    border-radius: 8px;
    padding: 1rem 1.2rem;
    margin-bottom: 1rem;
    text-align: center;
    border: 1px solid #4ade80;
}

.errors {
    background: #fdecea;
    color: #b91c1c;
    border-radius: 8px;
    padding: 1rem 1.2rem;
    margin-bottom: 1rem;
    border: 1px solid #f87171;
}

.errors ul {
    margin: 0;
    padding-left: 1.2rem;
}

.booking-info-panel {
    flex: 0 1 320px;
    background-color: #f0f4ff;
    border-radius: 18px;
    padding: 1.5rem 2rem;
    font-family: Arial, sans-serif;
    color: #1e40af;
    font-weight: 600;
    box-shadow: 0 2px 10px rgba(30,64,175,0.15);
}

.booking-info-panel h3 {
    font-weight: 900;
    margin-bottom: 0.75rem;
}

.booking-info-panel ul {
    margin-top: 0;
    padding-left: 1.2rem;
    line-height: 1.5;
}

.booking-info-panel ul li {
    margin-bottom: 0.5rem;
}
</style>

<?php include '../includes/footer.php'; ?>
