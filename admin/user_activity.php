<?php
require_once '../includes/config.php';
require_once '../includes/logger.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$filter_user = $_GET['user_id'] ?? '';
$filter_action = $_GET['action'] ?? '';
$filter_from = $_GET['date_from'] ?? '';
$filter_to = $_GET['date_to'] ?? '';

$where = " WHERE 1=1 ";
$params = [];

if ($filter_user) {
    $where .= " AND ual.user_id = ? ";
    $params[] = $filter_user;
}

if ($filter_action) {
    $where .= " AND ual.action LIKE ? ";
    $params[] = "%" . $filter_action . "%";
}

if ($filter_from) {
    $where .= " AND ual.created_at >= ? ";
    $params[] = $filter_from . " 00:00:00";
}

if ($filter_to) {
    $where .= " AND ual.created_at <= ? ";
    $params[] = $filter_to . " 23:59:59";
}

$users = $pdo->query("SELECT id, username FROM users ORDER BY username")->fetchAll();

$stmt = $pdo->prepare("
    SELECT ual.*, u.username
    FROM user_activity_logs ual
    JOIN users u ON ual.user_id = u.id
    $where
    ORDER BY ual.created_at DESC
    LIMIT 100
");
$stmt->execute($params);
$logs = $stmt->fetchAll();

include '../includes/header.php';
?>

<main class="container user-activity-page">
    <h2 class="page-title">User Activity Logs</h2>

    <form method="GET" action="user_activity.php" class="form-card filter-form">
        <div class="form-row">
            <label for="user_id">User:</label>
            <select name="user_id" id="user_id">
                <option value="">All Users</option>
                <?php foreach ($users as $user): ?>
                    <option value="<?= $user['id'] ?>" <?= $filter_user == $user['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($user['username']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-row">
            <label for="action">Action Contains:</label>
            <input type="text" name="action" id="action" value="<?= htmlspecialchars($filter_action) ?>" placeholder="e.g. login, booking" />
        </div>

        <div class="form-row">
            <label for="date_from">From:</label>
            <input type="date" name="date_from" id="date_from" value="<?= htmlspecialchars($filter_from) ?>" />
        </div>

        <div class="form-row">
            <label for="date_to">To:</label>
            <input type="date" name="date_to" id="date_to" value="<?= htmlspecialchars($filter_to) ?>" />
        </div>

        <button type="submit" class="btn-primary filter-btn">Filter</button>
    </form>

    <?php if ($logs): ?>
    <div class="table-wrap">
        <table class="table-primary">
            <thead>
                <tr>
                    <th>User</th>
                    <th>Action</th>
                    <th>IP Address</th>
                    <th>User Agent</th>
                    <th>URL</th>
                    <th>Date/Time</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($logs as $log): ?>
                <tr>
                    <td><?= htmlspecialchars($log['username']) ?></td>
                    <td><?= htmlspecialchars($log['action']) ?></td>
                    <td><?= htmlspecialchars($log['ip_address']) ?></td>
                    <td><?= htmlspecialchars($log['user_agent']) ?></td>
                    <td><?= htmlspecialchars($log['url']) ?></td>
                    <td><?= $log['created_at'] ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
        <p class="no-logs">No logs found for the current filters.</p>
    <?php endif; ?>
</main>

<style>
.container.user-activity-page {
    max-width: 1100px;
    margin: 2rem auto 4rem;
    padding: 0 1.5rem;
    font-family: Arial, sans-serif;
}

.page-title {
    font-size: 1.8rem;
    font-weight: 900;
    color: #1e40af;
    text-align: center;
    margin-bottom: 1.5rem;
}

.form-card.filter-form {
    background: #fff;
    padding: 1.25rem 2rem;
    border-radius: 15px;
    box-shadow: var(--shadow);
    margin-bottom: 2rem;
    display: flex;
    flex-wrap: wrap;
    gap: 1rem 2rem;
    justify-content: space-between;
    align-items: flex-end;
}

.form-row {
    display: flex;
    flex-direction: column;
    flex: 1 1 200px;
}

.form-row label {
    font-weight: 600;
    margin-bottom: 0.25rem;
}

.form-row input[type="text"],
.form-row input[type="date"],
.form-row select {
    padding: 0.5rem 0.75rem;
    font-size: 1rem;
    border-radius: 12px;
    border: 2px solid var(--color-primary);
    color: var(--color-primary);
    font-weight: 600;
    outline: none;
    transition: border-color 0.3s ease;
}

.form-row input[type="text"]:focus,
.form-row input[type="date"]:focus,
.form-row select:focus {
    border-color: #253a64;
}

.btn-primary.filter-btn {
    padding: 0.7rem 1.8rem;
    font-weight: 900;
    font-size: 1rem;
    background: var(--color-primary);
    color: var(--color-white);
    border-radius: 15px;
    border: none;
    cursor: pointer;
    align-self: center;
    white-space: nowrap;
}

.btn-primary.filter-btn:hover,
.btn-primary.filter-btn:focus {
    background: #253a64;
    outline: none;
}

.table-wrap {
    overflow-x: auto;
}

.table-primary {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    border-radius: 15px;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15);
    font-size: 1rem;
    table-layout: fixed;
    background-color: #fff;
}

.table-primary thead {
    background-color: var(--color-primary);
    color: #fff;
    font-weight: 700;
}

.table-primary th,
.table-primary td {
    padding: 0.75rem 1rem;
    text-align: center;
    vertical-align: middle;  
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.table-primary tbody tr:nth-child(even) {
    background-color: #f0f4ff;
}

.no-logs {
    text-align: center;
    font-size: 1rem;
    color: var(--color-primary);
    font-weight: 600;
}
</style>

<?php include '../includes/footer.php'; ?>
