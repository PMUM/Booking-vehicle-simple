<?php
require_once '../includes/config.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Fetch mileage entries with vehicle names
$query = "
    SELECT m.id, v.vehicle_name, m.trip_date, m.start_mileage, m.end_mileage, m.notes 
    FROM mileage_report m 
    JOIN vehicles v ON m.vehicle_id = v.id 
    ORDER BY m.trip_date DESC, m.id DESC
";
$stmt = $pdo->query($query);
$mileageEntries = $stmt->fetchAll();

include '../includes/header.php';
?>

<main class="container">
    <h1 class="page-title">Mileage Report</h1>

    <?php if (!$mileageEntries): ?>
        <p class="no-data" style="text-align: center; margin-top: 2rem;">No mileage data available.</p>
    <?php else: ?>
        <div class="table-container" style="overflow-x:auto; margin-top: 2rem;">
            <table class="table-primary" aria-label="Mileage report table">
                <thead>
                    <tr>
                        <th>Vehicle</th>
                        <th>Trip Date</th>
                        <th>Start Mileage (km)</th>
                        <th>End Mileage (km)</th>
                        <th>Distance Travelled (km)</th>
                        <th>Notes</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($mileageEntries as $entry): ?>
                        <tr>
                            <td><?= htmlspecialchars($entry['vehicle_name']) ?></td>
                            <td><?= htmlspecialchars($entry['trip_date']) ?></td>
                            <td><?= htmlspecialchars($entry['start_mileage']) ?></td>
                            <td><?= htmlspecialchars($entry['end_mileage']) ?></td>
                            <td><?= number_format($entry['end_mileage'] - $entry['start_mileage'], 2) ?></td>
                            <td><?= htmlspecialchars($entry['notes']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <section style="margin-top: 2rem;">
        <a href="add_mileage.php" class="btn-secondary">Add New Mileage Entry</a>
    </section>
</main>

<?php include '../includes/footer.php'; ?>
