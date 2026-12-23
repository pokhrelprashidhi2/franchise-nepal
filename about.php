
<?php

$pageTitle = 'About Us | Franchise Nepal';

require_once __DIR__ . '/includes/header.php';

?>

<main class="about-page">

    <!-- ABOUT HERO -->
    <section class="about-hero">
        <div class="container about-hero-grid">

            <div class="about-hero-content">
                <span class="eyebrow">ABOUT FRANCHISE NEPAL</span>

                <h1>
                    Connecting ambition
                    <span>with opportunity.</span>
                </h1>

                <p>
                    We bring franchise opportunities closer to aspiring
                    entrepreneurs, helping people discover business ideas,
                    explore industries and take confident steps towards
                    business ownership in Nepal.
                </p>

                <div class="about-hero-actions">
                    <a href="<?= url('pages/explore.php') ?>" class="btn btn-primary">
                        Explore Opportunities →
                    </a>

                    <a href="<?= url('contact.php') ?>" class="btn btn-outline">
                        Contact Us
                    </a>
                </div>
            </div>

            <div class="about-hero-image">
                <img
                    src="https://images.unsplash.com/photo-1521737711867-e3b97375f902?auto=format&fit=crop&w=1200&q=85"
                    alt="Business professionals collaborating">
                <div class="about-image-caption">
                    <strong>Ideas into opportunities.</strong>
                    <span>Building connections through franchising.</span>
                </div>
            </div>

        </div>
    </section>


    <!-- WHO WE ARE -->
    <section class="section about-introduction">
        <div class="container about-intro-grid">

            <div>
                <span class="eyebrow">WHO WE ARE</span>
                <h2>A platform for the next generation of entrepreneurs.</h2>
            </div>

            <div class="about-intro-text">
                <p>
                    Franchise Nepal is a digital platform designed to connect
                    aspiring entrepreneurs with franchise business opportunities
                    in Nepal.
                </p>

                <p>
                    We provide a convenient place to discover franchise brands,
                    explore different business categories and understand
                    investment opportunities.
                </p>

                <p>
                    Whether you are exploring your first business idea or
                    looking for your next opportunity, our platform helps
                    make the discovery process simpler.
                </p>
            </div>

        </div>
    </section>


    <!-- MISSION VISION VALUES -->
    <section class="section about-purpose">
        <div class="container">

            <div class="section-heading">
                <span class="eyebrow">WHAT DRIVES US</span>
                <h2>Built around better opportunities.</h2>
                <p>
                    Our purpose is to make franchise discovery more accessible,
                    organized and convenient.
                </p>
            </div>

            <div class="about-purpose-grid">

                <article class="about-purpose-card">
                    <div class="about-card-icon">◎</div>
                    <span>01 / OUR MISSION</span>
                    <h3>Make opportunities accessible.</h3>
                    <p>
                        To make franchise opportunities easier to discover
                        and understand, helping aspiring entrepreneurs
                        explore their business possibilities.
                    </p>
                </article>

                <article class="about-purpose-card featured-purpose">
                    <div class="about-card-icon">✦</div>
                    <span>02 / OUR VISION</span>
                    <h3>Inspire entrepreneurship.</h3>
                    <p>
                        To become a trusted digital destination for franchise
                        discovery and meaningful business connections
                        throughout Nepal.
                    </p>
                </article>

                <article class="about-purpose-card">
                    <div class="about-card-icon">◇</div>
                    <span>03 / OUR VALUES</span>
                    <h3>Build with transparency.</h3>
                    <p>
                        We value transparency, accessibility, innovation
                        and user-focused experiences in every part
                        of our platform.
                    </p>
                </article>

            </div>

        </div>
    </section>


    <!-- HOW IT WORKS -->
    <section class="section about-process">
        <div class="container">

            <div class="section-heading">
                <span class="eyebrow">SIMPLE PROCESS</span>
                <h2>Your journey starts with discovery.</h2>
                <p>
                    Explore opportunities and take your next step
                    towards business ownership.
                </p>
            </div>

            <div class="about-steps">

                <div class="about-step">
                    <div class="step-number">01</div>
                    <h3>Discover</h3>
                    <p>
                        Browse franchise opportunities across
                        different business industries.
                    </p>
                </div>

                <div class="about-step">
                    <div class="step-number">02</div>
                    <h3>Explore</h3>
                    <p>
                        Review franchise details, locations
                        and investment information.
                    </p>
                </div>

                <div class="about-step">
                    <div class="step-number">03</div>
                    <h3>Connect</h3>
                    <p>
                        Submit an application to express your
                        interest in a franchise opportunity.
                    </p>
                </div>

            </div>

        </div>
    </section>


    <!-- FINAL CTA -->
    <section class="about-final-cta">
        <div class="container about-cta-content">

            <div>
                <span class="eyebrow">TAKE THE FIRST STEP</span>
                <h2>Your next business opportunity could start here.</h2>
                <p>
                    Explore franchise opportunities and discover
                    possibilities for your entrepreneurial journey.
                </p>
            </div>

            <a href="<?= url('pages/explore.php') ?>" class="btn btn-light">
                Explore Franchises →
            </a>

        </div>
    </section>

</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
