```php
<?php

require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Login | Franchise Nepal';

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // CSRF protection
    if (!verifyCsrf()) {
        $errors[] = 'Invalid form submission. Please refresh and try again.';
    }

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    if ($password === '') {
        $errors[] = 'Please enter your password.';
    }

    if (empty($errors)) {
        try {
            $stmt = db()->prepare(
                "SELECT id, name, email, password, role, status
                 FROM users
                 WHERE email = ?
                 LIMIT 1"
            );

            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$user || !password_verify($password, $user['password'])) {
                $errors[] = 'Invalid email or password.';
            } elseif ($user['status'] !== 'active') {
                $errors[] = 'Your account is inactive. Please contact support.';
            } else {

                // Regenerate session ID after successful login
                session_regenerate_id(true);

                $_SESSION['user_id'] = (int) $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role'] = $user['role'];

                if ($user['role'] === 'admin') {
                    redirect('admin/index.php');
                } else {
                    redirect('pages/dashboard.php');
                }
            }

        } catch (PDOException $e) {
            error_log($e->getMessage());
            $errors[] = 'Unable to log in right now. Please try again.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';

?>

<main class="auth-page">

    <section class="auth-section">
        <div class="container auth-container">

            <!-- LEFT SIDE -->
            <div class="auth-intro">

                <span class="eyebrow">WELCOME BACK</span>

                <h1>
                    Your next opportunity
                    <span>starts here.</span>
                </h1>

                <p>
                    Sign in to discover franchise opportunities,
                    save your favourites and keep track of your
                    business applications.
                </p>

                <div class="auth-benefits">

                    <div class="auth-benefit">
                        <span>01</span>
                        <p>Explore business opportunities across Nepal</p>
                    </div>

                    <div class="auth-benefit">
                        <span>02</span>
                        <p>Save franchises that interest you</p>
                    </div>

                    <div class="auth-benefit">
                        <span>03</span>
                        <p>Track your applications in one place</p>
                    </div>

                </div>

                <div class="auth-decoration">
                    <span>FRANCHISE NEPAL</span>
                    <span>Discover. Connect. Grow.</span>
                </div>

            </div>

            <!-- RIGHT SIDE -->
            <div class="auth-card">

                <div class="auth-card-heading">

                    <div class="auth-logo-mark">FN</div>

                    <span class="eyebrow">YOUR ACCOUNT</span>

                    <h2>Welcome back</h2>

                    <p>
                        Sign in to continue your journey.
                    </p>

                </div>

                <?php if (!empty($errors)): ?>
                    <div class="form-alert" role="alert">
                        <?php foreach ($errors as $error): ?>
                            <p><?= e($error) ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="<?= e(url('login.php')) ?>">

                    <?= csrfField() ?>

                    <div class="form-group">
                        <label for="email">Email Address</label>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            placeholder="name@example.com"
                            value="<?= e($email) ?>"
                            autocomplete="email"
                            required>
                    </div>

                    <div class="form-group">
                        <div class="auth-password-label">
                            <label for="password">Password</label>
                        </div>

                        <div class="auth-password-field">
                            <input
                                type="password"
                                id="password"
                                name="password"
                                placeholder="Enter your password"
                                autocomplete="current-password"
                                required>

                            <button
                                type="button"
                                class="auth-toggle-password"
                                id="togglePassword"
                                aria-label="Show password">
                                Show
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary auth-submit">
                        Sign In <span>→</span>
                    </button>

                </form>

                <div class="auth-switch">
                    Don't have an account?
                    <a href="<?= e(url('register.php')) ?>">Create an account</a>
                </div>

                <div class="auth-back">
                    <a href="<?= e(url('index.php')) ?>">← Back to homepage</a>
                </div>

            </div>

        </div>
    </section>

</main>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const password = document.getElementById('password');
    const toggle = document.getElementById('togglePassword');

    if (password && toggle) {
        toggle.addEventListener('click', function () {
            const isHidden = password.type === 'password';

            password.type = isHidden ? 'text' : 'password';
            toggle.textContent = isHidden ? 'Hide' : 'Show';

            toggle.setAttribute(
                'aria-label',
                isHidden ? 'Hide password' : 'Show password'
            );
        });
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
```