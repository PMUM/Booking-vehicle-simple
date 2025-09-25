<?php
require_once 'includes/config.php';
session_start();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Validation
    if (!$username)
        $errors[] = "Username is required";
    if (!$full_name)
        $errors[] = "Full name is required";
    if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL))
        $errors[] = "Valid email is required";
    if (strlen($password) < 6)
        $errors[] = "Password must be at least 6 characters";
    if ($password !== $confirm_password)
        $errors[] = "Passwords do not match";

    if (!$errors) {
        // Check for existing username or email
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        if ($stmt->fetch()) {
            $errors[] = "Username or email already exists";
        } else {
            // Insert user with hashed password
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, full_name, email, password_hash, role_id) VALUES (?, ?, ?, ?, 2)");
            $stmt->execute([$username, $full_name, $email, $password_hash]);
            $_SESSION['user_id'] = $pdo->lastInsertId();
            $_SESSION['username'] = $username;
            $_SESSION['role'] = 'user';
            header("Location: user/dashboard.php");
            exit;
        }
    }
}
include 'includes/header.php';
?>

<h2>Register</h2>
<?php if ($errors): ?>
    <div class="errors">
        <ul><?php foreach ($errors as $error)
            echo "<li>" . htmlspecialchars($error) . "</li>"; ?></ul>
    </div>
<?php endif; ?>
<form method="POST" action="register.php" class="form-card">
    <label for="username">Username</label>
    <input id="username" name="username" type="text" required value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" />

    <label for="full_name">Full Name</label>
    <input id="full_name" name="full_name" type="text" required value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>" />

    <label for="email">Email</label>
    <input id="email" name="email" type="email" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" />

    <label for="password">Password (min 6 chars)</label>
    <input id="password" name="password" type="password" required />

    <label for="confirm_password">Confirm Password</label>
    <input id="confirm_password" name="confirm_password" type="password" required />

    <button type="submit" class="btn-primary">Register</button>
</form>

<p>Already have an account? <a href="login.php">Login here</a>.</p>

<?php include 'includes/footer.php'; ?>
