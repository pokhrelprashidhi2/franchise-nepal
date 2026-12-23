
<?php
require_once __DIR__ . '/functions.php';

$pageTitle = $pageTitle ?? 'Franchise Nepal';
$isLoggedIn = isLoggedIn();
$currentUser = $isLoggedIn ? currentUser() : null;
$isAdmin = $isLoggedIn && (($currentUser['role'] ?? '') === 'admin');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description"
          content="Discover and explore franchise opportunities across Nepal. Find the right business opportunity with Franchise Nepal.">

    <meta name="theme-color" content="#173f35">

    <title><?= e($pageTitle) ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Manrope:wght@400;500;600;700;800&display=swap"
          rel="stylesheet">

    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">

    <style>
        .site-header {
            position: sticky;
            top: 0;
            z-index: 1000;
            width: 100%;
            background: #ffffff;
            border-bottom: 1px solid #edf0ee;
        }

        .site-header .navbar {
            min-height: 82px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
        }

        .site-header .logo {
            flex-shrink: 0;
            font-family: 'Manrope', sans-serif;
            font-size: 25px;
            font-weight: 800;
            letter-spacing: -1px;
            color: #173f35;
            text-decoration: none;
            white-space: nowrap;
        }

        .site-header .logo span {
            color: #d8a85b;
        }

        .site-header .nav-links {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 30px;
            margin-left: auto;
        }

        .site-header .nav-links a {
            color: #47534e;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            white-space: nowrap;
            transition: color .2s ease;
        }

        .site-header .nav-links a:hover {
            color: #173f35;
        }

        .site-header .nav-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 20px;
            margin-left: 35px;
            flex-shrink: 0;
        }

        .site-header .nav-login,
        .site-header .nav-dashboard {
            color: #173f35;
            font-size: 14px;
            font-weight: 700;
            text-decoration: none;
            white-space: nowrap;
        }

        .site-header .nav-login:hover,
        .site-header .nav-dashboard:hover {
            color: #d8a85b;
        }

        .site-header .nav-actions .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 132px;
            min-height: 44px;
            padding: 0 21px;
            border: 1px solid #173f35;
            border-radius: 8px;
            background: #173f35;
            color: #ffffff;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            white-space: nowrap;
            box-shadow: none;
            transition: background .2s ease, border-color .2s ease;
            cursor: pointer;
            font-family: inherit;
        }

        .site-header .nav-actions .btn:hover {
            background: #102d26;
            border-color: #102d26;
            color: #ffffff;
            transform: none;
            box-shadow: none;
        }

        .logout-form {
            display: inline-flex;
            margin: 0;
            padding: 0;
        }

        .mobile-menu-toggle {
            display: none;
            width: 42px;
            height: 42px;
            padding: 9px;
            border: 1px solid #e5ebe7;
            border-radius: 8px;
            background: #ffffff;
            cursor: pointer;
        }

        .mobile-menu-toggle span {
            display: block;
            width: 21px;
            height: 2px;
            margin: 5px auto;
            border-radius: 2px;
            background: #173f35;
            transition: .2s ease;
        }

        .mobile-menu-toggle.open span:first-child {
            transform: translateY(7px) rotate(45deg);
        }

        .mobile-menu-toggle.open span:nth-child(2) {
            opacity: 0;
        }

        .mobile-menu-toggle.open span:last-child {
            transform: translateY(-7px) rotate(-45deg);
        }

        @media (max-width: 1050px) {
            .site-header .navbar {
                gap: 15px;
            }

            .site-header .nav-links {
                gap: 18px;
            }

            .site-header .nav-actions {
                gap: 14px;
                margin-left: 12px;
            }

            .site-header .nav-actions .btn {
                min-width: 115px;
                padding: 0 15px;
            }
        }

        @media (max-width: 850px) {
            .site-header .navbar {
                min-height: 72px;
                position: relative;
                flex-wrap: wrap;
                gap: 12px;
            }

            .site-header .logo {
                font-size: 23px;
            }

            .mobile-menu-toggle {
                display: block;
                margin-left: auto;
            }

            .site-header .nav-links {
                display: none;
                order: 3;
                width: 100%;
                flex-direction: column;
                align-items: stretch;
                gap: 0;
                margin: 0;
                padding: 8px 0;
                border-top: 1px solid #edf0ee;
            }

            .site-header .nav-links.active {
                display: flex;
            }

            .site-header .nav-links a {
                display: block;
                padding: 13px 5px;
                border-bottom: 1px solid #f0f2f0;
            }

            .site-header .nav-actions {
                order: 4;
                display: flex;
                width: 100%;
                justify-content: flex-start;
                gap: 18px;
                margin: 0;
                padding: 10px 0 14px;
            }

            .site-header .nav-actions .btn {
                min-width: 125px;
                min-height: 42px;
            }
        }

        @media (max-width: 480px) {
            .site-header .nav-actions {
                gap: 14px;
            }

            .site-header .nav-actions .btn {
                min-width: 115px;
            }
        }
    </style>
</head>

<body>

<header class="site-header">
    <div class="container navbar">

        <a href="<?= e(url('index.php')) ?>"
           class="logo"
           aria-label="Franchise Nepal Home">
            Franchise<span>Nepal</span>
        </a>

        <button
            type="button"
            class="mobile-menu-toggle"
            id="menuToggle"
            aria-label="Open navigation menu"
            aria-expanded="false"
            aria-controls="mainNavigation">
            <span></span>
            <span></span>
            <span></span>
        </button>

        <nav class="nav-links" id="mainNavigation" aria-label="Main navigation">
            <a href="<?= e(url('index.php')) ?>">Home</a>
            <a href="<?= e(url('pages/explore.php')) ?>">Explore Franchises</a>
            <a href="<?= e(url('about.php')) ?>">About</a>
            <a href="<?= e(url('contact.php')) ?>">Contact</a>
        </nav>

        <div class="nav-actions">

            <?php if ($isLoggedIn): ?>

                <?php if ($isAdmin): ?>
                    <a href="<?= e(url('admin/index.php')) ?>"
                       class="nav-dashboard">
                        Admin Dashboard
                    </a>
                <?php else: ?>
                    <a href="<?= e(url('pages/dashboard.php')) ?>"
                       class="nav-dashboard">
                        My Dashboard
                    </a>
                <?php endif; ?>

                <form action="<?= e(url('logout.php')) ?>"
                      method="POST"
                      class="logout-form">
                    <?= csrfField() ?>

                    <button type="submit" class="btn btn-primary">
                        Logout
                    </button>
                </form>

            <?php else: ?>

                <a href="<?= e(url('login.php')) ?>"
                   class="nav-login">
                    Login
                </a>

                <a href="<?= e(url('register.php')) ?>"
                   class="btn btn-primary">
                    Get Started
                </a>

            <?php endif; ?>

        </div>

    </div>
</header>

<main>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const toggle = document.getElementById('menuToggle');
    const navigation = document.getElementById('mainNavigation');

    if (!toggle || !navigation) return;

    toggle.addEventListener('click', function () {
        const isOpen = navigation.classList.toggle('active');

        toggle.classList.toggle('open', isOpen);
        toggle.setAttribute('aria-expanded', String(isOpen));
        toggle.setAttribute(
            'aria-label',
            isOpen ? 'Close navigation menu' : 'Open navigation menu'
        );
    });

    navigation.querySelectorAll('a').forEach(function (link) {
        link.addEventListener('click', function () {
            navigation.classList.remove('active');
            toggle.classList.remove('open');
            toggle.setAttribute('aria-expanded', 'false');
            toggle.setAttribute('aria-label', 'Open navigation menu');
        });
    });
});
</script>
