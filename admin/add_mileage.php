<?php
require_once '../includes/config.php';
require_once '../includes/logger.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vehicle_id = $_POST['vehicle_id'] ?? '';
    $trip_date = $_POST['trip_date'] ?? '';
    $start_mileage = trim($_POST['start_mileage'] ?? '');
    $end_mileage = trim($_POST['end_mileage'] ?? '');
    $notes = trim($_POST['notes'] ?? '');

    if (!$vehicle_id || !$trip_date || $start_mileage === '' || $end_mileage === '') {
        $errors[] = "Please fill in all mandatory fields.";
    } elseif (!is_numeric($start_mileage) || !is_numeric($end_mileage)) {
        $errors[] = "Mileage values must be numeric.";
    } elseif ($end_mileage < $start_mileage) {
        $errors[] = "End mileage cannot be less than start mileage.";
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("INSERT INTO mileage_report (vehicle_id, trip_date, start_mileage, end_mileage, notes) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$vehicle_id, $trip_date, $start_mileage, $end_mileage, $notes]);
        $success = "Mileage logged successfully.";
        $_POST = [];
    }
}

$vehiclesStmt = $pdo->query("SELECT id, vehicle_name FROM vehicles ORDER BY vehicle_name");
$vehicles = $vehiclesStmt->fetchAll();

include '../includes/header.php';
?>

<main class="container form-page-container">
    <h1 class="page-title">Add Mileage Entry</h1>

    <div class="form-content-wrapper">
        <section class="form-card">
            <?php if ($errors): ?>
                <div class="errors" role="alert" aria-live="assertive">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?= htmlspecialchars($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php elseif ($success): ?>
                <div class="success" role="alert" aria-live="polite"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>

            <form method="POST" action="add_mileage.php" novalidate>
                <label for="vehicle_id">Vehicle <span class="required">*</span></label>
                <select id="vehicle_id" name="vehicle_id" required>
                    <option value="">-- Select Vehicle --</option>
                    <?php foreach ($vehicles as $vehicle): ?>
                        <option value="<?= $vehicle['id'] ?>" <?= (($_POST['vehicle_id'] ?? '') == $vehicle['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($vehicle['vehicle_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label for="trip_date">Trip Date <span class="required">*</span></label>
                <input type="date" id="trip_date" name="trip_date" required value="<?= htmlspecialchars($_POST['trip_date'] ?? '') ?>" max="<?= date('Y-m-d') ?>" />

                <label for="start_mileage">Start Mileage (Km) <span class="required">*</span></label>
                <input type="number" step="0.1" id="start_mileage" name="start_mileage" required min="0" value="<?= htmlspecialchars($_POST['start_mileage'] ?? '') ?>" />

                <label for="end_mileage">End Mileage (Km) <span class="required">*</span></label>
                <input type="number" step="0.1" id="end_mileage" name="end_mileage" required min="0" value="<?= htmlspecialchars($_POST['end_mileage'] ?? '') ?>" />

                <label for="notes">Notes (Optional)</label>
                <textarea id="notes" name="notes" rows="3"><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea>

                <button type="submit" class="btn-primary">Submit Mileage</button>
            </form>
        </section>

        <!-- Right side panel -->
        <aside class="info-panel">
            <h2>Tips & Info</h2>
            <p>Keep accurate mileage records for better fuel and maintenance tracking.</p>
            <p>You can view the full mileage report anytime by clicking the button below.</p>
            <a href="mileage_report.php" class="btn-secondary">View Mileage Report</a>
        </aside>
    </div>
</main>

<style>
.container.form-page-container {
    max-width: 1100px;
    margin: 2rem auto 4rem;
    padding: 0 1.5rem;
    font-family: Arial, sans-serif;
}

.page-title {
    font-size: 2rem;
    font-weight: 900;
    color: #1e40af;
    text-align: center;
    margin-bottom: 1.5rem;
}

.form-content-wrapper {
    display: flex;
    gap: 2rem;
    justify-content: center;
    align-items: flex-start;
}

.form-card {
    background: white;
    padding: 2rem 3rem;
    border-radius: 18px;
    box-shadow: var(--shadow);
    flex: 1 1 500px;
    max-width: 600px;
}

.form-card label {
    display: block;
    margin: 1.2rem 0 0.6rem;
    font-weight: 600;
}

.form-card select,
.form-card input[type="date"],
.form-card input[type="number"],
.form-card textarea {
    width: 100%;
    padding: 0.7rem 1rem;
    font-size: 1rem;
    border-radius: 12px;
    border: 2px solid var(--color-primary);
    outline: none;
    font-weight: 600;
    color: var(--color-primary);
}

.form-card select:focus,
.form-card input[type="date"]:focus,
.form-card input[type="number"]:focus,
.form-card textarea:focus {
    border-color: #253a64;
}

.btn-primary {
    margin-top: 1.5rem;
    padding: 1rem 2.2rem;
    font-weight: 900;
    font-size: 1.2rem;
    background: var(--color-primary);
    color: var(--color-white);
    cursor: pointer;
    border-radius: 18px;
    border: none;
    display: block;
    width: 100%;
    transition: background-color 0.3s ease;
}

.btn-primary:hover,
.btn-primary:focus {
    background-color: #253a64;
    outline: none;
}

.info-panel {
    flex: 0 0 320px;
    background: var(--color-white);
    border-radius: 18px;
    box-shadow: var(--shadow);
    padding: 2rem 2.5rem;
    font-weight: 600;
    color: var(--color-primary);
}

.info-panel h2 {
    font-weight: 900;
    font-size: 1.5rem;
    margin-bottom: 1rem;
}

.info-panel p {
    margin-bottom: 1.2rem;
    line-height: 1.4;
}

.btn-secondary {
    display: inline-block;
    padding: 0.75rem 1.3rem;
    font-weight: 900;
    font-size: 1rem;
    color: var(--color-primary);
    border: 2px solid var(--color-primary);
    border-radius: 12px;
    text-decoration: none;
    cursor: pointer;
    margin-top: 0.8rem;
    transition: background-color 0.3s ease, color 0.3s ease;
}

.btn-secondary:hover,
.btn-secondary:focus {
    background-color: var(--color-primary);
    color: var(--color-white);
    outline: none;
}

.errors ul {
    list-style-type: none;
    padding-left: 0;
    color: #dc2626;
    font-weight: 600;
}

.success {
    color: #22c55e;
    font-weight: 600;
    text-align: center;
}
</style>

<?php include '../includes/footer.php'; ?>
