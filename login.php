<?php
require_once 'includes/config.php';
require_once 'includes/logger.php';
session_start();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$username || !$password) {
        $errors[] = "Username and password are required.";
    } else {
        $stmt = $pdo->prepare("SELECT id, username, password_hash, role_id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];

            $roleStmt = $pdo->prepare("SELECT role_name FROM roles WHERE id = ?");
            $roleStmt->execute([$user['role_id']]);
            $role = $roleStmt->fetchColumn();
            $_SESSION['role'] = $role;

            logActivity($user['id'], 'User logged in');

            if ($role === 'admin') {
                header("Location: admin/dashboard.php");
            } else {
                header("Location: user/dashboard.php");
            }
            exit;
        } else {
            $errors[] = "Invalid username or password.";
        }
    }
}

include 'includes/header.php';
?>

<main class="container">
    <div class="login-wrapper" style="display: flex; flex-wrap: wrap; justify-content: space-between; gap: 2rem; padding-top: 2rem; min-height: 80vh; align-items: center;">
        <!-- Welcome Section -->
        <section class="welcome-section" style="flex: 1; min-width: 300px; max-width: 600px;">
            <h1>Welcome to SafeTrac</h1>
            <p>Your trusted vehicle booking system for safe and efficient fleet management.</p>
            <ul>
                <li>Easy vehicle booking at your fingertips</li>
                <li>Detailed trip tracking and reporting</li>
                <li>Secure management of fleet resources</li>
            </ul>
        </section>

        <!-- Login Form Section -->
        <section class="login-form-section" style="flex: 1; min-width: 300px; max-width: 400px;">
            <div class="form-card">
                <h2>Login to Your Account</h2>

                <?php if ($errors): ?>
                    <div class="errors" role="alert" aria-live="assertive">
                        <ul>
                            <?php foreach ($errors as $error): ?>
                                <li><?= htmlspecialchars($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="POST" action="login.php" novalidate>
                    <label for="username">Username</label>
                    <input id="username" name="username" type="text" required placeholder="Enter your username" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" autofocus />

                    <label for="password">Password</label>
                    <input id="password" name="password" type="password" required placeholder="Enter your password" />

                    <button type="submit" class="btn-primary" aria-label="Login">Login</button>
                </form>

                <div class="form-footer" style="margin-top: 1rem; font-size: 0.9rem;">
                    <p>Don't have an account? <a href="register.php" class="btn-secondary-link">Register here</a></p>
                </div>
            </div>
        </section>
    </div>
</main>

<?php include 'includes/footer.php'; ?>
