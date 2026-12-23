
<?php

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$pageTitle = 'Apply for Franchise | Franchise Nepal';

$user = currentUser();

if (!$user) {
    header('Location: ' . url('login.php'));
    exit;
}

$pdo = db();

$franchiseId = (int) ($_GET['id'] ?? $_POST['franchise_id'] ?? 0);

// Fetch selected franchise
$stmt = $pdo->prepare("
    SELECT id, name, category, location, investment_min, investment_max
    FROM franchises
    WHERE id = ? AND status = 'active'
    LIMIT 1
");
$stmt->execute([$franchiseId]);

$franchise = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$franchise) {
    header('Location: ' . url('pages/explore.php'));
    exit;
}

// Investment display
$investmentRange = 'Contact for investment details';

if (
    !empty($franchise['investment_min']) ||
    !empty($franchise['investment_max'])
) {
    $min = (float) ($franchise['investment_min'] ?? 0);
    $max = (float) ($franchise['investment_max'] ?? 0);

    if ($min > 0 && $max > 0) {
        $investmentRange = 'NPR ' . number_format($min) .
            ' - ' . number_format($max);
    } elseif ($min > 0) {
        $investmentRange = 'From NPR ' . number_format($min);
    } elseif ($max > 0) {
        $investmentRange = 'Up to NPR ' . number_format($max);
    }
}

// Form values
$name = $user['name'] ?? '';
$email = $user['email'] ?? '';
$phone = $user['phone'] ?? '';

$address = '';
$investment = '';
$experience = '';
$message = '';

$errors = [];
$success = false;

// Submit application
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $investment = trim($_POST['investment_budget'] ?? '');
    $experience = trim($_POST['business_experience'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if ($name === '') {
        $errors[] = 'Please enter your full name.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    if ($phone === '') {
        $errors[] = 'Please enter your phone number.';
    }

    if (empty($errors)) {
        try {

            $stmt = $pdo->prepare("
                INSERT INTO applications (
                    user_id,
                    franchise_id,
                    full_name,
                    email,
                    phone,
                    address,
                    investment_budget,
                    business_experience,
                    message
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $user['id'],
                $franchiseId,
                $name,
                $email,
                $phone,
                $address !== '' ? $address : null,
                $investment !== '' ? $investment : null,
                $experience !== '' ? $experience : null,
                $message !== '' ? $message : null
            ]);

            header('Location: ' . url('pages/dashboard.php?applied=1'));
            exit;

        } catch (PDOException $e) {

            error_log('Franchise application error: ' . $e->getMessage());

            $errors[] = 'Unable to submit your application right now. Please try again.';
        }
    }
}

require_once __DIR__ . '/../includes/header.php';

?>

<div class="apply-page">
    <div class="container">

        <div class="apply-breadcrumb">
            <a href="<?= e(url('index.php')) ?>">Home</a>
            <span>/</span>
            <a href="<?= e(url('pages/explore.php')) ?>">Explore</a>
            <span>/</span>
            <span>Apply</span>
        </div>

        <div class="apply-heading">
            <span class="apply-eyebrow">START YOUR BUSINESS JOURNEY</span>
            <h1>Franchise Application</h1>
            <p>
                Complete the form below to express your interest.
                Our team will review your application.
            </p>
        </div>

        <div class="apply-layout">

            <!-- Application Form -->
            <div class="apply-form-card">

                <div class="apply-form-heading">
                    <div>
                        <h2>Your Application Details</h2>
                        <p>Please provide accurate information.</p>
                    </div>
                    <span class="apply-step">APPLICATION</span>
                </div>

                <?php if (!empty($errors)): ?>
                    <div class="apply-alert apply-error">
                        <?php foreach ($errors as $error): ?>
                            <p><?= e($error) ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">

                    <input
                        type="hidden"
                        name="franchise_id"
                        value="<?= (int) $franchise['id'] ?>"
                    >

                    <div class="apply-section-title">
                        <span>01</span>
                        <div>
                            <h3>Personal Information</h3>
                            <p>Tell us how to contact you.</p>
                        </div>
                    </div>

                    <div class="apply-form-grid">

                        <div class="apply-field">
                            <label for="full_name">Full Name *</label>
                            <input
                                type="text"
                                id="full_name"
                                name="full_name"
                                value="<?= e($name) ?>"
                                placeholder="Enter your full name"
                                maxlength="150"
                                required
                            >
                        </div>

                        <div class="apply-field">
                            <label for="email">Email Address *</label>
                            <input
                                type="email"
                                id="email"
                                name="email"
                                value="<?= e($email) ?>"
                                placeholder="Enter your email"
                                maxlength="150"
                                required
                            >
                        </div>

                        <div class="apply-field">
                            <label for="phone">Phone Number *</label>
                            <input
                                type="tel"
                                id="phone"
                                name="phone"
                                value="<?= e($phone) ?>"
                                placeholder="Enter your phone number"
                                maxlength="30"
                                required
                            >
                        </div>

                        <div class="apply-field">
                            <label for="address">Address</label>
                            <input
                                type="text"
                                id="address"
                                name="address"
                                value="<?= e($address) ?>"
                                placeholder="Your current address"
                            >
                        </div>

                    </div>

                    <div class="apply-section-title">
                        <span>02</span>
                        <div>
                            <h3>Business Information</h3>
                            <p>Help us understand your investment plans.</p>
                        </div>
                    </div>

                    <div class="apply-field">
                        <label for="investment_budget">Investment Budget</label>
                        <select id="investment_budget" name="investment_budget">
                            <option value="">Select your investment budget</option>
                            <?php
                            $budgets = [
                                'Below NPR 5 Lakhs',
                                'NPR 5 - 10 Lakhs',
                                'NPR 10 - 25 Lakhs',
                                'NPR 25 - 50 Lakhs',
                                'NPR 50 Lakhs - 1 Crore',
                                'Above NPR 1 Crore'
                            ];
                            ?>
                            <?php foreach ($budgets as $budget): ?>
                                <option
                                    value="<?= e($budget) ?>"
                                    <?= $investment === $budget ? 'selected' : '' ?>
                                >
                                    <?= e($budget) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="apply-field">
                        <label for="business_experience">Business Experience</label>
                        <textarea
                            id="business_experience"
                            name="business_experience"
                            rows="4"
                            placeholder="Tell us about your previous business or work experience..."
                        ><?= e($experience) ?></textarea>
                    </div>

                    <div class="apply-field">
                        <label for="message">Additional Message</label>
                        <textarea
                            id="message"
                            name="message"
                            rows="4"
                            placeholder="Why are you interested in this franchise? Any questions?"
                        ><?= e($message) ?></textarea>
                    </div>

                    <div class="apply-form-footer">
                        <p>
                            <span>*</span> Required fields
                        </p>

                        <button type="submit" class="apply-submit-btn">
                            Submit Application
                            <span>→</span>
                        </button>
                    </div>

                </form>
            </div>

            <!-- Franchise Summary -->
            <aside class="apply-sidebar">

                <div class="apply-summary-card">

                    <span class="apply-summary-label">YOU ARE APPLYING FOR</span>

                    <h2><?= e($franchise['name']) ?></h2>

                    <span class="apply-category">
                        <?= e($franchise['category']) ?>
                    </span>

                    <div class="apply-summary-divider"></div>

                    <div class="apply-summary-item">
                        <span>Location</span>
                        <strong>
                            <?= e($franchise['location'] ?: 'Not specified') ?>
                        </strong>
                    </div>

                    <div class="apply-summary-item">
                        <span>Investment Range</span>
                        <strong><?= e($investmentRange) ?></strong>
                    </div>

                    <a
                        href="<?= e(url('pages/details.php?id=' . (int) $franchise['id'])) ?>"
                        class="apply-view-link"
                    >
                        View Franchise Details →
                    </a>

                </div>

                <div class="apply-help-card">
                    <div class="apply-help-icon">✦</div>
                    <h3>What happens next?</h3>
                    <p>
                        Your application will be submitted for review.
                        You can track its status from your dashboard.
                    </p>

                    <div class="apply-help-step">
                        <span>1</span>
                        <p>Submit your application</p>
                    </div>

                    <div class="apply-help-step">
                        <span>2</span>
                        <p>Our team reviews your details</p>
                    </div>

                    <div class="apply-help-step">
                        <span>3</span>
                        <p>Track updates from your dashboard</p>
                    </div>
                </div>

            </aside>

        </div>
    </div>
</div>

<style>
.apply-page {
    background: #f7f9f6;
    padding: 35px 0 80px;
    min-height: 75vh;
}

.apply-breadcrumb {
    display: flex;
    gap: 10px;
    align-items: center;
    color: #89948d;
    font-size: 13px;
    margin-bottom: 35px;
}

.apply-breadcrumb a {
    color: #557064;
    text-decoration: none;
}

.apply-breadcrumb a:hover {
    color: #d8a85b;
}

.apply-heading {
    text-align: center;
    max-width: 650px;
    margin: 0 auto 40px;
}

.apply-eyebrow,
.apply-summary-label {
    color: #b8873e;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 2px;
}

.apply-heading h1 {
    color: #173f35;
    font-family: 'Manrope', sans-serif;
    font-size: clamp(30px, 4vw, 42px);
    margin: 12px 0;
    font-weight: 800;
}

.apply-heading p {
    color: #748078;
    font-size: 15px;
    line-height: 1.7;
}

.apply-layout {
    display: grid;
    grid-template-columns: minmax(0, 1.7fr) minmax(270px, .8fr);
    gap: 28px;
    align-items: start;
}

.apply-form-card,
.apply-summary-card,
.apply-help-card {
    background: #fff;
    border: 1px solid #e9eee9;
    border-radius: 16px;
    box-shadow: 0 8px 30px rgba(23, 63, 53, .045);
}

.apply-form-card {
    padding: 35px;
}

.apply-form-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    padding-bottom: 25px;
    border-bottom: 1px solid #edf0ec;
    margin-bottom: 30px;
}

.apply-form-heading h2 {
    color: #173f35;
    font-size: 21px;
    margin: 0 0 7px;
}

.apply-form-heading p {
    color: #89948d;
    font-size: 13px;
    margin: 0;
}

.apply-step {
    background: #f7f3e9;
    color: #a87932;
    padding: 9px 12px;
    border-radius: 6px;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1px;
}

.apply-section-title {
    display: flex;
    align-items: center;
    gap: 13px;
    margin: 30px 0 22px;
}

.apply-section-title > span {
    width: 35px;
    height: 35px;
    border-radius: 9px;
    display: grid;
    place-items: center;
    background: #edf4ef;
    color: #173f35;
    font-size: 12px;
    font-weight: 800;
}

.apply-section-title h3 {
    color: #173f35;
    font-size: 16px;
    margin: 0 0 4px;
}

.apply-section-title p {
    color: #89948d;
    font-size: 12px;
    margin: 0;
}

.apply-form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

.apply-field {
    margin-bottom: 20px;
}

.apply-field label {
    display: block;
    color: #35473e;
    font-size: 13px;
    font-weight: 700;
    margin-bottom: 9px;
}

.apply-field input,
.apply-field select,
.apply-field textarea {
    width: 100%;
    box-sizing: border-box;
    border: 1px solid #e0e7e1;
    border-radius: 8px;
    background: #fff;
    color: #243b31;
    padding: 13px 14px;
    font-family: inherit;
    font-size: 13px;
    outline: none;
    transition: border-color .2s, box-shadow .2s;
}

.apply-field input,
.apply-field select {
    min-height: 47px;
}

.apply-field textarea {
    resize: vertical;
    line-height: 1.7;
}

.apply-field input:focus,
.apply-field select:focus,
.apply-field textarea:focus {
    border-color: #173f35;
    box-shadow: 0 0 0 3px rgba(23, 63, 53, .08);
}

.apply-field input::placeholder,
.apply-field textarea::placeholder {
    color: #aab3ac;
}

.apply-form-footer {
    border-top: 1px solid #edf0ec;
    padding-top: 23px;
    margin-top: 15px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
}

.apply-form-footer p {
    color: #89948d;
    font-size: 12px;
}

.apply-form-footer p span {
    color: #c47d4b;
}

.apply-submit-btn {
    border: 0;
    background: #173f35;
    color: #fff;
    padding: 14px 21px;
    border-radius: 7px;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    transition: background .2s, transform .2s;
}

.apply-submit-btn:hover {
    background: #245b4b;
    transform: translateY(-2px);
}

.apply-submit-btn span {
    color: #e5b96e;
    margin-left: 12px;
    font-size: 17px;
}

.apply-sidebar {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.apply-summary-card {
    padding: 26px;
}

.apply-summary-card h2 {
    color: #173f35;
    font-size: 22px;
    line-height: 1.4;
    margin: 13px 0 10px;
}

.apply-category {
    display: inline-block;
    background: #edf4ef;
    color: #37634f;
    border-radius: 5px;
    padding: 7px 11px;
    font-size: 11px;
    font-weight: 700;
}

.apply-summary-divider {
    border-top: 1px solid #edf0ec;
    margin: 23px 0;
}

.apply-summary-item {
    margin-bottom: 19px;
}

.apply-summary-item span {
    display: block;
    color: #89948d;
    font-size: 12px;
    margin-bottom: 6px;
}

.apply-summary-item strong {
    color: #30483c;
    font-size: 13px;
    line-height: 1.6;
}

.apply-view-link {
    display: block;
    color: #a87932;
    text-decoration: none;
    font-size: 13px;
    font-weight: 700;
    border-top: 1px solid #edf0ec;
    padding-top: 19px;
    margin-top: 20px;
}

.apply-help-card {
    background: #173f35;
    padding: 26px;
    color: #fff;
}

.apply-help-icon {
    color: #e5b96e;
    font-size: 25px;
    margin-bottom: 12px;
}

.apply-help-card h3 {
    font-size: 18px;
    margin: 0 0 10px;
}

.apply-help-card > p {
    color: #c5d2ca;
    font-size: 12px;
    line-height: 1.8;
    margin-bottom: 22px;
}

.apply-help-step {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-top: 15px;
}

.apply-help-step span {
    width: 26px;
    height: 26px;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    border-radius: 50%;
    background: rgba(255,255,255,.12);
    color: #e5b96e;
    font-size: 11px;
    font-weight: 800;
}

.apply-help-step p {
    color: #e4ebe6;
    font-size: 12px;
    margin: 0;
}

.apply-alert {
    padding: 14px 17px;
    border-radius: 8px;
    margin-bottom: 22px;
    font-size: 13px;
}

.apply-alert p {
    margin: 4px 0;
}

.apply-error {
    background: #fff1ef;
    border: 1px solid #f4d0ca;
    color: #a53d32;
}

@media (max-width: 850px) {
    .apply-layout {
        grid-template-columns: 1fr;
    }

    .apply-sidebar {
        display: grid;
        grid-template-columns: 1fr 1fr;
    }
}

@media (max-width: 600px) {
    .apply-form-card {
        padding: 22px 17px;
    }

    .apply-form-grid,
    .apply-sidebar {
        grid-template-columns: 1fr;
    }

    .apply-form-heading {
        align-items: flex-start;
        flex-direction: column;
    }

    .apply-form-footer {
        align-items: stretch;
        flex-direction: column;
    }

    .apply-submit-btn {
        width: 100%;
    }
}
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
