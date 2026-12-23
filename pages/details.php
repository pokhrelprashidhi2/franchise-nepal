
<?php

require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Franchise Details | Franchise Nepal';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    header('Location: ' . url('pages/explore.php'));
    exit;
}

$stmt = db()->prepare("
    SELECT *
    FROM franchises
    WHERE id = ? AND status = 'active'
    LIMIT 1
");

$stmt->execute([$id]);
$franchise = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$franchise) {
    http_response_code(404);
    exit('Franchise not found.');
}

$user = function_exists('currentUser') ? currentUser() : null;
$userId = $user['id'] ?? null;

/* SAVE / UNSAVE FRANCHISE */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_saved'])) {

    if (!$userId) {
        header('Location: ' . url('login.php'));
        exit;
    }

    if (function_exists('csrf_check')) {
        csrf_check();
    }

    $checkStmt = db()->prepare("
        SELECT id
        FROM saved_franchises
        WHERE user_id = ? AND franchise_id = ?
        LIMIT 1
    ");

    $checkStmt->execute([$userId, $id]);
    $savedId = $checkStmt->fetchColumn();

    if ($savedId) {
        $deleteStmt = db()->prepare("
            DELETE FROM saved_franchises
            WHERE id = ?
        ");

        $deleteStmt->execute([$savedId]);

    } else {
        $insertStmt = db()->prepare("
            INSERT INTO saved_franchises (user_id, franchise_id)
            VALUES (?, ?)
        ");

        $insertStmt->execute([$userId, $id]);
    }

    header('Location: ' . url('pages/details.php?id=' . $id));
    exit;
}

/* IMAGE HANDLING */

function detailsFallbackImage(string $category, string $name): string
{
    $value = strtolower($category . ' ' . $name);

    $images = [
        'coffee' => 'photo-1445116572660-236099ec97a0',
        'cafe' => 'photo-1554118811-1e0d58224f24',
        'restaurant' => 'photo-1414235077428-338989a2e8c0',
        'food' => 'photo-1504674900247-0877df9cc836',
        'education' => 'photo-1509062522246-3755977927d7',
        'academy' => 'photo-1509062522246-3755977927d7',
        'fashion' => 'photo-1483985988355-763728e1935b',
        'beauty' => 'photo-1560066984-138dadb4c035',
        'gym' => 'photo-1534438327276-14e5300c3a48',
        'fitness' => 'photo-1534438327276-14e5300c3a48',
        'grocery' => 'photo-1542838132-92c53300491e',
        'technology' => 'photo-1498050108023-c5249f4df085',
        'default' => 'photo-1497366754035-f200968a6e72'
    ];

    foreach ($images as $keyword => $photo) {
        if ($keyword !== 'default' && strpos($value, $keyword) !== false) {
            return 'https://images.unsplash.com/' . $photo . '?auto=format&fit=crop&w=1200&q=85';
        }
    }

    return 'https://images.unsplash.com/' . $images['default'] . '?auto=format&fit=crop&w=1200&q=85';
}

$image = trim($franchise['image'] ?? '');

if ($image !== '' && filter_var($image, FILTER_VALIDATE_URL)) {

    $scheme = strtolower((string) parse_url($image, PHP_URL_SCHEME));

    $imageUrl = in_array($scheme, ['http', 'https'], true)
        ? $image
        : detailsFallbackImage(
            $franchise['category'] ?? '',
            $franchise['name'] ?? ''
        );

} elseif ($image !== '') {

    $filename = basename(str_replace('\\', '/', $image));
    $imagePath = __DIR__ . '/../assets/images/' . $filename;

    $imageUrl = ($filename !== '' && is_file($imagePath))
        ? url('assets/images/' . rawurlencode($filename))
        : detailsFallbackImage(
            $franchise['category'] ?? '',
            $franchise['name'] ?? ''
        );

} else {

    $imageUrl = detailsFallbackImage(
        $franchise['category'] ?? '',
        $franchise['name'] ?? ''
    );
}

/* INVESTMENT FORMATTING */

function detailsInvestment($amount): string
{
    if ($amount === null || $amount === '') {
        return '';
    }

    return 'NPR ' . number_format((float) $amount / 100000, 1) . ' Lakhs';
}

$investmentMin = detailsInvestment($franchise['investment_min'] ?? null);
$investmentMax = detailsInvestment($franchise['investment_max'] ?? null);

if ($investmentMin && $investmentMax) {
    $investmentText = $investmentMin . ' – ' . $investmentMax;
} elseif ($investmentMin) {
    $investmentText = 'From ' . $investmentMin;
} elseif ($investmentMax) {
    $investmentText = 'Up to ' . $investmentMax;
} else {
    $investmentText = 'Contact for pricing';
}

/* CHECK SAVED FRANCHISE */

$isSaved = false;

if ($userId) {
    try {
        $savedStmt = db()->prepare("
            SELECT id
            FROM saved_franchises
            WHERE user_id = ? AND franchise_id = ?
            LIMIT 1
        ");

        $savedStmt->execute([$userId, $id]);
        $isSaved = (bool) $savedStmt->fetchColumn();

    } catch (PDOException $e) {
        error_log($e->getMessage());
    }
}

require_once __DIR__ . '/../includes/header.php';

?>

<div class="details-page">

    <div class="details-container">

        <!-- BREADCRUMB -->

        <div class="details-breadcrumb">
            <a href="<?= e(url('index.php')) ?>">Home</a>
            <span>/</span>
            <a href="<?= e(url('pages/explore.php')) ?>">Explore Franchises</a>
            <span>/</span>
            <strong>Details</strong>
        </div>

        <!-- HEADING -->

        <div class="details-heading">

            <div class="details-heading-content">

                <span class="details-category">
                    <?= e($franchise['category'] ?? 'Franchise') ?>
                </span>

                <h1><?= e($franchise['name'] ?? 'Franchise') ?></h1>

                <div class="details-location">
                    <span>⌖</span>
                    <?= e($franchise['location'] ?? 'Location not specified') ?>
                </div>

            </div>

            <div class="details-actions">

                <?php if ($userId): ?>

                    <form method="POST" action="">
                        <?php if (function_exists('csrf_field')) echo csrf_field(); ?>

                        <input type="hidden" name="toggle_saved" value="1">

                        <button class="details-btn" type="submit">
                            <?= $isSaved ? '♥ Saved' : '♡ Save Franchise' ?>
                        </button>
                    </form>

                <?php else: ?>

                    <a class="details-btn"
                       href="<?= e(url('login.php')) ?>">
                        ♡ Save Franchise
                    </a>

                <?php endif; ?>

            </div>

        </div>

        <!-- MAIN CONTENT -->

        <div class="details-layout">

            <section class="details-main">

                <div class="details-image-wrapper">

                    <img
                        class="details-image"
                        src="<?= e($imageUrl) ?>"
                        alt="<?= e($franchise['name']) ?>"
                    >

                    <span class="details-image-label">
                        Franchise Opportunity
                    </span>

                </div>

                <!-- DESCRIPTION -->

                <div class="details-card">

                    <span class="details-card-label">ABOUT THE BUSINESS</span>

                    <h2>About this Franchise</h2>

                    <div class="details-description">
                        <?= nl2br(e(
                            $franchise['description']
                            ?: 'Contact the franchise owner for more information about this opportunity.'
                        )) ?>
                    </div>

                </div>

                <!-- INFORMATION -->

                <div class="details-card">

                    <span class="details-card-label">KEY INFORMATION</span>

                    <h2>Franchise Information</h2>

                    <div class="details-info-list">

                        <div class="details-info-item">
                            <span>Business Category</span>
                            <strong><?= e($franchise['category'] ?? 'Not specified') ?></strong>
                        </div>

                        <div class="details-info-item">
                            <span>Available Location</span>
                            <strong><?= e($franchise['location'] ?? 'Not specified') ?></strong>
                        </div>

                        <div class="details-info-item">
                            <span>Investment Range</span>
                            <strong><?= e($investmentText) ?></strong>
                        </div>

                        <div class="details-info-item">
                            <span>Listing Status</span>
                            <strong class="details-status">Available</strong>
                        </div>

                    </div>

                </div>

            </section>

            <!-- SIDEBAR -->

            <aside class="details-sidebar">

                <div class="details-investment">

                    <span class="details-sidebar-label">
                        INVESTMENT OVERVIEW
                    </span>

                    <h2>Start your business journey</h2>

                    <div class="details-price-label">
                        Estimated Investment
                    </div>

                    <div class="details-price">
                        <?= e($investmentText) ?>
                    </div>

                    <p class="details-investment-note">
                        Investment requirements may vary. Contact the franchise
                        owner for complete details.
                    </p>

                    <hr class="details-divider">

                    <div class="details-sidebar-info">
                        <span>Industry</span>
                        <strong><?= e($franchise['category'] ?? 'Not specified') ?></strong>
                    </div>

                    <div class="details-sidebar-info">
                        <span>Location</span>
                        <strong><?= e($franchise['location'] ?? 'Not specified') ?></strong>
                    </div>

                    <a
                        class="details-btn details-btn-primary"
                        href="<?= e(url('pages/apply.php?id=' . (int) $franchise['id'])) ?>"
                    >
                        Apply for Franchise <span>↗</span>
                    </a>

                    <a
                        class="details-btn details-btn-secondary"
                        href="<?= e(url('pages/explore.php')) ?>"
                    >
                        Browse More Franchises
                    </a>

                    <div class="details-contact">
                        <span>Need more information?</span>
                        Submit an application to express your interest in this
                        business opportunity.
                    </div>

                </div>

            </aside>

        </div>

    </div>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
