<?php
require_once '../includes/config.php';
require_once '../includes/logger.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$adminId = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT username, full_name, email FROM users WHERE id = ?");
$stmt->execute([$adminId]);
$user = $stmt->fetch();

include '../includes/header.php';
?>

<h2>Admin Profile</h2>

<div id="msg" class="msg-container"></div>

<form id="profile-form" class="form-card">
    <label>Username (cannot change)</label>
    <input type="text" disabled value="<?= htmlspecialchars($user['username']) ?>" />

    <label for="full_name">Full Name</label>
    <input id="full_name" name="full_name" type="text" required value="<?= htmlspecialchars($user['full_name']) ?>" />

    <label for="email">Email</label>
    <input id="email" name="email" type="email" required value="<?= htmlspecialchars($user['email']) ?>" />

    <button type="submit" class="btn-primary">Update Profile</button>
</form>

<script>
document.getElementById('profile-form').addEventListener('submit', function(e) {
    e.preventDefault();
    const msgDiv = document.getElementById('msg');
    msgDiv.textContent = '';
    msgDiv.className = 'msg-container';

    const fullName = this.full_name.value.trim();
    const email = this.email.value.trim();

    if (!fullName) {
        msgDiv.textContent = 'Full Name is required.';
        msgDiv.classList.add('msg-error');
        return;
    }
    if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        msgDiv.textContent = 'Valid email is required.';
        msgDiv.classList.add('msg-error');
        return;
    }

    fetch('update_profile_admin_ajax.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({ full_name: fullName, email: email })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            msgDiv.textContent = data.message || 'Profile updated successfully.';
            msgDiv.classList.add('msg-success');
        } else {
            msgDiv.textContent = data.error || 'Update failed.';
            msgDiv.classList.add('msg-error');
        }
    })
    .catch(() => {
        msgDiv.textContent = 'Network error. Please try again.';
        msgDiv.classList.add('msg-error');
    });
});
</script>

<style>
.form-card {
    max-width: 420px;
    margin: 1.5rem auto 3rem;
    padding: 1.5rem 2rem;
    border-radius: 16px;
    box-shadow: 0 3px 14px rgba(30,64,175,0.15);
    font-family: Arial, sans-serif;
}
label {
    font-weight: 600;
    margin-bottom: 0.4rem;
    display: block;
}
input[type="text"],
input[type="email"] {
    width: 100%;
    padding: 0.6rem 1rem;
    border-radius: 12px;
    border: 2px solid #1e40af;
    margin-bottom: 1.4rem;
    font-weight: 600;
    color: #1e40af;
    outline: none;
    box-sizing: border-box;
}
input[type="text"]:disabled {
    background-color: #e0efff;
    color: #4b5563;
}
input[type="text"]:focus,
input[type="email"]:focus {
    border-color: #2563eb;
}
button.btn-primary {
    width: 100%;
    background-color: #1e40af;
    color: white;
    font-weight: 900;
    padding: 1rem;
    border-radius: 18px;
    border: none;
    font-size: 1.1rem;
    cursor: pointer;
    transition: background-color 0.3s ease;
}
button.btn-primary:hover,
button.btn-primary:focus {
    background-color: #253a64;
    outline: none;
}
.msg-container {
    max-width: 420px;
    margin: 1rem auto 0;
    font-weight: 700;
    text-align: center;
    border-radius: 12px;
    padding: 0.8rem 1rem;
    display: none;
}
.msg-success {
    display: block;
    color: #166534;
    background-color: #dcfce7;
    border: 1px solid #4ade80;
}
.msg-error {
    display: block;
    color: #b91c1c;
    background-color: #fdecea;
    border: 1px solid #f87171;
}
</style>

<?php include '../includes/footer.php'; ?>
