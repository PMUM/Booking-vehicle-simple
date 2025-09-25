<?php
require_once '../includes/config.php';
require_once '../includes/logger.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header('Location: ../login.php');
    exit();
}

$booking_id = (int) ($_GET['booking_id'] ?? 0);
$user_id = $_SESSION['user_id'];
$errors = [];
$success = '';

$stmt = $pdo->prepare("SELECT b.*, v.vehicle_name FROM bookings b JOIN vehicles v ON b.vehicle_id = v.id WHERE b.id = ? AND b.user_id = ? AND b.status_id = 2");
$stmt->execute([$booking_id, $user_id]);
$booking = $stmt->fetch();

if (!$booking) {
    exit('Invalid booking or not found.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $end_mileage = trim($_POST['end_mileage'] ?? '');
    if ($end_mileage === '' || !ctype_digit($end_mileage)) {
        $errors[] = 'Please enter a valid end mileage (whole number).';
    } elseif ((int) $end_mileage < (int) $booking['start_mileage']) {
        $errors[] = 'End mileage cannot be less than start mileage.';
    }

    if (!$errors) {
        $pdo->beginTransaction();
        try {
            $pdo->prepare("UPDATE bookings SET end_mileage = ?, status_id = 4 WHERE id = ?")->execute([(int) $end_mileage, $booking_id]);
            $pdo->prepare("UPDATE vehicles SET status_id = 1 WHERE id = ?")->execute([$booking['vehicle_id']]);

            logActivity($user_id, "Closed trip booking_id $booking_id with end mileage $end_mileage");

            $pdo->commit();

            $success = "Trip closed successfully. Mileage recorded.";
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = "Error closing trip: " . $e->getMessage();
        }
    }
}

include '../includes/header.php';
?>

<h2>Close Trip for Booking #<?= $booking['id'] ?></h2>
<p><strong>Vehicle:</strong> <?= htmlspecialchars($booking['vehicle_name']) ?></p>
<p><strong>Start Mileage:</strong> <?= $booking['start_mileage'] !== null ? $booking['start_mileage'] : '-' ?></p>

<?php if ($success): ?>
    <div class="msg success"><?= htmlspecialchars($success) ?></div>
    <p><a href="my-bookings.php" class="btn-secondary">Back to My Bookings</a></p>
<?php else: ?>

    <?php if ($errors): ?>
        <div class="errors">
            <ul><?php foreach ($errors as $e)
                echo "<li>" . htmlspecialchars($e) . "</li>"; ?></ul>
        </div>
    <?php endif; ?>

    <form method="POST" action="" class="form-card">
        <label for="end_mileage">End Mileage</label>
        <input type="number" id="end_mileage" name="end_mileage" min="<?= $booking['start_mileage'] ?>" required value="<?= htmlspecialchars($_POST['end_mileage'] ?? '') ?>" />

        <button type="submit" class="btn-primary">Close Trip</button>
    </form>

    <p><a href="my-bookings.php" class="btn-secondary">Cancel</a></p>

<?php endif; ?>

<?php include '../includes/footer.php'; ?>
