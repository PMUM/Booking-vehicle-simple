<?php
require_once '../includes/config.php';
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$action = $_POST['action'] ?? '';
$id = $_POST['vehicle_id'] ?? null;
$errors = [];

if ($action === 'add' || $action === 'update') {
    $name = trim($_POST['vehicle_name'] ?? '');
    $reg_no = trim($_POST['registration_number'] ?? '');
    $status_id = (int) ($_POST['status_id'] ?? 1);

    if (!$name)
        $errors[] = "Vehicle name is required.";
    if (!$reg_no)
        $errors[] = "Registration number is required.";

    if (!$errors) {
        if ($action === 'add') {
            $stmt = $pdo->prepare("INSERT INTO vehicles (vehicle_name, registration_number, status_id) VALUES (?, ?, ?)");
            $stmt->execute([$name, $reg_no, $status_id]);
            header("Location: vehicles.php?msg=Vehicle added");
            exit();
        } elseif ($action === 'update' && $id) {
            $stmt = $pdo->prepare("UPDATE vehicles SET vehicle_name=?, registration_number=?, status_id=? WHERE id=?");
            $stmt->execute([$name, $reg_no, $status_id, $id]);
            header("Location: vehicles.php?msg=Vehicle updated");
            exit();
        }
    }
} elseif (isset($_GET['delete'])) {
    $del_id = (int) $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM vehicles WHERE id=?");
    $stmt->execute([$del_id]);
    header("Location: vehicles.php?msg=Vehicle deleted");
    exit();
}

$stmt = $pdo->query("SELECT v.*, s.status_name FROM vehicles v JOIN vehicle_statuses s ON v.status_id = s.id ORDER BY v.id DESC");
$vehicles = $stmt->fetchAll();

$statusStmt = $pdo->query("SELECT * FROM vehicle_statuses");
$statuses = $statusStmt->fetchAll();

include '../includes/header.php';
?>

<h2>Manage Vehicles</h2>

<?php if ($errors): ?>
<div class="errors" role="alert" aria-live="assertive">
    <ul>
        <?php foreach ($errors as $e): ?>
            <li><?= htmlspecialchars($e) ?></li>
        <?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<p><strong><a href="#addVehicleForm" class="add-link">+ Add New Vehicle</a></strong></p>

<div class="table-wrap">
<table class="table-primary">
<thead>
<tr>
    <th>ID</th>
    <th>Name</th>
    <th>Registration</th>
    <th>Status</th>
    <th>Actions</th>
</tr>
</thead>
<tbody>
<?php foreach ($vehicles as $v): ?>
<tr data-vehicle-id="<?= $v['id'] ?>">
    <td><?= $v['id'] ?></td>
    <td contenteditable="true" class="editable" data-field="vehicle_name"><?= htmlspecialchars($v['vehicle_name']) ?></td>
    <td contenteditable="true" class="editable" data-field="registration_number"><?= htmlspecialchars($v['registration_number']) ?></td>
    <td><?= htmlspecialchars($v['status_name']) ?></td>
    <td>
        <a href="vehicles.php?edit=<?= $v['id'] ?>" class="btn-secondary btn-sm">Edit</a>
        <a href="vehicles.php?delete=<?= $v['id'] ?>" class="btn-danger btn-sm" onclick="return confirm('Delete this vehicle?');">Delete</a>
    </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>

<?php
$editVehicle = null;
if (isset($_GET['edit'])) {
    $edit_id = (int) $_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM vehicles WHERE id=?");
    $stmt->execute([$edit_id]);
    $editVehicle = $stmt->fetch();
}
?>

<h3 id="addVehicleForm"><?= $editVehicle ? "Edit Vehicle" : "Add Vehicle" ?></h3>

<form method="POST" action="vehicles.php" class="form-card">
    <input type="hidden" name="action" value="<?= $editVehicle ? 'update' : 'add' ?>">
    <?php if ($editVehicle): ?>
    <input type="hidden" name="vehicle_id" value="<?= $editVehicle['id'] ?>">
    <?php endif; ?>

    <label for="vehicle_name">Vehicle Name</label>
    <input id="vehicle_name" name="vehicle_name" type="text" required value="<?= $editVehicle ? htmlspecialchars($editVehicle['vehicle_name']) : '' ?>" />

    <label for="registration_number">Registration Number</label>
    <input id="registration_number" name="registration_number" type="text" required value="<?= $editVehicle ? htmlspecialchars($editVehicle['registration_number']) : '' ?>" />

    <label for="status_id">Status</label>
    <select id="status_id" name="status_id">
        <?php foreach ($statuses as $s): ?>
            <option value="<?= $s['id'] ?>" <?= $editVehicle && $editVehicle['status_id'] == $s['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($s['status_name']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <button type="submit" class="btn-primary"><?= $editVehicle ? 'Update Vehicle' : 'Add Vehicle' ?></button>
    <?php if ($editVehicle): ?>
    <a href="vehicles.php" class="btn-secondary">Cancel</a>
    <?php endif; ?>
</form>

<script>
document.querySelectorAll('td.editable').forEach(cell => {
    cell.addEventListener('blur', event => {
        const td = event.target;
        const newValue = td.textContent.trim();
        const field = td.dataset.field;
        const tr = td.closest('tr');
        const vehicleId = tr.dataset.vehicleId;

        if (!vehicleId || !field) return;

        fetch('api/update_vehicle_field.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({
                vehicle_id: vehicleId,
                field: field,
                value: newValue
            })
        }).then(response => response.json())
          .then(result => {
            if (!result.success) {
                alert('Update failed: ' + result.error);
                window.location.reload(); // revert changes by reload
            }
        }).catch(() => {
            alert('Network or server error during update.');
            window.location.reload();
        });
    });
});
</script>

<style>
/* Add compact styling for editable cells */
.table-primary td.editable {
    cursor: text;
    background-color: #fdfdfd;
}
.table-primary td.editable:focus {
    outline: 2px solid #1e40af;
    background-color: #ffffff;
}
</style>

<?php include '../includes/footer.php'; ?>
