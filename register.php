```php
<?php

require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Create Account | Franchise Nepal';

$errors = [];
$success = '';

$name = '';
$email = '';
$phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // CSRF protection
    if (!verifyCsrf()) {
        $errors[] = 'Invalid form submission. Please refresh and try again.';
    }

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Validation
    if ($name === '') {
        $errors[] = 'Please enter your full name.';
    } elseif (strlen($name) > 150) {
        $errors[] = 'Your name is too long.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    } elseif (strlen($email) > 150) {
        $errors[] = 'Email address is too long.';
    }

    if ($phone === '') {
        $errors[] = 'Please enter your phone number.';
    } elseif (strlen($phone) > 30) {
        $errors[] = 'Phone number is too long.';
    }

    if (strlen($password) < 8) {
        $errors[] = 'Password must contain at least 8 characters.';
    }

    if ($password !== $confirmPassword) {
        $errors[] = 'Passwords do not match.';
    }

    // Database registration
    if (empty($errors)) {

        try {

            $pdo = db();

            $check = $pdo->prepare(
                "SELECT id FROM users WHERE email = ? LIMIT 1"
            );

            $check->execute([$email]);

            if ($check->fetch()) {

                $errors[] = 'This email is already registered. Please log in.';

            } else {

                $hashedPassword = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $stmt = $pdo->prepare(
                    "INSERT INTO users
                    (name, email, phone, password, role, status)
                    VALUES (?, ?, ?, ?, 'user', 'active')"
                );

                $stmt->execute([
                    $name,
                    $email,
                    $phone,
                    $hashedPassword
                ]);

                $success = 'Your account has been created successfully! You can now log in.';

                $name = '';
                $email = '';
                $phone = '';
            }

        } catch (PDOException $e) {

            error_log('Registration database error: ' . $e->getMessage());

            $errors[] = 'Unable to create your account right now. Please try again.';

        } catch (Throwable $e) {

            error_log('Registration system error: ' . $e->getMessage());

            $errors[] = 'Something went wrong. Please try again.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';

?>

<section class="auth-page register-page">

    <div class="auth-container">

        <!-- LEFT SIDE -->
        <div class="auth-intro">

            <span class="auth-eyebrow">
                JOIN FRANCHISE NEPAL
            </span>

            <h1>
                Your next business opportunity starts here.
            </h1>

            <p>
                Join Franchise Nepal and discover business opportunities
                from trusted brands. Create your account and take the
                first step towards business ownership.
            </p>

            <div class="auth-benefits">

                <div class="auth-benefit">
                    <span class="benefit-icon">01</span>
                    <div>
                        <strong>Discover Opportunities</strong>
                        <p>Explore franchise brands across Nepal.</p>
                    </div>
                </div>

                <div class="auth-benefit">
                    <span class="benefit-icon">02</span>
                    <div>
                        <strong>Save Your Favourites</strong>
                        <p>Keep track of interesting opportunities.</p>
                    </div>
                </div>

                <div class="auth-benefit">
                    <span class="benefit-icon">03</span>
                    <div>
                        <strong>Manage Applications</strong>
                        <p>Track your franchise application progress.</p>
                    </div>
                </div>

            </div>

        </div>

        <!-- RIGHT SIDE -->
        <div class="auth-card">

            <div class="auth-card-heading">
                <span class="auth-card-label">GET STARTED</span>

                <h2>Create your account</h2>

                <p class="auth-subtitle">
                    Fill in your details to join our platform.
                </p>
            </div>

            <!-- SUCCESS MESSAGE -->
            <?php if ($success): ?>

                <div class="form-alert success-alert">
                    <p><?= e($success) ?></p>

                    <a href="<?= e(url('login.php')) ?>">
                        Continue to Login →
                    </a>
                </div>

            <?php endif; ?>

            <!-- ERROR MESSAGES -->
            <?php if (!empty($errors)): ?>

                <div class="form-alert error-alert">
                    <?php foreach ($errors as $error): ?>
                        <p><?= e($error) ?></p>
                    <?php endforeach; ?>
                </div>

            <?php endif; ?>

            <form method="POST" action="" autocomplete="on">

                <?= csrfField() ?>

                <div class="form-group">
                    <label for="name">Full Name</label>

                    <input
                        type="text"
                        id="name"
                        name="name"
                        placeholder="e.g. John Smith"
                        value="<?= e($name) ?>"
                        maxlength="150"
                        autocomplete="name"
                        required>
                </div>

                <div class="form-group">
                    <label for="email">Email Address</label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="you@example.com"
                        value="<?= e($email) ?>"
                        maxlength="150"
                        autocomplete="email"
                        required>
                </div>

                <div class="form-group">
                    <label for="phone">Phone Number</label>

                    <input
                        type="tel"
                        id="phone"
                        name="phone"
                        placeholder="Enter your phone number"
                        value="<?= e($phone) ?>"
                        maxlength="30"
                        autocomplete="tel"
                        required>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>

                    <div class="password-field">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Minimum 8 characters"
                            minlength="8"
                            autocomplete="new-password"
                            required>

                        <button
                            type="button"
                            class="password-toggle"
                            data-target="password">
                            Show
                        </button>
                    </div>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>

                    <div class="password-field">
                        <input
                            type="password"
                            id="confirm_password"
                            name="confirm_password"
                            placeholder="Re-enter your password"
                            minlength="8"
                            autocomplete="new-password"
                            required>

                        <button
                            type="button"
                            class="password-toggle"
                            data-target="confirm_password">
                            Show
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary auth-submit">
                    Create Account
                    <span>→</span>
                </button>

            </form>

            <div class="auth-switch">
                Already have an account?
                <a href="<?= e(url('login.php')) ?>">Sign in</a>
            </div>

            <div class="auth-security">
                Your account information is securely protected.
            </div>

        </div>

    </div>

</section>

<script>
document.querySelectorAll('.password-toggle').forEach(function (button) {

    button.addEventListener('click', function () {

        const target = document.getElementById(
            button.dataset.target
        );

        if (!target) return;

        const isPassword = target.type === 'password';

        target.type = isPassword ? 'text' : 'password';

        button.textContent = isPassword ? 'Hide' : 'Show';

    });

});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
```