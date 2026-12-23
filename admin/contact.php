
<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$pageTitle = 'Contact Messages | Franchise Nepal';

$user = currentUser();

if (!$user || ($user['role'] ?? '') !== 'admin') {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$pdo = db();

$errors = [];
$messages = [];

$allowedStatuses = ['New', 'Read', 'Replied'];

// Handle message actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['message_id'] ?? 0);

    if ($id <= 0) {
        $errors[] = 'Invalid message selected.';
    } else {
        try {
            if ($action === 'update') {
                $status = $_POST['status'] ?? '';

                if (!in_array($status, $allowedStatuses, true)) {
                    $errors[] = 'Invalid message status.';
                } else {
                    $stmt = $pdo->prepare(
                        'UPDATE contact_messages SET status = ? WHERE id = ?'
                    );
                    $stmt->execute([$status, $id]);

                    header(
                        'Location: ' . BASE_URL .
                        '/admin/contact.php?updated=1'
                    );
                    exit;
                }
            } elseif ($action === 'delete') {
                $stmt = $pdo->prepare(
                    'DELETE FROM contact_messages WHERE id = ?'
                );
                $stmt->execute([$id]);

                header(
                    'Location: ' . BASE_URL .
                    '/admin/contact.php?deleted=1'
                );
                exit;
            } else {
                $errors[] = 'Invalid action.';
            }
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $errors[] = 'Unable to process this message. Please try again.';
        }
    }
}

// Fetch contact messages
try {
    $stmt = $pdo->query(
        'SELECT * FROM contact_messages ORDER BY created_at DESC'
    );

    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log($e->getMessage());
    $errors[] = 'Unable to load contact messages.';
}

$totalMessages = count($messages);

$newMessages = count(array_filter(
    $messages,
    fn($message) => $message['status'] === 'New'
));

$repliedMessages = count(array_filter(
    $messages,
    fn($message) => $message['status'] === 'Replied'
));

function contactStatusClass(string $status): string
{
    return match ($status) {
        'Read' => 'contact-read',
        'Replied' => 'contact-replied',
        default => 'contact-new'
    };
}

require_once __DIR__ . '/../includes/header.php';
?>

<style>
.admin-contact {
    background: #f7f9f7;
    min-height: 75vh;
    padding: 45px 0 75px;
}

.contact-heading {
    margin-bottom: 28px;
}

.contact-heading h1 {
    color: #173f35;
    font-size: 30px;
    margin: 0 0 8px;
}

.contact-heading p {
    color: #748078;
    margin: 0;
}

.contact-stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 18px;
    margin-bottom: 28px;
}

.contact-stat {
    background: #fff;
    border: 1px solid #e7eee8;
    border-radius: 13px;
    padding: 21px 23px;
}

.contact-stat strong {
    display: block;
    color: #173f35;
    font-size: 27px;
}

.contact-stat span {
    color: #78857d;
    font-size: 13px;
}

.contact-table-card {
    background: #fff;
    border: 1px solid #e7eee8;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 7px 25px rgba(20, 55, 42, .035);
}

.contact-table-heading {
    padding: 23px 25px;
    border-bottom: 1px solid #edf1ed;
}

.contact-table-heading h2 {
    color: #173f35;
    font-size: 20px;
    margin: 0;
}

.contact-table-scroll {
    overflow-x: auto;
}

.contact-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 1100px;
}

.contact-table th {
    background: #f2f6f2;
    color: #58675e;
    text-align: left;
    text-transform: uppercase;
    letter-spacing: .4px;
    font-size: 11px;
    padding: 15px;
    white-space: nowrap;
}

.contact-table td {
    padding: 17px 15px;
    border-bottom: 1px solid #edf1ed;
    color: #536158;
    font-size: 13px;
    vertical-align: top;
}

.contact-table tr:last-child td {
    border-bottom: none;
}

.contact-sender {
    color: #173f35;
    font-weight: 700;
}

.contact-email {
    color: #78857d;
    font-size: 12px;
    margin-top: 5px;
}

.contact-subject {
    color: #173f35;
    font-weight: 600;
    min-width: 130px;
}

.contact-message-text {
    max-width: 260px;
    min-width: 180px;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
    line-height: 1.7;
    color: #68766d;
}

.contact-date {
    white-space: nowrap;
    color: #78857d;
}

.contact-status {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 30px;
    font-size: 11px;
    font-weight: 700;
}

.contact-new {
    background: #fff2dc;
    color: #a36b13;
}

.contact-read {
    background: #e9f1ff;
    color: #4168a5;
}

.contact-replied {
    background: #e5f5e9;
    color: #287b43;
}

.contact-actions {
    display: flex;
    flex-direction: column;
    gap: 9px;
    min-width: 135px;
}

.contact-actions select {
    padding: 9px;
    border: 1px solid #dce5dd;
    border-radius: 7px;
    background: #fff;
    color: #34483c;
    font-size: 12px;
}

.contact-update-btn {
    background: #173f35;
    color: #fff;
    border: none;
    padding: 9px 12px;
    border-radius: 7px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
}

.contact-delete-btn {
    background: #fff0f0;
    color: #b83b3b;
    border: none;
    padding: 9px 12px;
    border-radius: 7px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
}

.contact-update-btn:hover {
    background: #245b49;
}

.contact-delete-btn:hover {
    background: #fde4e4;
}

.contact-alert {
    padding: 13px 16px;
    border-radius: 9px;
    margin-bottom: 17px;
    font-size: 13px;
}

.contact-alert.success {
    background: #e6f5e9;
    color: #287b43;
}

.contact-alert.error {
    background: #fdeaea;
    color: #b83b3b;
}

.contact-empty {
    text-align: center;
    padding: 50px 20px;
    color: #78857d;
}

.contact-empty h3 {
    color: #173f35;
    margin-bottom: 8px;
}

@media(max-width: 700px) {
    .contact-stats {
        grid-template-columns: 1fr;
        gap: 12px;
    }

    .contact-heading h1 {
        font-size: 25px;
    }
}
</style>

<div class="admin-contact">
    <div class="container">

        <div class="contact-heading">
            <h1>Contact Messages</h1>
            <p>View and manage enquiries submitted by website visitors.</p>
        </div>

        <?php if (isset($_GET['updated'])): ?>
            <div class="contact-alert success">
                Message status updated successfully.
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['deleted'])): ?>
            <div class="contact-alert success">
                Message deleted successfully.
            </div>
        <?php endif; ?>

        <?php foreach ($errors as $error): ?>
            <div class="contact-alert error">
                <?= e($error) ?>
            </div>
        <?php endforeach; ?>

        <div class="contact-stats">

            <div class="contact-stat">
                <strong><?= $totalMessages ?></strong>
                <span>Total Messages</span>
            </div>

            <div class="contact-stat">
                <strong><?= $newMessages ?></strong>
                <span>New Messages</span>
            </div>

            <div class="contact-stat">
                <strong><?= $repliedMessages ?></strong>
                <span>Replied Messages</span>
            </div>

        </div>

        <div class="contact-table-card">

            <div class="contact-table-heading">
                <h2>Visitor Enquiries</h2>
            </div>

            <?php if (empty($messages)): ?>

                <div class="contact-empty">
                    <h3>No Messages Yet</h3>
                    <p>Messages submitted through the Contact page will appear here.</p>
                </div>

            <?php else: ?>

                <div class="contact-table-scroll">
                    <table class="contact-table">

                        <thead>
                            <tr>
                                <th>Sender</th>
                                <th>Phone</th>
                                <th>Subject</th>
                                <th>Message</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php foreach ($messages as $message): ?>

                            <tr>
                                <td>
                                    <div class="contact-sender">
                                        <?= e($message['name']) ?>
                                    </div>

                                    <div class="contact-email">
                                        <?= e($message['email']) ?>
                                    </div>
                                </td>

                                <td>
                                    <?= e($message['phone'] ?: '—') ?>
                                </td>

                                <td>
                                    <div class="contact-subject">
                                        <?= e($message['subject']) ?>
                                    </div>
                                </td>

                                <td>
                                    <div class="contact-message-text"><?= e($message['message']) ?></div>
                                </td>

                                <td>
                                    <div class="contact-date">
                                        <?= e(date('d M Y', strtotime($message['created_at']))) ?>
                                    </div>
                                </td>

                                <td>
                                    <span class="contact-status <?= e(contactStatusClass($message['status'])) ?>">
                                        <?= e($message['status']) ?>
                                    </span>
                                </td>

                                <td>
                                    <div class="contact-actions">

                                        <form method="POST">
                                            <input
                                                type="hidden"
                                                name="action"
                                                value="update"
                                            >

                                            <input
                                                type="hidden"
                                                name="message_id"
                                                value="<?= (int) $message['id'] ?>"
                                            >

                                            <select name="status" required>
                                                <?php foreach ($allowedStatuses as $status): ?>
                                                    <option
                                                        value="<?= e($status) ?>"
                                                        <?= $message['status'] === $status ? 'selected' : '' ?>
                                                    >
                                                        <?= e($status) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>

                                            <button
                                                type="submit"
                                                class="contact-update-btn"
                                            >
                                                Update Status
                                            </button>
                                        </form>

                                        <form
                                            method="POST"
                                            onsubmit="return confirm('Are you sure you want to delete this message?');"
                                        >
                                            <input
                                                type="hidden"
                                                name="action"
                                                value="delete"
                                            >

                                            <input
                                                type="hidden"
                                                name="message_id"
                                                value="<?= (int) $message['id'] ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="contact-delete-btn"
                                            >
                                                Delete Message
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

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
