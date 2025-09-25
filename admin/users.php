<?php
require_once '../includes/config.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$msg = '';
if (isset($_GET['delete'])) {
    $del_id = (int) $_GET['delete'];
    if ($del_id === $_SESSION['user_id']) {
        $msg = "You cannot delete your own user account.";
    } else {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id=? AND id != ?");
        $stmt->execute([$del_id, $_SESSION['user_id']]);
        $msg = "User deleted.";
    }
}

$query = "SELECT u.id, u.username, u.full_name, u.email, r.role_name 
          FROM users u 
          JOIN roles r ON u.role_id = r.id 
          ORDER BY u.id DESC";
$users = $pdo->query($query)->fetchAll();

include '../includes/header.php';
?>

<main class="container user-management">
    <h2 class="page-title">Manage Users</h2>

    <?php if ($msg): ?>
        <div class="msg success"><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>

    <div class="table-wrap">
        <table class="table-primary">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Username</th>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                <tr>
                    <td><?= $u['id'] ?></td>
                    <td><?= htmlspecialchars($u['username']) ?></td>
                    <td><?= htmlspecialchars($u['full_name']) ?></td>
                    <td><?= htmlspecialchars($u['email']) ?></td>
                    <td><?= htmlspecialchars($u['role_name']) ?></td>
                    <td>
                        <?php if ($u['id'] !== $_SESSION['user_id']): ?>
                        <a href="users.php?delete=<?= $u['id'] ?>" class="btn-danger" onclick="return confirm('Delete this user?')">Delete</a>
                        <?php else: ?>
                        (You)
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</main>

<style>
.container.user-management {
    max-width: 1100px;
    width: 95%;
    margin: 2rem auto 4rem;
    padding: 0 1.5rem;
    font-family: Arial, sans-serif;
    box-sizing: border-box;
}

.page-title {
    font-size: 2.25rem;
    font-weight: 900;
    padding-top: 2.5rem;
    color: #1e40af;
    text-align: center;
    margin-bottom: 1.75rem;
    word-break: break-word;
}

.msg.success {
    max-width: 600px;
    margin: 0 auto 1.5rem;
    padding: 1rem 1.25rem;
    background: #dcfce7;
    border: 1px solid #4ade80;
    color: #166534;
    border-radius: 10px;
    text-align: center;
}

.table-wrap {
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
}

.table-primary {
    table-layout: fixed;
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.15);
    font-size: 1rem;
    background: #fff;
}

.table-primary thead {
    background-color: #1e40af;
    color: white;
}

.table-primary th,
.table-primary td {
    padding: 1rem 1.25rem;
    vertical-align: middle;
    text-align: center;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    word-break: break-word;
}

.table-primary th {
    font-weight: 700;
    font-size: 1.1rem;
}

.table-primary tbody tr:nth-child(odd) {
    background-color: #f0f4ff;
}

.table-primary tbody tr:nth-child(even) {
    background-color: #ffffff;
}

.table-primary a {
    font-weight: 600;
    text-decoration: underline;
    color: #1e40af;
    cursor: pointer;
}

.table-primary a:hover {
    color: #2563eb;
}

.table-primary th:nth-child(1),
.table-primary td:nth-child(1) { width: 6%; }   /* ID */
.table-primary th:nth-child(2),
.table-primary td:nth-child(2) { width: 15%; }  /* Username */
.table-primary th:nth-child(3),
.table-primary td:nth-child(3) { width: 25%; }  /* Full Name */
.table-primary th:nth-child(4),
.table-primary td:nth-child(4) { width: 30%; }  /* Email */
.table-primary th:nth-child(5),
.table-primary td:nth-child(5) { width: 14%; }  /* Role */
.table-primary th:nth-child(6),
.table-primary td:nth-child(6) { width: 10%; }  /* Actions */

@media (max-width: 768px) {
    .container.user-management {
        width: 95%;
        padding: 0 1rem;
    }
    .table-primary th,
    .table-primary td {
        white-space: normal;
        font-size: 0.9rem;
        padding: 0.75rem 1rem;
    }
}
</style>

<?php include '../includes/footer.php'; ?>
