<?php
session_start();
require 'db_connect.php';
require_once '_helpers.php';

$admin_id = require_admin($conn);

// --- SEND MESSAGE (prepared statement) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'send') {
    $receiver_id     = intval($_POST['receiver_id'] ?? 0);
    $message_content = trim((string)($_POST['message_content'] ?? ''));

    if ($receiver_id > 0 && $message_content !== '') {
        $stmt = $conn->prepare("INSERT INTO tbl_chat (sender_id, receiver_id, message_content, sent_at) VALUES (?, ?, ?, NOW())");
        if ($stmt) {
            $stmt->bind_param("iis", $admin_id, $receiver_id, $message_content);
            $stmt->execute();
            $stmt->close();
        }
    }
    header("Location: admin_support.php?user=" . $receiver_id);
    exit();
}

$selected_user_id = isset($_GET['user']) ? intval($_GET['user']) : 0;

// --- Fetch list of customers who have chatted with admin, ordered by latest message ---
$chat_users = [];
$stmt = $conn->prepare("
    SELECT u.user_id, u.full_name,
           MAX(c.sent_at) AS last_time,
           (SELECT c2.message_content FROM tbl_chat c2
            WHERE (c2.sender_id = u.user_id AND c2.receiver_id = ?)
               OR (c2.sender_id = ? AND c2.receiver_id = u.user_id)
            ORDER BY c2.sent_at DESC LIMIT 1) AS last_msg
    FROM tbl_chat c
    JOIN tbl_user u ON (c.sender_id = u.user_id OR c.receiver_id = u.user_id)
    WHERE (c.sender_id = ? OR c.receiver_id = ?)
      AND u.user_id != ?
      AND u.role = 'Customer'
    GROUP BY u.user_id, u.full_name
    ORDER BY last_time DESC
");
if ($stmt) {
    $stmt->bind_param("iiiii", $admin_id, $admin_id, $admin_id, $admin_id, $admin_id);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) $chat_users[] = $row;
    $stmt->close();
}

// --- Fetch conversation with selected user ---
$messages      = [];
$selected_user = null;

if ($selected_user_id > 0) {
    $u_stmt = $conn->prepare("SELECT user_id, full_name, email FROM tbl_user WHERE user_id = ? LIMIT 1");
    if ($u_stmt) {
        $u_stmt->bind_param("i", $selected_user_id);
        $u_stmt->execute();
        $u_res = $u_stmt->get_result();
        $selected_user = $u_res ? $u_res->fetch_assoc() : null;
        $u_stmt->close();
    }

    if ($selected_user) {
        $m_stmt = $conn->prepare("SELECT sender_id, message_content, sent_at
                                  FROM tbl_chat
                                  WHERE (sender_id = ? AND receiver_id = ?)
                                     OR (sender_id = ? AND receiver_id = ?)
                                  ORDER BY sent_at ASC");
        if ($m_stmt) {
            $m_stmt->bind_param("iiii", $admin_id, $selected_user_id, $selected_user_id, $admin_id);
            $m_stmt->execute();
            $m_res = $m_stmt->get_result();
            while ($row = $m_res->fetch_assoc()) $messages[] = $row;
            $m_stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KayuWorks Admin — Support Chat</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include '_nav_admin.php'; ?>

    <div class="app-container">
        <main class="main-content">
            <div class="content-inner">

                <div class="page-header">
                    <div class="wood-ornament"></div>
                    <h2>Customer Support Chat</h2>
                    <p>Respond to customer inquiries about custom orders, engraving, and deliveries.</p>
                </div>

                <div class="chat-container">
                    <!-- LEFT: Conversation List -->
                    <aside class="chat-sidebar">
                        <div class="chat-sidebar-header">Conversations (<?= count($chat_users); ?>)</div>
                        <?php if (empty($chat_users)): ?>
                            <div style="padding:32px 18px; text-align:center;" class="text-muted">No customer messages yet.</div>
                        <?php else: ?>
                            <?php foreach ($chat_users as $cu):
                                $initials = get_user_initials($cu['full_name']);
                                $is_active = ($selected_user_id === intval($cu['user_id']));
                            ?>
                            <a href="admin_support.php?user=<?= intval($cu['user_id']); ?>" class="chat-user-item <?= $is_active ? 'active' : ''; ?>">
                                <div class="chat-avatar"><?= e($initials); ?></div>
                                <div class="chat-user-info">
                                    <div class="chat-name-row">
                                        <span class="chat-name"><?= e($cu['full_name']); ?></span>
                                        <span class="chat-snippet-time"><?= date('d/m', strtotime($cu['last_time'])); ?></span>
                                    </div>
                                    <div class="chat-preview"><?= e($cu['last_msg'] ?? 'No messages yet'); ?></div>
                                </div>
                            </a>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </aside>

                    <!-- RIGHT: Active Chat -->
                    <section class="chat-main">
                        <?php if ($selected_user):
                            $sel_initials = get_user_initials($selected_user['full_name']);
                        ?>
                            <div class="chat-header">
                                <div class="chat-avatar" style="width:38px; height:38px;"><?= e($sel_initials); ?></div>
                                <div>
                                    <div style="font-weight:700; color:var(--text-primary); font-size:0.94rem;"><?= e($selected_user['full_name']); ?></div>
                                    <div class="text-muted" style="font-size:0.78rem;"><?= e($selected_user['email'] ?? 'Customer'); ?></div>
                                </div>
                            </div>

                            <div class="chat-messages" id="chat-messages">
                                <?php if (empty($messages)): ?>
                                    <div class="text-muted" style="text-align:center; margin:auto;">No messages yet. Send a greeting below!</div>
                                <?php else: ?>
                                    <?php
                                    $last_date = '';
                                    foreach ($messages as $msg):
                                        $is_mine  = (intval($msg['sender_id']) === $admin_id);
                                        $msg_date = date('M d, Y', strtotime($msg['sent_at']));
                                        $msg_time = date('h:i A', strtotime($msg['sent_at']));
                                        if ($msg_date !== $last_date):
                                            $last_date = $msg_date;
                                    ?>
                                        <div class="chat-date-divider"><span><?= e($msg_date); ?></span></div>
                                    <?php endif; ?>
                                        <div class="chat-bubble-wrap <?= $is_mine ? 'mine' : 'theirs'; ?>">
                                            <div class="chat-bubble"><?= nl2br(e($msg['message_content'])); ?></div>
                                            <div class="chat-time"><?= e($msg_time); ?></div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>

                            <div class="chat-input-area">
                                <form method="POST" action="admin_support.php?user=<?= intval($selected_user_id); ?>">
                                    <input type="hidden" name="action" value="send">
                                    <input type="hidden" name="receiver_id" value="<?= intval($selected_user_id); ?>">
                                    <div class="chat-input-row">
                                        <input type="text" name="message_content" placeholder="Write a reply..." autocomplete="off" required>
                                        <button type="submit" class="chat-send-btn" title="Send reply" aria-label="Send reply">
                                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                                        </button>
                                    </div>
                                </form>
                            </div>
                        <?php else: ?>
                            <div class="chat-placeholder">
                                <div class="empty-state-icon">
                                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                                </div>
                                <h3 class="font-display" style="color:var(--text-primary); font-size:1.2rem;">Select a conversation</h3>
                                <p>Choose a customer from the left panel to view and reply to messages.</p>
                            </div>
                        <?php endif; ?>
                    </section>
                </div>

            </div>
        </main>
    </div>

    <script>
        const chatBox = document.getElementById('chat-messages');
        if (chatBox) chatBox.scrollTop = chatBox.scrollHeight;
    </script>
</body>
</html>
