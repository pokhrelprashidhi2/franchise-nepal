
<?php

require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Franchise Nepal | Build Your Business Future';

$stmt = db()->prepare("
    SELECT *
    FROM franchises
    WHERE status = 'active'
    ORDER BY created_at DESC
    LIMIT 6
");
$stmt->execute();

$franchises = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/includes/header.php';

?>

<div class="home-page">

    <!-- HERO SECTION -->
    <section class="home-hero">
        <div class="container home-hero-grid">

            <div class="home-hero-content">

                <span class="hero-label">
                    NEPAL'S FRANCHISE MARKETPLACE
                </span>

                <h1>
                    Build Your Future
                    <span>Through Franchising.</span>
                </h1>

                <p>
                    Discover exciting business opportunities across Nepal.
                    Connect with established franchise brands and take
                    your first step towards business ownership.
                </p>

                <div class="hero-actions">

                    <a href="<?= e(url('pages/explore.php')) ?>"
                       class="btn btn-primary">
                        Explore Franchises
                        <span>→</span>
                    </a>

                    <a href="<?= e(url('about.php')) ?>"
                       class="btn btn-outline">
                        Learn More
                    </a>

                </div>

                <!-- UPDATED BUSINESS OPPORTUNITY TEXT -->
                <div class="hero-opportunity-note">
                    <span class="floating-card-icon">✦</span>

                    <div>
                        <strong>Business Opportunities</strong>
                        <p>
                            Discover trusted franchises. Explore
                            opportunities. Build your future.
                        </p>
                    </div>
                </div>

            </div>

            <!-- HERO IMAGE -->
            <div class="home-hero-visual">

                <div class="hero-image-placeholder">

                    <img
                        src="https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?w=1200&auto=format&fit=crop&q=85"
                        alt="Modern business building"
                        class="hero-main-image"
                    >

                </div>

                <div class="hero-decoration"></div>

            </div>

        </div>
    </section>


    <!-- TRUST SECTION -->
    <section class="home-trust">
        <div class="container home-trust-grid">

            <div class="trust-item">
                <span class="trust-number">01</span>
                <div>
                    <h3>Explore</h3>
                    <p>Discover business industries</p>
                </div>
            </div>

            <div class="trust-item">
                <span class="trust-number">02</span>
                <div>
                    <h3>Connect</h3>
                    <p>Find franchise brands</p>
                </div>
            </div>

            <div class="trust-item">
                <span class="trust-number">03</span>
                <div>
                    <h3>Apply</h3>
                    <p>Submit applications online</p>
                </div>
            </div>

            <div class="trust-item">
                <span class="trust-number">04</span>
                <div>
                    <h3>Grow</h3>
                    <p>Build your business future</p>
                </div>
            </div>

        </div>
    </section>


    <!-- FEATURED FRANCHISES -->
    <section class="home-featured">
        <div class="container">

            <div class="home-section-heading">

                <div>
                    <span class="section-label">
                        DISCOVER OPPORTUNITIES
                    </span>

                    <h2>Featured Franchises</h2>

                    <p>
                        Explore the latest business opportunities
                        available on Franchise Nepal.
                    </p>
                </div>

                <a href="<?= e(url('pages/explore.php')) ?>"
                   class="text-link">
                    View All Franchises →
                </a>

            </div>

            <div class="home-franchise-grid">

                <?php if (!empty($franchises)): ?>

                    <?php foreach ($franchises as $franchise): ?>

                        <?php

                        $image = trim($franchise['image'] ?? '');

                        $isExternalImage = filter_var(
                            $image,
                            FILTER_VALIDATE_URL
                        ) && in_array(
                            strtolower((string)parse_url($image, PHP_URL_SCHEME)),
                            ['http', 'https'],
                            true
                        );

                        $imageName = basename($image);

                        $localImagePath = __DIR__ . '/assets/images/' . $imageName;

                        $hasLocalImage = $imageName !== ''
                            && is_file($localImagePath);

                        $imageUrl = $isExternalImage
                            ? $image
                            : ($hasLocalImage
                                ? url('assets/images/' . $imageName)
                                : '');

                        $description = trim($franchise['description'] ?? '');

                        if ($description === '') {
                            $description = 'Discover this franchise opportunity and explore its business potential.';
                        }

                        $description = strlen($description) > 125
                            ? substr($description, 0, 125) . '...'
                            : $description;

                        $investmentMin = $franchise['investment_min'] ?? null;
                        $investmentMax = $franchise['investment_max'] ?? null;

                        ?>

                        <article class="home-franchise-card">

                            <div class="home-franchise-image">

                                <?php if ($imageUrl !== ''): ?>

                                    <img
                                        src="<?= e($imageUrl) ?>"
                                        alt="<?= e($franchise['name']) ?>"
                                        loading="lazy"
                                    >

                                <?php else: ?>

                                    <div class="franchise-image-placeholder">
                                        <span><?= e($franchise['name']) ?></span>
                                    </div>

                                <?php endif; ?>

                                <span class="card-image-label">
                                    Franchise Opportunity
                                </span>

                            </div>

                            <div class="home-franchise-content">

                                <span class="franchise-category">
                                    <?= e($franchise['category'] ?? 'Business') ?>
                                </span>

                                <h3>
                                    <?= e($franchise['name']) ?>
                                </h3>

                                <p>
                                    <?= e($description) ?>
                                </p>

                                <?php if ($investmentMin !== null || $investmentMax !== null): ?>

                                    <div class="franchise-investment">

                                        <small>Investment Range</small>

                                        <strong>

                                            <?php if ($investmentMin !== null && $investmentMax !== null): ?>

                                                NPR <?= number_format((float)$investmentMin) ?>
                                                – NPR <?= number_format((float)$investmentMax) ?>

                                            <?php elseif ($investmentMin !== null): ?>

                                                From NPR <?= number_format((float)$investmentMin) ?>

                                            <?php else: ?>

                                                Up to NPR <?= number_format((float)$investmentMax) ?>

                                            <?php endif; ?>

                                        </strong>

                                    </div>

                                <?php endif; ?>

                                <a
                                    href="<?= e(url('pages/details.php?id=' . (int)$franchise['id'])) ?>"
                                    class="franchise-link"
                                >
                                    View Details <span>→</span>
                                </a>

                            </div>

                        </article>

                    <?php endforeach; ?>

                <?php else: ?>

                    <div class="empty-franchise">

                        <h3>New Opportunities Coming Soon</h3>

                        <p>
                            We are preparing exciting franchise opportunities
                            for entrepreneurs across Nepal.
                        </p>

                        <a href="<?= e(url('pages/explore.php')) ?>"
                           class="btn btn-primary">
                            Explore Franchises
                        </a>

                    </div>

                <?php endif; ?>

            </div>

        </div>
    </section>


    <!-- INDUSTRIES -->
    <section class="home-industries">
        <div class="container">

            <div class="home-section-heading">

                <div>
                    <span class="section-label">FIND YOUR INDUSTRY</span>

                    <h2>Explore Business Industries</h2>

                    <p>
                        Find opportunities that match your interests
                        and business goals.
                    </p>
                </div>

            </div>

            <div class="home-industry-grid">

                <a href="<?= e(url('pages/explore.php')) ?>"
                   class="industry-card">
                    <span class="industry-icon">☕</span>
                    <h3>Food & Beverage</h3>
                    <p>Restaurants, cafes and food businesses.</p>
                    <span class="industry-arrow">↗</span>
                </a>

                <a href="<?= e(url('pages/explore.php')) ?>"
                   class="industry-card">
                    <span class="industry-icon">📚</span>
                    <h3>Education</h3>
                    <p>Learning centres and educational services.</p>
                    <span class="industry-arrow">↗</span>
                </a>

                <a href="<?= e(url('pages/explore.php')) ?>"
                   class="industry-card">
                    <span class="industry-icon">🛍️</span>
                    <h3>Retail</h3>
                    <p>Shopping, stores and retail opportunities.</p>
                    <span class="industry-arrow">↗</span>
                </a>

                <a href="<?= e(url('pages/explore.php')) ?>"
                   class="industry-card">
                    <span class="industry-icon">💼</span>
                    <h3>Services</h3>
                    <p>Professional and business services.</p>
                    <span class="industry-arrow">↗</span>
                </a>

            </div>

        </div>
    </section>


    <!-- HOW IT WORKS -->
    <section class="home-process">
        <div class="container">

            <div class="home-section-heading centered">

                <div>
                    <span class="section-label">SIMPLE PROCESS</span>

                    <h2>How Franchise Nepal Works</h2>

                    <p>
                        Start exploring franchise opportunities
                        in four simple steps.
                    </p>
                </div>

            </div>

            <div class="home-process-grid">

                <div class="process-card">
                    <span class="process-number">01</span>
                    <h3>Create an Account</h3>
                    <p>Register to access available opportunities.</p>
                </div>

                <div class="process-card">
                    <span class="process-number">02</span>
                    <h3>Explore Franchises</h3>
                    <p>Browse brands and compare business opportunities.</p>
                </div>

                <div class="process-card">
                    <span class="process-number">03</span>
                    <h3>Submit Application</h3>
                    <p>Select a franchise and submit your application.</p>
                </div>

                <div class="process-card">
                    <span class="process-number">04</span>
                    <h3>Connect & Grow</h3>
                    <p>Connect with franchise teams and move forward.</p>
                </div>

            </div>

        </div>
    </section>


    <!-- ABOUT -->
    <section class="home-about">
        <div class="container home-about-grid">

            <div class="about-content">

                <span class="section-label">ABOUT FRANCHISE NEPAL</span>

                <h2>
                    Making Business Opportunities Easier to Discover.
                </h2>

                <p>
                    Franchise Nepal connects aspiring entrepreneurs
                    with franchise opportunities. Explore businesses,
                    discover brands and submit applications through
                    one convenient platform.
                </p>

                <a href="<?= e(url('about.php')) ?>"
                   class="btn btn-primary">
                    Learn More About Us →
                </a>

            </div>

            <div class="about-highlight">

                <div class="about-highlight-inner">

                    <span>YOUR NEXT BUSINESS JOURNEY</span>

                    <h3>Discover. Connect. Grow.</h3>

                    <p>
                        Take the first step towards your business goals.
                    </p>

                </div>

            </div>

        </div>
    </section>


    <!-- FINAL CTA -->
    <section class="home-cta">
        <div class="container home-cta-inner">

            <div>

                <span class="section-label">START YOUR JOURNEY</span>

                <h2>
                    Ready to Explore Your Next Opportunity?
                </h2>

                <p>
                    Discover business opportunities and find
                    a franchise that matches your ambitions.
                </p>

            </div>

            <div class="cta-actions">

                <?php if (function_exists('currentUser') && currentUser()): ?>

                    <?php if ((currentUser()['role'] ?? '') === 'admin'): ?>

                        <a href="<?= e(url('admin/index.php')) ?>"
                           class="btn btn-light">
                            Admin Dashboard
                        </a>

                    <?php else: ?>

                        <a href="<?= e(url('pages/dashboard.php')) ?>"
                           class="btn btn-light">
                            Go to Dashboard
                        </a>

                    <?php endif; ?>

                <?php else: ?>

                    <a href="<?= e(url('register.php')) ?>"
                       class="btn btn-light">
                        Create Free Account
                    </a>

                    <a href="<?= e(url('pages/explore.php')) ?>"
                       class="btn btn-outline-light">
                        Explore Now
                    </a>

                <?php endif; ?>

            </div>

        </div>
    </section>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
