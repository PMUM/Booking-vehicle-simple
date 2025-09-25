<?php
require_once '../includes/config.php';
require_once '../includes/logger.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Fetch KPI data
$vehicleCount = $pdo->query("SELECT COUNT(*) FROM vehicles")->fetchColumn();
$pendingBookings = $pdo->query("SELECT COUNT(*) FROM bookings WHERE status_id = 1")->fetchColumn();
$approvedBookings = $pdo->query("SELECT COUNT(*) FROM bookings WHERE status_id = 2")->fetchColumn();
$usersCount = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();

$vehicles = $pdo->query("SELECT id, vehicle_name FROM vehicles ORDER BY vehicle_name")->fetchAll();

include '../includes/header.php';
?>

<main class="container dashboard-container">

    <h1 class="page-title">Admin Dashboard</h1>

    <!-- KPI Section -->
    <section class="kpi-grid">
        <article class="kpi-card">
            <div class="kpi-icon">🚗</div>
            <div class="kpi-info">
                <span class="kpi-value"><?= htmlspecialchars($vehicleCount) ?></span>
                <span class="kpi-label">Total Vehicles</span>
                <a href="vehicles.php" class="btn-link">Manage</a>
            </div>
        </article>

        <article class="kpi-card">
            <div class="kpi-icon">⏳</div>
            <div class="kpi-info">
                <span class="kpi-value"><?= htmlspecialchars($pendingBookings) ?></span>
                <span class="kpi-label">Pending Bookings</span>
                <a href="bookings.php?filter=pending" class="btn-link">View</a>
            </div>
        </article>

        <article class="kpi-card">
            <div class="kpi-icon">✅</div>
            <div class="kpi-info">
                <span class="kpi-value"><?= htmlspecialchars($approvedBookings) ?></span>
                <span class="kpi-label">Approved Bookings</span>
                <a href="bookings.php?filter=approved" class="btn-link">View</a>
            </div>
        </article>

        <article class="kpi-card">
            <div class="kpi-icon">👥</div>
            <div class="kpi-info">
                <span class="kpi-value"><?= htmlspecialchars($usersCount) ?></span>
                <span class="kpi-label">Registered Users</span>
                <a href="users.php" class="btn-link">Manage</a>
            </div>
        </article>
    </section>

    <!-- Lower Layout: Activity log + Quick actions -->
    <section class="dashboard-body">
        <article class="activity-log">
            <h2>Recent Activity Log</h2>
            <?php
            try {
                $logsStmt = $pdo->query("SELECT a.activity_description, u.username, a.activity_time 
                                         FROM activity_logs a
                                         JOIN users u ON a.user_id = u.id
                                         ORDER BY a.activity_time DESC LIMIT 5");
                $logs = $logsStmt->fetchAll();
            } catch (PDOException $e) {
                $logs = [];
            }
            ?>
            <div class="table-container table-wrap">
                <table class="table-primary" aria-label="Recent Activity Log">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Activity</th>
                            <th>Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($logs): ?>
                            <?php foreach ($logs as $log): ?>
                                <tr data-username="<?= htmlspecialchars($log['username']) ?>">
                                    <td contenteditable="true" class="editable-username"><?= htmlspecialchars($log['username']) ?></td>
                                    <td><?= htmlspecialchars($log['activity_description']) ?></td>
                                    <td><?= date('Y-m-d H:i:s', strtotime($log['activity_time'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="3" class="no-data">No recent activities found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </article>

        <article class="future-panels">
            <section class="actions-panel">
                <h2>Quick Actions</h2>
                <p class="helper-text">Log trip mileage immediately and access reports in one click.</p>
                <div class="actions-stack">
                    <a href="add_mileage.php" class="btn-cta">Add Mileage</a>
                    <a href="mileage_report.php" class="btn-cta btn-ghost">Mileage Report</a>
                </div>
            </section>
        </article>
    </section>

    <!-- Vehicle Live Tracking Section -->
    <section>
        <h2>Vehicle Live Tracking</h2>

        <label for="track_vehicle_id">Select Vehicle to Track:</label>
        <select id="track_vehicle_id" style="min-width: 200px; margin-bottom: 1rem;">
            <option value="">-- Select Vehicle --</option>
            <?php foreach ($vehicles as $vehicle): ?>
                <option value="<?= htmlspecialchars($vehicle['id']) ?>"><?= htmlspecialchars($vehicle['vehicle_name']) ?></option>
            <?php endforeach; ?>
        </select>

        <div id="tracking_info" style="font-family: monospace; margin-bottom: 2rem; max-width: 400px;">
            No vehicle selected.
        </div>
    </section>
</main>

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.getElementById('track_vehicle_id').addEventListener('change', function () {
        const vehicleId = this.value;
        const infoDiv = document.getElementById('tracking_info');

        if (!vehicleId) {
            infoDiv.textContent = "No vehicle selected.";
            return;
        }

        infoDiv.textContent = "Loading tracking data...";

        fetch(`api/uffizio_tracking.php?vehicle_id=${encodeURIComponent(vehicleId)}`)
            .then(res => res.json())
            .then(data => {
                if (!data.success) {
                    infoDiv.textContent = "Error: " + (data.error || "Unknown error");
                    return;
                }
                const d = data.data;

                if (!d || Object.keys(d).length === 0) {
                    infoDiv.textContent = "No tracking data available for this vehicle.";
                    return;
                }

                const outputHtml = `
                    <strong>Last Known Location</strong><br>
                    Latitude: ${d.latitude || 'N/A'}<br>
                    Longitude: ${d.longitude || 'N/A'}<br>
                    Time: ${d.timestamp || 'N/A'}<br>
                    Speed: ${d.speed ? d.speed + ' km/h' : 'N/A'}<br>
                    Heading: ${d.heading || 'N/A'}<br>
                    ${d.address ? 'Address: ' + d.address + '<br>' : ''}
                `;
                infoDiv.innerHTML = outputHtml;
            })
            .catch(err => {
                infoDiv.textContent = "Network or server error during tracking fetch.";
            });
    });

    // Optional: your existing activity log inline editing JS here as well if needed
});
</script>

<style>
/* Compact styling for dashboard */
.container.dashboard-container {
    max-width: 1100px;
    margin: 1.5rem auto 3rem;
    padding: 0 1rem;
    font-family: Arial, sans-serif;
}

.page-title {
    font-size: 2rem;
    font-weight: 900;
    color: #1e40af;
    text-align: center;
    margin-bottom: 1.5rem;
}

.kpi-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(210px,1fr));
    gap: 1.3rem;
    margin-bottom: 2rem;
}

.kpi-card {
    background: #f0f4ff;
    padding: 1rem;
    border-radius: 12px;
    display: flex;
    align-items: center;
    gap: 1rem;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}

.kpi-icon {
    font-size: 2.2rem;
}

.kpi-info {
    flex-grow: 1;
}

.kpi-value {
    font-size: 1.8rem;
    font-weight: 900;
    color: #1e40af;
}

.kpi-label {
    font-weight: 600;
    color: #3b82f6;
}

.btn-link {
    font-weight: 700;
    color: #1e40af;
    text-decoration: none;
    font-size: 0.9rem;
}

.btn-link:hover, .btn-link:focus {
    text-decoration: underline;
}

.dashboard-body {
    display: flex;
    flex-wrap: wrap;
    gap: 1.5rem;
}

.activity-log {
    flex: 1 1 640px;
    background: #fff;
    border-radius: 14px;
    padding: 1rem;
    box-shadow: 0 2px 8px rgba(0,0,0,0.12);
    font-size: 0.9rem;
}

.table-container.table-wrap {
    overflow-x: auto;
    max-height: 280px;
}

.table-primary {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    border-radius: 12px;
    box-shadow: 0 2px 12px rgba(0,0,0,0.1);
    table-layout: fixed;
}

.table-primary th,
.table-primary td {
    padding: 0.6rem 0.8rem;
    text-align: center;
    vertical-align: middle;
    overflow: hidden;
    white-space: nowrap;
    text-overflow: ellipsis;
    font-weight: 600;
    color: #1e40af;
}

.table-primary tbody tr:nth-child(even) {
    background-color: #f0f4ff;
}

.table-primary td.editable-username {
    cursor: text;
    background-color: #fff;
}

.table-primary td.editable-username:focus {
    outline: 2px solid #2563eb;
    background-color: #eff6ff;
}

.future-panels {
    flex: 0 1 280px;
    background: #fff;
    padding: 1rem 1.5rem;
    border-radius: 14px;
    box-shadow: 0 2px 6px rgba(0,0,0,0.15);
    font-size: 0.95rem;
}

.actions-panel h2 {
    margin-top: 0;
    margin-bottom: 0.8rem;
    font-weight: 900;
    color: #1e40af;
}

.helper-text {
    margin-bottom: 1.5rem;
    font-weight: 600;
    color: #3b82f6;
}

.actions-stack {
    display: flex;
    flex-direction: column;
    gap: 0.8rem;
}

.btn-cta {
    padding: 0.75rem;
    font-weight: 900;
    color: #fff;
    background-color: #1e40af;
    border-radius: 12px;
    text-decoration: none;
    text-align: center;
}

.btn-ghost {
    background: none;
    color: #1e40af;
    border: 2px solid #1e40af;
}

.btn-cta:hover, .btn-ghost:hover {
    background-color: #2563eb;
    color: #fff;
}

.no-data {
    text-align: center;
    color: #93c5fd;
    font-weight: 600;
    font-style: italic;
}

section h2 {
    color: #1e40af;
    font-weight: 700;
    margin-bottom: 0.8rem;
}

#track_vehicle_id {
    padding: 0.3em 0.6em;
    font-size: 1rem;
    border-radius: 5px;
    border: 1px solid #ccc;
}

#tracking_info {
    background: #f9fafb;
    border: 1px solid #d1d5db;
    border-radius: 6px;
    padding: 1rem;
    max-width: 400px;
}
</style>

<?php include '../includes/footer.php'; ?>
