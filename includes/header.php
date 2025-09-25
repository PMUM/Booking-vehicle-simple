<?php
session_start();

$isLoggedIn = isset($_SESSION['user_id']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>SafeTrac Vehicle Booking System</title>
    <link rel="stylesheet" href="/safetrac-book/assets/css/style.css" />
    <style>
        /* Compact header styles */
        .site-header {
            background: #1e40af;
            color: white;
            padding: 0.5rem 1rem;
        }
        .header-container {
            max-width: 1100px;
            margin: auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .logo {
            font-weight: 900;
            font-size: 1.5rem;
            cursor: text;
            user-select: text;
            outline-offset: 2px;
        }
        .navbar {
            display: flex;
            gap: 1rem;
            font-weight: 600;
        }
        .nav-link {
            color: white;
            text-decoration: none;
            font-size: 0.9rem;
            padding: 0.25rem 0.5rem;
            border-radius: 6px;
        }
        .nav-link:hover,
        .nav-link:focus {
            background-color: #2563eb;
            outline: none;
        }
        .hamburger {
            display: none;
            flex-direction: column;
            gap: 4px;
            cursor: pointer;
            background: none;
            border: none;
        }
        .hamburger-line {
            width: 24px;
            height: 3px;
            background: white;
            border-radius: 2px;
            transition: 0.3s;
        }
        /* Responsive nav */
        @media (max-width: 768px) {
            .navbar {
                position: absolute;
                top: 60px;
                right: 0;
                background: #1e40af;
                flex-direction: column;
                width: 180px;
                display: none;
                padding: 1rem;
                border-radius: 0 0 0 8px;
            }
            .navbar.active {
                display: flex;
            }
            .hamburger {
                display: flex;
            }
        }
    </style>
</head>
<body>
<header class="site-header">
    <div class="header-container container">
        <div class="logo" id="logo" contenteditable="true" aria-label="Edit logo text" tabindex="0">SafeTrac</div>

        <?php if ($isLoggedIn): ?>
            <nav class="navbar" role="navigation" aria-label="Main navigation">
                <a href="index.php" class="nav-link">Home</a>
                <a href="profile.php" class="nav-link">My Profile</a>
                <a href="logout.php" class="nav-link">Logout</a>
            </nav>

            <button class="hamburger" aria-label="Toggle navigation" aria-expanded="false" aria-controls="navbarMenu">
                <span class="hamburger-line"></span>
                <span class="hamburger-line"></span>
                <span class="hamburger-line"></span>
            </button>
        <?php endif; ?>
    </div>
</header>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const hamburger = document.querySelector('.hamburger');
    const nav = document.querySelector('.navbar');
    if (hamburger && nav) {
        hamburger.addEventListener('click', () => {
            const expanded = hamburger.getAttribute('aria-expanded') === 'true' || false;
            hamburger.setAttribute('aria-expanded', !expanded);
            nav.classList.toggle('active');
        });
    }

    const logo = document.getElementById('logo');
    if (logo) {
        logo.addEventListener('blur', () => {
            const newLogo = logo.textContent.trim();
            if (!newLogo) {
                alert('Logo text cannot be empty.');
                logo.textContent = 'SafeTrac';
                return;
            }
            fetch('update_logo.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ logo_text: newLogo })
            })
            .then(response => response.json())
            .then(data => {
                if (!data.success) {
                    alert('Failed to update logo: ' + data.error);
                    logo.textContent = 'SafeTrac'; // revert on failure
                }
            })
            .catch(() => alert('Network error while saving logo text.'));
        });
    }
});
</script>
