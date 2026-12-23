
<?php

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

// Administrator-only access
requireAdmin();

$pageTitle = 'Manage Franchises | Franchise Nepal';

$pdo = db();

$errors = [];
$editing = null;
$franchises = [];

$emptyForm = [
    'id' => 0,
    'name' => '',
    'category' => '',
    'description' => '',
    'investment_min' => '',
    'investment_max' => '',
    'location' => '',
    'image' => ''
];

$formData = $emptyForm;

/*
|--------------------------------------------------------------------------
| Handle form submissions
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrf()) {

        $errors[] = 'Invalid form submission. Please refresh and try again.';

    } else {

        $action = $_POST['action'] ?? '';

        try {

            /*
            |--------------------------------------------------------------------------
            | SAVE / ADD / EDIT FRANCHISE
            |--------------------------------------------------------------------------
            */

            if ($action === 'save') {

                $id = (int) ($_POST['id'] ?? 0);

                $name = trim($_POST['name'] ?? '');
                $category = trim($_POST['category'] ?? '');
                $description = trim($_POST['description'] ?? '');
                $location = trim($_POST['location'] ?? '');

                $image = trim($_POST['existing_image'] ?? '');

                $minInput = trim($_POST['investment_min'] ?? '');
                $maxInput = trim($_POST['investment_max'] ?? '');

                $investmentMin = $minInput !== '' ? (float) $minInput : null;
                $investmentMax = $maxInput !== '' ? (float) $maxInput : null;

                $formData = [
                    'id' => $id,
                    'name' => $name,
                    'category' => $category,
                    'description' => $description,
                    'investment_min' => $minInput,
                    'investment_max' => $maxInput,
                    'location' => $location,
                    'image' => $image
                ];

                if ($name === '' || $category === '') {
                    $errors[] = 'Franchise name and category are required.';
                }

                if (
                    ($investmentMin !== null && $investmentMin < 0) ||
                    ($investmentMax !== null && $investmentMax < 0) ||
                    (
                        $investmentMin !== null &&
                        $investmentMax !== null &&
                        $investmentMin > $investmentMax
                    )
                ) {
                    $errors[] = 'Please enter a valid investment range.';
                }

                /*
                |--------------------------------------------------------------------------
                | IMAGE UPLOAD
                |--------------------------------------------------------------------------
                */

                if (
                    isset($_FILES['image']) &&
                    $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE
                ) {

                    if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {

                        $errors[] = 'Image upload failed. Please try again.';

                    } elseif ($_FILES['image']['size'] > 5 * 1024 * 1024) {

                        $errors[] = 'Image must be smaller than 5 MB.';

                    } else {

                        $tmpFile = $_FILES['image']['tmp_name'];

                        $imageInfo = @getimagesize($tmpFile);

                        $allowedTypes = [
                            IMAGETYPE_JPEG => 'jpg',
                            IMAGETYPE_PNG => 'png',
                            IMAGETYPE_WEBP => 'webp',
                            IMAGETYPE_GIF => 'gif'
                        ];

                        if (
                            !$imageInfo ||
                            !isset($allowedTypes[$imageInfo[2]])
                        ) {

                            $errors[] = 'Please upload a valid JPG, PNG, WEBP or GIF image.';

                        } else {

                            $uploadDir = __DIR__ . '/../assets/images/franchises/';

                            if (
                                !is_dir($uploadDir) &&
                                !mkdir($uploadDir, 0755, true)
                            ) {

                                $errors[] = 'Could not create the franchise image folder.';

                            } else {

                                $filename = bin2hex(random_bytes(12)) .
                                    '.' . $allowedTypes[$imageInfo[2]];

                                if (
                                    move_uploaded_file(
                                        $tmpFile,
                                        $uploadDir . $filename
                                    )
                                ) {

                                    $image = 'assets/images/franchises/' . $filename;

                                    $formData['image'] = $image;

                                } else {

                                    $errors[] = 'Could not save the uploaded image.';

                                }
                            }
                        }
                    }
                }

                /*
                |--------------------------------------------------------------------------
                | SAVE TO DATABASE
                |--------------------------------------------------------------------------
                */

                if (!$errors) {

                    if ($id > 0) {

                        $check = $pdo->prepare(
                            'SELECT id FROM franchises WHERE id = ?'
                        );

                        $check->execute([$id]);

                        if (!$check->fetch()) {

                            $errors[] = 'Franchise not found.';

                        } else {

                            $stmt = $pdo->prepare(
                                'UPDATE franchises
                                 SET name = ?,
                                     category = ?,
                                     description = ?,
                                     investment_min = ?,
                                     investment_max = ?,
                                     location = ?,
                                     image = ?
                                 WHERE id = ?'
                            );

                            $stmt->execute([
                                $name,
                                $category,
                                $description,
                                $investmentMin,
                                $investmentMax,
                                $location,
                                $image,
                                $id
                            ]);
                        }

                    } else {

                        $stmt = $pdo->prepare(
                            "INSERT INTO franchises
                            (
                                name,
                                category,
                                description,
                                investment_min,
                                investment_max,
                                location,
                                image,
                                status
                            )
                            VALUES (?, ?, ?, ?, ?, ?, ?, 'active')"
                        );

                        $stmt->execute([
                            $name,
                            $category,
                            $description,
                            $investmentMin,
                            $investmentMax,
                            $location,
                            $image
                        ]);
                    }

                    if (!$errors) {

                        header(
                            'Location: ' . BASE_URL .
                            '/admin/franchises.php?saved=1'
                        );

                        exit;
                    }
                }
            }

            /*
            |--------------------------------------------------------------------------
            | ACTIVATE / DEACTIVATE
            |--------------------------------------------------------------------------
            */

            elseif ($action === 'toggle') {

                $id = (int) ($_POST['id'] ?? 0);

                if ($id <= 0) {

                    $errors[] = 'Invalid franchise selected.';

                } else {

                    $stmt = $pdo->prepare(
                        "UPDATE franchises
                         SET status = CASE
                             WHEN status = 'active' THEN 'inactive'
                             ELSE 'active'
                         END
                         WHERE id = ?"
                    );

                    $stmt->execute([$id]);

                    if ($stmt->rowCount() === 0) {
                        $check = $pdo->prepare(
                            'SELECT id FROM franchises WHERE id = ?'
                        );
                        $check->execute([$id]);

                        if (!$check->fetch()) {
                            $errors[] = 'Franchise not found.';
                        }
                    }

                    if (!$errors) {
                        header(
                            'Location: ' . BASE_URL .
                            '/admin/franchises.php?status_updated=1'
                        );
                        exit;
                    }
                }
            }

            /*
            |--------------------------------------------------------------------------
            | DELETE FRANCHISE
            |--------------------------------------------------------------------------
            */

            elseif ($action === 'delete') {

                $id = (int) ($_POST['id'] ?? 0);

                if ($id <= 0) {

                    $errors[] = 'Invalid franchise selected.';

                } else {

                    $stmt = $pdo->prepare(
                        'DELETE FROM franchises WHERE id = ?'
                    );

                    $stmt->execute([$id]);

                    if ($stmt->rowCount() === 0) {
                        $errors[] = 'Franchise not found.';
                    } else {
                        header(
                            'Location: ' . BASE_URL .
                            '/admin/franchises.php?deleted=1'
                        );
                        exit;
                    }
                }
            }

            else {
                $errors[] = 'Invalid action.';
            }

        } catch (PDOException $e) {

            error_log($e->getMessage());

            if ($action === 'delete') {

                $errors[] = 'This franchise could not be deleted. It may have existing applications. Try deactivating it instead.';

            } else {

                $errors[] = 'A database error occurred. Please check your information and try again.';

            }
        }
    }
}

/*
|--------------------------------------------------------------------------
| LOAD FRANCHISE FOR EDITING
|--------------------------------------------------------------------------
*/

if (isset($_GET['edit'])) {

    $editId = (int) $_GET['edit'];

    if ($editId > 0) {

        $stmt = $pdo->prepare(
            'SELECT * FROM franchises WHERE id = ?'
        );

        $stmt->execute([$editId]);

        $editing = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

        if ($editing) {

            $formData = array_merge($emptyForm, $editing);

        } else {

            $errors[] = 'Franchise not found.';

        }
    }
}

/*
|--------------------------------------------------------------------------
| LOAD ALL FRANCHISES
|--------------------------------------------------------------------------
*/

try {

    $franchises = $pdo->query(
        'SELECT * FROM franchises ORDER BY id DESC'
    )->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    error_log($e->getMessage());

    $errors[] = 'Could not load franchise listings.';

}

$totalFranchises = count($franchises);

$activeFranchises = count(array_filter(
    $franchises,
    fn($f) => $f['status'] === 'active'
));

$inactiveFranchises = $totalFranchises - $activeFranchises;

/*
|--------------------------------------------------------------------------
| IMAGE URL HELPER
|--------------------------------------------------------------------------
*/

function franchiseImageUrl($image)
{
    if (!$image) {
        return '';
    }

    if (preg_match('/^https?:\/\//i', $image)) {
        return $image;
    }

    return BASE_URL . '/' . ltrim($image, '/');
}

require_once __DIR__ . '/../includes/header.php';

?>

<style>

.admin-franchises {
    background: #f7f9f7;
    min-height: 75vh;
    padding: 45px 0 75px;
}

.admin-franchises h1,
.admin-franchises h2 {
    color: #173f35;
}

.franchise-page-heading {
    margin-bottom: 28px;
}

.franchise-page-heading h1 {
    font-size: 30px;
    margin: 0 0 8px;
}

.franchise-page-heading p {
    color: #748078;
    margin: 0;
}

.franchise-stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 18px;
    margin-bottom: 30px;
}

.franchise-stat {
    background: #fff;
    border: 1px solid #e8eee9;
    border-radius: 13px;
    padding: 21px 23px;
}

.franchise-stat strong {
    display: block;
    color: #173f35;
    font-size: 27px;
}

.franchise-stat span {
    color: #7a867e;
    font-size: 13px;
}

.franchise-admin-card {
    background: #fff;
    border: 1px solid #e7eee8;
    border-radius: 15px;
    padding: 28px;
    margin-bottom: 30px;
    box-shadow: 0 7px 25px rgba(20, 55, 42, .035);
}

.franchise-admin-card h2 {
    font-size: 20px;
    margin: 0 0 22px;
}

.franchise-form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 17px 20px;
}

.franchise-form-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.franchise-form-group.full {
    grid-column: 1 / -1;
}

.franchise-form-group label {
    color: #354c40;
    font-size: 13px;
    font-weight: 600;
}

.franchise-form-group input,
.franchise-form-group textarea {
    width: 100%;
    box-sizing: border-box;
    padding: 12px 14px;
    border: 1px solid #dce5dd;
    border-radius: 8px;
    outline: none;
    color: #34483c;
    font: inherit;
    font-size: 13px;
    background: #fff;
}

.franchise-form-group input:focus,
.franchise-form-group textarea:focus {
    border-color: #173f35;
    box-shadow: 0 0 0 3px rgba(23, 63, 53, .08);
}

.franchise-form-group textarea {
    resize: vertical;
    min-height: 105px;
}

.franchise-form-group small {
    color: #78857d;
    font-size: 12px;
}

.franchise-image-preview {
    width: 190px;
    height: 135px;
    object-fit: cover;
    border-radius: 10px;
    border: 1px solid #e2e9e3;
    margin-top: 8px;
}

.franchise-image-preview[hidden] {
    display: none;
}

.franchise-form-actions {
    display: flex;
    align-items: center;
    gap: 15px;
    margin-top: 22px;
    flex-wrap: wrap;
}

.franchise-primary-btn {
    background: #173f35;
    color: #fff;
    border: none;
    padding: 12px 21px;
    border-radius: 8px;
    font-weight: 600;
    font-size: 13px;
    cursor: pointer;
}

.franchise-primary-btn:hover {
    background: #245b49;
}

.franchise-cancel {
    color: #77847b;
    text-decoration: none;
    font-size: 13px;
}

.franchise-table-card {
    background: #fff;
    border: 1px solid #e7eee8;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 7px 25px rgba(20, 55, 42, .035);
}

.franchise-table-heading {
    padding: 23px 25px;
    border-bottom: 1px solid #edf1ed;
}

.franchise-table-heading h2 {
    margin: 0;
    font-size: 20px;
}

.franchise-table-scroll {
    overflow-x: auto;
}

.franchise-admin-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 950px;
}

.franchise-admin-table th {
    background: #f2f6f2;
    color: #58675e;
    text-align: left;
    text-transform: uppercase;
    letter-spacing: .4px;
    font-size: 11px;
    padding: 15px;
    white-space: nowrap;
}

.franchise-admin-table td {
    padding: 16px 15px;
    border-bottom: 1px solid #edf1ed;
    color: #536158;
    font-size: 13px;
    vertical-align: middle;
}

.franchise-admin-table tr:last-child td {
    border-bottom: none;
}

.franchise-table-name {
    color: #173f35;
    font-weight: 700;
}

.franchise-table-investment {
    white-space: nowrap;
}

.franchise-admin-status {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 30px;
    font-size: 11px;
    font-weight: 700;
}

.franchise-admin-status.active {
    background: #e5f5e9;
    color: #287b43;
}

.franchise-admin-status.inactive {
    background: #f1eeee;
    color: #777;
}

.franchise-action-links {
    display: flex;
    align-items: center;
    gap: 9px;
    flex-wrap: wrap;
}

.franchise-action-links a,
.franchise-action-links button {
    border: none;
    background: none;
    padding: 5px 0;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
}

.franchise-edit-link {
    color: #23634d;
}

.franchise-toggle-btn {
    color: #a36b13;
}

.franchise-delete-btn {
    color: #b83b3b;
}

.franchise-action-links form {
    margin: 0;
}

.franchise-admin-alert {
    padding: 13px 16px;
    border-radius: 9px;
    margin-bottom: 17px;
    font-size: 13px;
}

.franchise-admin-alert.success {
    background: #e6f5e9;
    color: #287b43;
}

.franchise-admin-alert.error {
    background: #fdeaea;
    color: #b83b3b;
}

.franchise-empty {
    text-align: center;
    padding: 45px 20px;
    color: #78857d;
}

@media(max-width: 700px) {

    .franchise-stats {
        grid-template-columns: 1fr;
        gap: 12px;
    }

    .franchise-form-grid {
        grid-template-columns: 1fr;
    }

    .franchise-form-group.full {
        grid-column: auto;
    }

    .franchise-admin-card {
        padding: 20px;
    }

    .franchise-page-heading h1 {
        font-size: 25px;
    }

}

</style>

<div class="admin-franchises">

    <div class="container">

        <div class="franchise-page-heading">

            <h1>Manage Franchises</h1>

            <p>
                Add, edit and manage business opportunities on Franchise Nepal.
            </p>

        </div>

        <?php if (isset($_GET['saved'])): ?>

            <div class="franchise-admin-alert success">
                Franchise saved successfully.
            </div>

        <?php endif; ?>

        <?php if (isset($_GET['status_updated'])): ?>

            <div class="franchise-admin-alert success">
                Franchise status updated successfully.
            </div>

        <?php endif; ?>

        <?php if (isset($_GET['deleted'])): ?>

            <div class="franchise-admin-alert success">
                Franchise deleted successfully.
            </div>

        <?php endif; ?>

        <?php foreach ($errors as $error): ?>

            <div class="franchise-admin-alert error">
                <?= e($error) ?>
            </div>

        <?php endforeach; ?>

        <!-- STATISTICS -->

        <div class="franchise-stats">

            <div class="franchise-stat">
                <strong><?= $totalFranchises ?></strong>
                <span>Total Franchises</span>
            </div>

            <div class="franchise-stat">
                <strong><?= $activeFranchises ?></strong>
                <span>Active Listings</span>
            </div>

            <div class="franchise-stat">
                <strong><?= $inactiveFranchises ?></strong>
                <span>Inactive Listings</span>
            </div>

        </div>

        <!-- ADD / EDIT FORM -->

        <div class="franchise-admin-card">

            <h2>
                <?= $editing ? 'Edit Franchise' : 'Add New Franchise' ?>
            </h2>

            <form method="POST" enctype="multipart/form-data">

                <?= csrfField() ?>

                <input type="hidden" name="action" value="save">

                <input
                    type="hidden"
                    name="id"
                    value="<?= (int) ($formData['id'] ?? 0) ?>"
                >

                <input
                    type="hidden"
                    name="existing_image"
                    value="<?= e($formData['image'] ?? '') ?>"
                >

                <div class="franchise-form-grid">

                    <div class="franchise-form-group">

                        <label>Franchise Name *</label>

                        <input
                            type="text"
                            name="name"
                            required
                            value="<?= e($formData['name'] ?? '') ?>"
                            placeholder="Enter franchise name"
                        >

                    </div>

                    <div class="franchise-form-group">

                        <label>Category *</label>

                        <input
                            type="text"
                            name="category"
                            required
                            value="<?= e($formData['category'] ?? '') ?>"
                            placeholder="e.g. Food, Education, Retail"
                        >

                    </div>

                    <div class="franchise-form-group full">

                        <label>Description</label>

                        <textarea
                            name="description"
                            placeholder="Describe the franchise opportunity..."
                        ><?= e($formData['description'] ?? '') ?></textarea>

                    </div>

                    <div class="franchise-form-group">

                        <label>Minimum Investment (NPR)</label>

                        <input
                            type="number"
                            name="investment_min"
                            min="0"
                            step="0.01"
                            value="<?= e((string) ($formData['investment_min'] ?? '')) ?>"
                            placeholder="e.g. 500000"
                        >

                    </div>

                    <div class="franchise-form-group">

                        <label>Maximum Investment (NPR)</label>

                        <input
                            type="number"
                            name="investment_max"
                            min="0"
                            step="0.01"
                            value="<?= e((string) ($formData['investment_max'] ?? '')) ?>"
                            placeholder="e.g. 2000000"
                        >

                    </div>

                    <div class="franchise-form-group">

                        <label>Location</label>

                        <input
                            type="text"
                            name="location"
                            value="<?= e($formData['location'] ?? '') ?>"
                            placeholder="e.g. Kathmandu, Nepal"
                        >

                    </div>

                    <!-- IMAGE UPLOAD -->

                    <div class="franchise-form-group full">

                        <label>Upload Franchise Image</label>

                        <input
                            type="file"
                            name="image"
                            id="franchiseImage"
                            accept=".jpg,.jpeg,.png,.webp,.gif,image/jpeg,image/png,image/webp,image/gif"
                        >

                        <small>
                            Choose a JPG, PNG, WEBP or GIF image. Maximum size: 5 MB.
                        </small>

                        <?php if (!empty($formData['image'])): ?>

                            <p style="margin:8px 0 0;font-size:13px;color:#536158;">
                                Current image:
                            </p>

                            <img
                                src="<?= e(franchiseImageUrl($formData['image'])) ?>"
                                alt="Current franchise image"
                                class="franchise-image-preview"
                            >

                        <?php endif; ?>

                        <img
                            id="imagePreview"
                            class="franchise-image-preview"
                            alt="New image preview"
                            hidden
                        >

                    </div>

                </div>

                <div class="franchise-form-actions">

                    <button
                        type="submit"
                        class="franchise-primary-btn"
                    >
                        <?= $editing ? 'Save Changes' : 'Add Franchise' ?>
                    </button>

                    <?php if ($editing): ?>

                        <a
                            class="franchise-cancel"
                            href="<?= e(url('admin/franchises.php')) ?>"
                        >
                            Cancel Editing
                        </a>

                    <?php endif; ?>

                </div>

            </form>

        </div>

        <!-- FRANCHISE TABLE -->

        <div class="franchise-table-card">

            <div class="franchise-table-heading">
                <h2>All Franchise Listings</h2>
            </div>

            <?php if (empty($franchises)): ?>

                <div class="franchise-empty">
                    No franchises added yet. Add your first franchise above.
                </div>

            <?php else: ?>

                <div class="franchise-table-scroll">

                    <table class="franchise-admin-table">

                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Image</th>
                                <th>Franchise</th>
                                <th>Category</th>
                                <th>Investment Range</th>
                                <th>Location</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php foreach ($franchises as $franchise): ?>

                            <tr>

                                <td>
                                    <?= (int) $franchise['id'] ?>
                                </td>

                                <td>

                                    <?php if (!empty($franchise['image'])): ?>

                                        <img
                                            src="<?= e(franchiseImageUrl($franchise['image'])) ?>"
                                            alt="<?= e($franchise['name']) ?>"
                                            style="width:65px;height:50px;object-fit:cover;border-radius:7px;"
                                        >

                                    <?php else: ?>

                                        <span style="color:#999;">No image</span>

                                    <?php endif; ?>

                                </td>

                                <td>
                                    <span class="franchise-table-name">
                                        <?= e($franchise['name']) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= e($franchise['category']) ?>
                                </td>

                                <td class="franchise-table-investment">

                                    <?php

                                    $min = $franchise['investment_min'];
                                    $max = $franchise['investment_max'];

                                    if ($min !== null && $max !== null) {

                                        echo 'NPR ' .
                                            e(number_format((float) $min)) .
                                            ' - ' .
                                            e(number_format((float) $max));

                                    } elseif ($min !== null) {

                                        echo 'From NPR ' .
                                            e(number_format((float) $min));

                                    } elseif ($max !== null) {

                                        echo 'Up to NPR ' .
                                            e(number_format((float) $max));

                                    } else {

                                        echo 'Not specified';

                                    }

                                    ?>

                                </td>

                                <td>
                                    <?= e($franchise['location'] ?? '—') ?>
                                </td>

                                <td>

                                    <span class="franchise-admin-status <?= ($franchise['status'] ?? '') === 'active' ? 'active' : 'inactive' ?>">
                                        <?= e(ucfirst($franchise['status'] ?? 'inactive')) ?>
                                    </span>

                                </td>

                                <td>

                                    <div class="franchise-action-links">

                                        <a
                                            class="franchise-edit-link"
                                            href="<?= e(url('admin/franchises.php?edit=' . (int) $franchise['id'])) ?>"
                                        >
                                            Edit
                                        </a>

                                        <form method="POST">

                                            <?= csrfField() ?>

                                            <input
                                                type="hidden"
                                                name="action"
                                                value="toggle"
                                            >

                                            <input
                                                type="hidden"
                                                name="id"
                                                value="<?= (int) $franchise['id'] ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="franchise-toggle-btn"
                                            >
                                                <?= ($franchise['status'] ?? '') === 'active' ? 'Deactivate' : 'Activate' ?>
                                            </button>

                                        </form>

                                        <form
                                            method="POST"
                                            onsubmit="return confirm('Are you sure you want to delete this franchise?');"
                                        >

                                            <?= csrfField() ?>

                                            <input
                                                type="hidden"
                                                name="action"
                                                value="delete"
                                            >

                                            <input
                                                type="hidden"
                                                name="id"
                                                value="<?= (int) $franchise['id'] ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="franchise-delete-btn"
                                            >
                                                Delete
                                            </button>

                                        </form>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        </div>

    </div>

</div>

<script>

const imageInput = document.getElementById('franchiseImage');
const imagePreview = document.getElementById('imagePreview');

if (imageInput && imagePreview) {

    imageInput.addEventListener('change', function () {

        const file = this.files[0];

        if (!file) {
            imagePreview.hidden = true;
            imagePreview.removeAttribute('src');
            return;
        }

        const allowedTypes = [
            'image/jpeg',
            'image/png',
            'image/webp',
            'image/gif'
        ];

        if (!allowedTypes.includes(file.type)) {

            alert('Please select a JPG, PNG, WEBP or GIF image.');

            this.value = '';
            imagePreview.hidden = true;

            return;
        }

        if (file.size > 5 * 1024 * 1024) {

            alert('Image must be smaller than 5 MB.');

            this.value = '';
            imagePreview.hidden = true;

            return;
        }

        imagePreview.src = URL.createObjectURL(file);
        imagePreview.hidden = false;

    });

}

</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
