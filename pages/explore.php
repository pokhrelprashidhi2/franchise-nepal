
<?php

require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Explore Franchises | Franchise Nepal';

$user = function_exists('currentUser') ? currentUser() : null;
$userId = $user['id'] ?? null;

$search = trim($_GET['search'] ?? '');
$selectedCategory = trim($_GET['category'] ?? '');

$franchises = [];
$categories = [];
$savedIds = [];
$error = '';

/* FALLBACK IMAGES */

function franchiseFallbackImage(string $category, string $name = ''): string
{
    $value = strtolower($category . ' ' . $name);

    $images = [
        'coffee' => 'photo-1445116572660-236099ec97a0',
        'cafe' => 'photo-1554118811-1e0d58224f24',
        'restaurant' => 'photo-1414235077428-338989a2e8c0',
        'food' => 'photo-1504674900247-0877df9cc836',
        'pizza' => 'photo-1579751626657-72bc17010498',
        'momo' => 'photo-1563245372-f21724e3856d',
        'education' => 'photo-1509062522246-3755977927d7',
        'academy' => 'photo-1509062522246-3755977927d7',
        'school' => 'photo-1509062522246-3755977927d7',
        'fashion' => 'photo-1483985988355-763728e1935b',
        'beauty' => 'photo-1560066984-138dadb4c035',
        'salon' => 'photo-1560066984-138dadb4c035',
        'gym' => 'photo-1534438327276-14e5300c3a48',
        'fitness' => 'photo-1534438327276-14e5300c3a48',
        'grocery' => 'photo-1542838132-92c53300491e',
        'mart' => 'photo-1542838132-92c53300491e',
        'technology' => 'photo-1498050108023-c5249f4df085',
        'organic' => 'photo-1540420773420-3366772f4999',
        'default' => 'photo-1497366754035-f200968a6e72'
    ];

    foreach ($images as $keyword => $photo) {
        if ($keyword !== 'default' && strpos($value, $keyword) !== false) {
            return 'https://images.unsplash.com/' . $photo . '?auto=format&fit=crop&w=1000&q=85';
        }
    }

    return 'https://images.unsplash.com/' . $images['default'] . '?auto=format&fit=crop&w=1000&q=85';
}

/* IMAGE HANDLING */

function franchiseImage(array $franchise): string
{
    $fallback = franchiseFallbackImage(
        $franchise['category'] ?? '',
        $franchise['name'] ?? ''
    );

    $image = trim($franchise['image'] ?? '');

    if ($image === '') {
        return $fallback;
    }

    if (filter_var($image, FILTER_VALIDATE_URL)) {
        $scheme = strtolower((string) parse_url($image, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https'], true)
            ? $image
            : $fallback;
    }

    $filename = basename(str_replace('\\', '/', $image));
    $imagePath = __DIR__ . '/../assets/images/' . $filename;

    if ($filename !== '' && is_file($imagePath)) {
        return url('assets/images/' . rawurlencode($filename));
    }

    return $fallback;
}

/* INVESTMENT FORMATTING */

function formatInvestment($amount): string
{
    if ($amount === null || $amount === '') {
        return '';
    }

    return 'NPR ' . number_format((float) $amount / 100000, 1) . ' Lakhs';
}

/* FETCH DATA */

try {

    $categoryStmt = db()->query("
        SELECT DISTINCT category
        FROM franchises
        WHERE status = 'active'
          AND category IS NOT NULL
          AND category != ''
        ORDER BY category ASC
    ");

    $categories = $categoryStmt->fetchAll(PDO::FETCH_COLUMN);

    $sql = "
        SELECT *
        FROM franchises
        WHERE status = 'active'
    ";

    $params = [];

    if ($search !== '') {
        $sql .= "
            AND (
                name LIKE ?
                OR category LIKE ?
                OR location LIKE ?
                OR description LIKE ?
            )
        ";

        $keyword = '%' . $search . '%';

        $params = [
            $keyword,
            $keyword,
            $keyword,
            $keyword
        ];
    }

    if ($selectedCategory !== '') {
        $sql .= " AND category = ?";
        $params[] = $selectedCategory;
    }

    $sql .= " ORDER BY created_at DESC";

    $stmt = db()->prepare($sql);
    $stmt->execute($params);

    $franchises = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($userId) {
        $savedStmt = db()->prepare("
            SELECT franchise_id
            FROM saved_franchises
            WHERE user_id = ?
        ");

        $savedStmt->execute([$userId]);

        $savedIds = array_map(
            'intval',
            $savedStmt->fetchAll(PDO::FETCH_COLUMN)
        );
    }

} catch (PDOException $e) {

    error_log($e->getMessage());

    $error = 'Unable to load franchises right now. Please try again later.';
}

require_once __DIR__ . '/../includes/header.php';

?>

<style>

/* MAIN PAGE */

.explore-premium {
    background: #f8faf8;
    min-height: 70vh;
    padding-bottom: 65px;
    color: #263b32;
}

.explore-premium * {
    box-sizing: border-box;
}

.explore-premium .container {
    width: min(1160px, calc(100% - 40px));
    margin: 0 auto;
}

/* HERO */

.explore-hero {
    background: #173f35;
    padding: 62px 0;
    color: #fff;
}

.explore-hero-inner {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.explore-eyebrow {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    color: #e2bc79;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 1.7px;
    margin-bottom: 17px;
}

.explore-eyebrow span {
    width: 20px;
    height: 2px;
    background: #d8a85b;
}

.explore-hero h1 {
    max-width: 650px;
    margin: 0 0 14px;
    font-family: Manrope, sans-serif;
    font-size: clamp(34px, 4vw, 48px);
    line-height: 1.2;
    letter-spacing: -1.5px;
    color: #fff;
}

.explore-hero h1 span {
    display: block;
    color: #e2bc79;
}

.explore-hero p {
    max-width: 560px;
    margin: 0;
    color: rgba(255,255,255,.75);
    font-size: 14px;
    line-height: 1.8;
}

.explore-hero-note {
    display: inline-block;
    margin-top: 20px;
    padding: 9px 14px;
    border: 1px solid rgba(255,255,255,.2);
    border-radius: 4px;
    color: #f0dfc0;
    font-size: 11px;
}

.explore-hero-symbol {
    display: none;
}

/* DIRECTORY */

.explore-directory {
    padding: 55px 0 0;
}

.explore-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    margin-bottom: 25px;
}

.explore-label {
    color: #a77d3c;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 1.5px;
}

.explore-heading h2 {
    margin: 9px 0 7px;
    font-family: Manrope, sans-serif;
    font-size: 29px;
    letter-spacing: -.8px;
    color: #173f35;
}

.explore-heading p {
    margin: 0;
    color: #7b8980;
    font-size: 13px;
    line-height: 1.7;
}

.explore-count {
    min-width: 105px;
    padding: 12px 16px;
    border: 1px solid #e7ece7;
    border-radius: 7px;
    background: #fff;
    text-align: center;
}

.explore-count strong {
    display: block;
    color: #173f35;
    font-family: Manrope, sans-serif;
    font-size: 25px;
}

.explore-count span {
    color: #87918a;
    font-size: 9px;
    font-weight: 700;
    letter-spacing: .7px;
}

/* SEARCH FILTER */

.explore-filter {
    display: grid;
    grid-template-columns: minmax(200px, 1fr) 220px auto;
    align-items: end;
    gap: 13px;
    padding: 18px;
    background: #fff;
    border: 1px solid #e8eee8;
    border-radius: 8px;
    box-shadow: 0 3px 14px rgba(22,55,42,.025);
}

.explore-field label {
    display: block;
    margin-bottom: 7px;
    color: #53645b;
    font-size: 11px;
    font-weight: 700;
}

.explore-field input,
.explore-field select {
    width: 100%;
    height: 44px;
    padding: 0 12px;
    border: 1px solid #e1e8e1;
    border-radius: 5px;
    outline: none;
    background: #fbfcfa;
    color: #263b32;
    font-family: inherit;
    font-size: 12px;
}

.explore-field input:focus,
.explore-field select:focus {
    border-color: #648a72;
}

.explore-search-btn {
    height: 44px;
    padding: 0 20px;
    border: 0;
    border-radius: 5px;
    background: #173f35;
    color: white;
    font-family: inherit;
    font-size: 11px;
    font-weight: 700;
    cursor: pointer;
    transition: .2s;
}

.explore-search-btn:hover {
    background: #285c49;
}

.explore-clear {
    grid-column: 1 / -1;
    color: #8a6a36;
    font-size: 11px;
    text-decoration: none;
}

/* RESULTS */

.explore-results-top {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    margin: 25px 0 15px;
    color: #78857e;
    font-size: 11px;
}

.explore-results-top strong {
    color: #173f35;
}

.explore-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 20px;
}

.explore-card {
    min-width: 0;
    overflow: hidden;
    background: white;
    border: 1px solid #e8eee8;
    border-radius: 8px;
    transition: .2s ease;
}

.explore-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 25px rgba(24,57,43,.07);
}

.explore-card-image {
    position: relative;
    display: block;
    height: 190px;
    overflow: hidden;
    background: #e9eee8;
}

.explore-card-image img {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform .35s;
}

.explore-card:hover .explore-card-image img {
    transform: scale(1.035);
}

.explore-category {
    position: absolute;
    left: 12px;
    top: 12px;
    padding: 7px 10px;
    background: rgba(255,255,255,.96);
    border-radius: 3px;
    color: #28513e;
    font-size: 9px;
    font-weight: 700;
}

.explore-card-body {
    padding: 18px;
}

.explore-location {
    display: flex;
    align-items: center;
    gap: 5px;
    margin-bottom: 9px;
    color: #89948c;
    font-size: 10px;
}

.explore-card-body h3 {
    margin: 0 0 8px;
    color: #173f35;
    font-family: Manrope, sans-serif;
    font-size: 17px;
    line-height: 1.4;
}

.explore-description {
    display: -webkit-box;
    min-height: 59px;
    overflow: hidden;
    line-clamp: 3;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    color: #7b8980;
    font-size: 11px;
    line-height: 1.75;
}

.explore-investment {
    margin-top: 15px;
    padding: 13px 0;
    border-top: 1px solid #edf0ec;
    border-bottom: 1px solid #edf0ec;
}

.explore-investment span {
    display: block;
    margin-bottom: 6px;
    color: #9a8661;
    font-size: 9px;
    font-weight: 700;
    letter-spacing: .8px;
}

.explore-investment strong {
    color: #173f35;
    font-family: Manrope, sans-serif;
    font-size: 13px;
}

/* BUTTONS */

.explore-card-actions {
    display: flex;
    align-items: center;
    gap: 9px;
    margin-top: 15px;
}

.explore-details-link {
    flex: 1;
    min-height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 9px;
    border-radius: 4px;
    background: #173f35;
    color: white;
    font-size: 10px;
    font-weight: 700;
    text-decoration: none;
    transition: .2s;
}

.explore-details-link:hover {
    background: #285c49;
}

.explore-save-form {
    margin: 0;
}

.explore-save-btn {
    min-height: 40px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0 12px;
    border: 1px solid #dce6dc;
    border-radius: 4px;
    background: white;
    color: #315b46;
    font-family: inherit;
    font-size: 10px;
    font-weight: 700;
    cursor: pointer;
    text-decoration: none;
    white-space: nowrap;
}

.explore-save-btn:hover {
    border-color: #315b46;
    background: #f1f6f0;
}

.explore-save-btn.is-saved {
    border-color: #d9e8dc;
    background: #edf5ee;
    color: #28613d;
}

/* EMPTY STATE */

.explore-empty {
    margin-top: 25px;
    padding: 55px 20px;
    border: 1px solid #e7eee7;
    border-radius: 9px;
    background: white;
    text-align: center;
}

.explore-empty-icon {
    display: grid;
    place-items: center;
    width: 48px;
    height: 48px;
    margin: 0 auto 15px;
    border-radius: 50%;
    background: #eff5ef;
    color: #315b46;
    font-size: 22px;
}

.explore-empty h3 {
    margin: 0 0 9px;
    color: #173f35;
    font-family: Manrope, sans-serif;
    font-size: 19px;
}

.explore-empty p {
    max-width: 430px;
    margin: 0 auto 18px;
    color: #7b8980;
    font-size: 12px;
    line-height: 1.8;
}

.explore-empty a {
    display: inline-block;
    padding: 11px 18px;
    border-radius: 4px;
    background: #173f35;
    color: white;
    font-size: 11px;
    text-decoration: none;
}

/* RESPONSIVE */

@media (max-width: 900px) {
    .explore-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 650px) {
    .explore-hero {
        padding: 48px 0;
    }

    .explore-heading {
        align-items: flex-start;
        flex-direction: column;
    }

    .explore-filter {
        grid-template-columns: 1fr;
    }

    .explore-clear {
        grid-column: auto;
    }

    .explore-grid {
        grid-template-columns: 1fr;
    }

    .explore-card-image {
        height: 210px;
    }

    .explore-results-top {
        flex-direction: column;
    }

    .explore-directory {
        padding-top: 40px;
    }
}

@media (max-width: 380px) {
    .explore-card-actions {
        flex-direction: column;
        align-items: stretch;
    }

    .explore-save-btn {
        width: 100%;
    }
}

</style>

<div class="explore-premium">

    <!-- HERO -->

    <section class="explore-hero">

        <div class="container explore-hero-inner">

            <div>

                <span class="explore-eyebrow">
                    <span></span>
                    FRANCHISE NEPAL DIRECTORY
                </span>

                <h1>
                    Find the right opportunity.
                    <span>Build your future.</span>
                </h1>

                <p>
                    Explore business opportunities across Nepal.
                    Compare franchise concepts, understand investment
                    requirements and discover your next move.
                </p>

                <span class="explore-hero-note">
                    Discover. Evaluate. Apply.
                </span>

            </div>

            <div class="explore-hero-symbol">✦</div>

        </div>

    </section>

    <!-- DIRECTORY -->

    <section class="explore-directory" id="franchise-directory">

        <div class="container">

            <div class="explore-heading">

                <div>

                    <span class="explore-label">
                        EXPLORE THE MARKETPLACE
                    </span>

                    <h2>Available franchise opportunities</h2>

                    <p>
                        Find business concepts that match your interests,
                        goals and investment plans.
                    </p>

                </div>

                <div class="explore-count">
                    <strong><?= count($franchises) ?></strong>
                    <span>OPPORTUNITIES FOUND</span>
                </div>

            </div>

            <!-- SEARCH -->

            <form
                method="GET"
                action="<?= e(url('pages/explore.php')) ?>"
                class="explore-filter"
            >

                <div class="explore-field">

                    <label for="search">Search opportunities</label>

                    <input
                        type="search"
                        id="search"
                        name="search"
                        placeholder="Search brand, industry or location..."
                        value="<?= e($search) ?>"
                    >

                </div>

                <div class="explore-field">

                    <label for="category">Select industry</label>

                    <select id="category" name="category">

                        <option value="">All industries</option>

                        <?php foreach ($categories as $category): ?>

                            <option
                                value="<?= e($category) ?>"
                                <?= $selectedCategory === $category ? 'selected' : '' ?>
                            >
                                <?= e($category) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <button type="submit" class="explore-search-btn">
                    Search opportunities ↗
                </button>

                <?php if ($search !== '' || $selectedCategory !== ''): ?>

                    <a
                        href="<?= e(url('pages/explore.php')) ?>"
                        class="explore-clear"
                    >
                        Clear filters ×
                    </a>

                <?php endif; ?>

            </form>

            <!-- RESULTS -->

            <?php if ($error !== ''): ?>

                <div class="explore-empty">

                    <div class="explore-empty-icon">!</div>

                    <h3>We couldn't load opportunities.</h3>

                    <p><?= e($error) ?></p>

                    <a href="<?= e(url('pages/explore.php')) ?>">
                        Try again
                    </a>

                </div>

            <?php elseif (empty($franchises)): ?>

                <div class="explore-empty">

                    <div class="explore-empty-icon">⌕</div>

                    <h3>No matching franchises found.</h3>

                    <p>
                        Try a different keyword or select another industry
                        to discover available opportunities.
                    </p>

                    <a href="<?= e(url('pages/explore.php')) ?>">
                        View all franchises
                    </a>

                </div>

            <?php else: ?>

                <div class="explore-results-top">

                    <span>
                        Showing <strong><?= count($franchises) ?></strong>
                        opportunities
                    </span>

                    <span>Explore the possibilities</span>

                </div>

                <div class="explore-grid">

                    <?php foreach ($franchises as $franchise): ?>

                        <?php

                        $franchiseId = (int) $franchise['id'];

                        $investmentMin = formatInvestment(
                            $franchise['investment_min'] ?? null
                        );

                        $investmentMax = formatInvestment(
                            $franchise['investment_max'] ?? null
                        );

                        if ($investmentMin && $investmentMax) {
                            $investmentText = $investmentMin . ' – ' . $investmentMax;
                        } elseif ($investmentMin) {
                            $investmentText = 'From ' . $investmentMin;
                        } elseif ($investmentMax) {
                            $investmentText = 'Up to ' . $investmentMax;
                        } else {
                            $investmentText = 'Contact for pricing';
                        }

                        $image = franchiseImage($franchise);

                        $detailsUrl = url(
                            'pages/details.php?id=' . $franchiseId
                        );

                        $isSaved = in_array($franchiseId, $savedIds, true);

                        ?>

                        <article class="explore-card">

                            <a
                                href="<?= e($detailsUrl) ?>"
                                class="explore-card-image"
                            >

                                <img
                                    src="<?= e($image) ?>"
                                    alt="<?= e($franchise['name']) ?>"
                                    loading="lazy"
                                >

                                <span class="explore-category">
                                    <?= e($franchise['category'] ?? 'Franchise') ?>
                                </span>

                            </a>

                            <div class="explore-card-body">

                                <div class="explore-location">
                                    <span>⌖</span>
                                    <?= e($franchise['location'] ?? 'Nepal') ?>
                                </div>

                                <h3><?= e($franchise['name']) ?></h3>

                                <p class="explore-description">
                                    <?= e(
                                        $franchise['description']
                                        ?: 'Explore this franchise opportunity and discover its business potential.'
                                    ) ?>
                                </p>

                                <div class="explore-investment">

                                    <span>ESTIMATED INVESTMENT</span>

                                    <strong><?= e($investmentText) ?></strong>

                                </div>

                                <div class="explore-card-actions">

                                    <a
                                        href="<?= e($detailsUrl) ?>"
                                        class="explore-details-link"
                                    >
                                        View Details ↗
                                    </a>

                                    <?php if ($userId): ?>

                                        <form
                                            method="POST"
                                            action="<?= e($detailsUrl) ?>"
                                            class="explore-save-form"
                                        >

                                            <?php
                                            if (function_exists('csrf_field')) {
                                                echo csrf_field();
                                            }
                                            ?>

                                            <input
                                                type="hidden"
                                                name="toggle_saved"
                                                value="1"
                                            >

                                            <button
                                                type="submit"
                                                class="explore-save-btn <?= $isSaved ? 'is-saved' : '' ?>"
                                            >
                                                <?= $isSaved ? '♥ Saved' : '♡ Save' ?>
                                            </button>

                                        </form>

                                    <?php else: ?>

                                        <a
                                            href="<?= e(url('login.php')) ?>"
                                            class="explore-save-btn"
                                            style="display:flex;align-items:center;text-decoration:none;"
                                        >
                                            ♡ Save
                                        </a>

                                    <?php endif; ?>

                                </div>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </div>

    </section>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
