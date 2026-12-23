
<?php

require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Contact Us | Franchise Nepal';

$success = false;
$error = '';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {

        if (
            !isset($_POST['csrf_token'], $_SESSION['csrf_token']) ||
            !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
        ) {
            throw new RuntimeException('Invalid security token. Please refresh the page.');
        }

        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $message = trim($_POST['message'] ?? '');

        if ($name === '' || $subject === '' || $message === '') {
            throw new RuntimeException('Please complete all required fields.');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Please enter a valid email address.');
        }

        if (
            strlen($name) > 150 ||
            strlen($email) > 150 ||
            strlen($subject) > 200 ||
            strlen($phone) > 30
        ) {
            throw new RuntimeException('One or more fields exceed the allowed length.');
        }

        $stmt = db()->prepare("
            INSERT INTO contact_messages
            (name, email, phone, subject, message)
            VALUES (?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $name,
            $email,
            $phone !== '' ? $phone : null,
            $subject,
            $message
        ]);

        $_SESSION['contact_success'] = true;

        header('Location: ' . url('contact.php'));
        exit;

    } catch (Throwable $e) {

        error_log('Contact Form Error: ' . $e->getMessage());

        $error = $e->getMessage();

    }
}

if (!empty($_SESSION['contact_success'])) {
    $success = true;
    unset($_SESSION['contact_success']);
}

require_once __DIR__ . '/includes/header.php';

?>

<main class="contact-page">

    <!-- CONTACT HERO -->
    <section class="contact-hero">
        <div class="container">

            <span class="eyebrow">LET'S CONNECT</span>

            <h1>
                Have a question?
                <span>We're here to help.</span>
            </h1>

            <p>
                Whether you are exploring franchise opportunities,
                interested in partnerships or simply need assistance,
                we'd love to hear from you.
            </p>

        </div>
    </section>


    <!-- CONTACT CONTENT -->
    <section class="contact-main">
        <div class="container contact-main-grid">

            <!-- LEFT INFORMATION -->
            <div class="contact-sidebar">

                <span class="eyebrow">GET IN TOUCH</span>

                <h2>Let's talk about your next opportunity.</h2>

                <p class="contact-description">
                    Send us your questions, feedback or partnership
                    inquiries. Our team will be happy to hear from you.
                </p>

                <div class="contact-information">

                    <div class="contact-information-item">
                        <div class="contact-information-icon">✉</div>

                        <div>
                            <span>Email us</span>
                            <h3>info@franchisenepal.com</h3>
                        </div>
                    </div>

                    <div class="contact-information-item">
                        <div class="contact-information-icon">⌖</div>

                        <div>
                            <span>Our location</span>
                            <h3>Kathmandu, Nepal</h3>
                        </div>
                    </div>

                    <div class="contact-information-item">
                        <div class="contact-information-icon">◷</div>

                        <div>
                            <span>Working days</span>
                            <h3>Sunday – Friday</h3>
                        </div>
                    </div>

                </div>

                <div class="contact-note">
                    <span>✦</span>
                    <div>
                        <strong>Every great connection starts with a conversation.</strong>
                        <p>Tell us what you're looking for and how we can help.</p>
                    </div>
                </div>

            </div>


            <!-- RIGHT FORM -->
            <div class="contact-form-card">

                <div class="contact-form-heading">
                    <span class="eyebrow">SEND A MESSAGE</span>
                    <h2>How can we help you?</h2>
                    <p>Complete the form and send us your message.</p>
                </div>

                <?php if ($success): ?>
                    <div class="alert alert-success">
                        Your message has been sent successfully.
                        Thank you for contacting Franchise Nepal!
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <?= e($error) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="<?= e(url('contact.php')) ?>">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e($_SESSION['csrf_token']) ?>">

                    <div class="contact-form-row">

                        <div class="form-group">
                            <label for="name">Full Name *</label>
                            <input
                                type="text"
                                id="name"
                                name="name"
                                maxlength="150"
                                value="<?= e($_POST['name'] ?? '') ?>"
                                placeholder="Your full name"
                                required>
                        </div>

                        <div class="form-group">
                            <label for="email">Email Address *</label>
                            <input
                                type="email"
                                id="email"
                                name="email"
                                maxlength="150"
                                value="<?= e($_POST['email'] ?? '') ?>"
                                placeholder="you@example.com"
                                required>
                        </div>

                    </div>

                    <div class="form-group">
                        <label for="phone">Phone Number <span>(Optional)</span></label>
                        <input
                            type="tel"
                            id="phone"
                            name="phone"
                            maxlength="30"
                            value="<?= e($_POST['phone'] ?? '') ?>"
                            placeholder="Your contact number">
                    </div>

                    <div class="form-group">
                        <label for="subject">Subject *</label>
                        <input
                            type="text"
                            id="subject"
                            name="subject"
                            maxlength="200"
                            value="<?= e($_POST['subject'] ?? '') ?>"
                            placeholder="What would you like to discuss?"
                            required>
                    </div>

                    <div class="form-group">
                        <label for="message">Your Message *</label>
                        <textarea
                            id="message"
                            name="message"
                            rows="6"
                            placeholder="Write your message here..."
                            required><?= e($_POST['message'] ?? '') ?></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary contact-submit">
                        Send Message <span>→</span>
                    </button>

                    <p class="contact-privacy">
                        Your information will only be used to respond to your inquiry.
                    </p>

                </form>

            </div>

        </div>
    </section>


    <!-- BOTTOM CTA -->
    <section class="contact-bottom">
        <div class="container contact-bottom-content">
            <div>
                <span class="eyebrow">DISCOVER WHAT'S POSSIBLE</span>
                <h2>Looking for your next business opportunity?</h2>
                <p>Explore franchise brands and find an opportunity that interests you.</p>
            </div>

            <a href="<?= url('pages/explore.php') ?>" class="btn btn-light">
                Explore Franchises →
            </a>
        </div>
    </section>

</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
