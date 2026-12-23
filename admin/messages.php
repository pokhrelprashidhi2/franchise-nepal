
<?php

require_once __DIR__ . '/../includes/auth.php';

requireAdmin();

$pageTitle = 'Contact Messages | Franchise Nepal';

$pdo = db();
$error = '';
$success = '';

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['csrf_token'];

// Handle message status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';
    $messageId = filter_var(
        $_POST['message_id'] ?? null,
        FILTER_VALIDATE_INT
    );
    $status = $_POST['status'] ?? '';

    $allowedStatuses = ['New', 'Read', 'Replied'];

    if (!is_string($token) || !hash_equals($csrfToken, $token)) {
        $error = 'Invalid request. Please refresh the page.';

    } elseif (!$messageId || !in_array($status, $allowedStatuses, true)) {
        $error = 'Invalid message update request.';

    } else {

        try {
            $stmt = $pdo->prepare("
                UPDATE contact_messages
                SET status = ?
                WHERE id = ?
            ");

            $stmt->execute([$status, $messageId]);

            $_SESSION['messages_success'] = 'Message status updated successfully.';

            header('Location: ' . url('admin/messages.php'));
            exit;

        } catch (PDOException $e) {
            error_log('Contact Message Update Error: ' . $e->getMessage());
            $error = 'Unable to update message. Please try again.';
        }
    }
}

// Success message
if (isset($_SESSION['messages_success'])) {
    $success = $_SESSION['messages_success'];
    unset($_SESSION['messages_success']);
}

// Load contact messages
$messages = [];

try {
    $stmt = $pdo->query("
        SELECT *
        FROM contact_messages
        ORDER BY created_at DESC
    ");

    $messages = $stmt->fetchAll();

} catch (PDOException $e) {
    error_log('Contact Messages Error: ' . $e->getMessage());
    $error = 'Unable to load contact messages.';
}

// Statistics
$totalMessages = count($messages);
$newMessages = 0;
$readMessages = 0;
$repliedMessages = 0;

foreach ($messages as $message) {
    if ($message['status'] === 'New') {
        $newMessages++;
    } elseif ($message['status'] === 'Read') {
        $readMessages++;
    } elseif ($message['status'] === 'Replied') {
        $repliedMessages++;
    }
}

require_once __DIR__ . '/../includes/header.php';

?>

<section class="dashboard-section">
    <div class="container">

        <div class="dashboard-welcome">
            <div>
                <span class="eyebrow">ADMIN MANAGEMENT</span>
                <h1>Contact Messages</h1>
                <p>View and manage messages submitted through your website.</p>
            </div>

            <a href="<?= e(url('admin/index.php')) ?>" class="btn btn-outline">
                ← Admin Dashboard
            </a>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success">
                <?= e($success) ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <div class="dashboard-stats">

            <div class="dashboard-stat-card">
                <span class="stat-icon">✉</span>
                <p>Total Messages</p>
                <h2><?= $totalMessages ?></h2>
                <small>All received messages</small>
            </div>

            <div class="dashboard-stat-card">
                <span class="stat-icon">●</span>
                <p>New Messages</p>
                <h2><?= $newMessages ?></h2>
                <small>Awaiting review</small>
            </div>

            <div class="dashboard-stat-card">
                <span class="stat-icon">✓</span>
                <p>Read Messages</p>
                <h2><?= $readMessages ?></h2>
                <small>Messages reviewed</small>
            </div>

            <div class="dashboard-stat-card">
                <span class="stat-icon">↗</span>
                <p>Replied</p>
                <h2><?= $repliedMessages ?></h2>
                <small>Marked as replied</small>
            </div>

        </div>

        <section class="dashboard-panel">

            <div class="dashboard-panel-heading">
                <div>
                    <span class="eyebrow">INBOX</span>
                    <h2>Received Messages</h2>
                </div>

                <span class="profile-role">
                    <?= $totalMessages ?> Messages
                </span>
            </div>

            <?php if (empty($messages)): ?>

                <div class="empty-state">
                    <h3>No messages yet</h3>
                    <p>Messages submitted through the Contact page will appear here.</p>
                </div>

            <?php else: ?>

                <div class="dashboard-table-wrapper">

                    <table class="dashboard-table">

                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Sender</th>
                                <th>Subject</th>
                                <th>Message</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Update</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($messages as $message): ?>

                                <tr>
                                    <td>#<?= (int) $message['id'] ?></td>

                                    <td>
                                        <strong><?= e($message['name']) ?></strong>
                                        <small><?= e($message['email']) ?></small>
                                        <small><?= e($message['phone'] ?: 'No phone') ?></small>
                                    </td>

                                    <td><?= e($message['subject']) ?></td>

                                    <td>
                                        <?= nl2br(e($message['message'])) ?>
                                    </td>

                                    <td>
                                        <?= e(date('d M Y', strtotime($message['created_at']))) ?>
                                    </td>

                                    <td>
                                        <span class="status-badge <?= e(strtolower($message['status'])) ?>">
                                            <?= e($message['status']) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <form method="POST">

                                            <input type="hidden"
                                                name="csrf_token"
                                                value="<?= e($csrfToken) ?>">

                                            <input type="hidden"
                                                name="message_id"
                                                value="<?= (int) $message['id'] ?>">

                                            <select name="status" required>
                                                <option value="New"
                                                    <?= $message['status'] === 'New' ? 'selected' : '' ?>>
                                                    New
                                                </option>

                                                <option value="Read"
                                                    <?= $message['status'] === 'Read' ? 'selected' : '' ?>>
                                                    Read
                                                </option>

                                                <option value="Replied"
                                                    <?= $message['status'] === 'Replied' ? 'selected' : '' ?>>
                                                    Replied
                                                </option>
                                            </select>

                                            <button type="submit" class="btn btn-outline">
                                                Update
                                            </button>

                                        </form>
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        </section>

    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
