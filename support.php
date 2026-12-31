<?php
session_start();
require 'db_connect.php';
require_once '_helpers.php';

$user_id = require_login($conn);

// Locate the Admin support account
$admin_id   = 1;
$admin_name = "KayuWorks Support";

$admin_res = $conn->query("SELECT user_id, full_name FROM tbl_user WHERE role = 'Admin' ORDER BY user_id ASC LIMIT 1");
if ($admin_res && $admin_res->num_rows > 0) {
    $admin_data = $admin_res->fetch_assoc();
    $admin_id   = intval($admin_data['user_id']);
    $admin_name = $admin_data['full_name'];
}

// --- SEND MESSAGE (prepared statement) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'send') {
    $message_content = trim((string)($_POST['message_content'] ?? ''));

    if ($message_content !== '') {
        $stmt = $conn->prepare("INSERT INTO tbl_chat (sender_id, receiver_id, message_content, sent_at) VALUES (?, ?, ?, NOW())");
        if ($stmt) {
            $stmt->bind_param("iis", $user_id, $admin_id, $message_content);
            $stmt->execute();
            $stmt->close();
        }
    }
    header("Location: support.php");
    exit();
}

// --- FETCH CHAT HISTORY ---
$messages = [];
$stmt = $conn->prepare("SELECT sender_id, message_content, sent_at
                        FROM tbl_chat
                        WHERE (sender_id = ? AND receiver_id = ?)
                           OR (sender_id = ? AND receiver_id = ?)
                        ORDER BY sent_at ASC");
if ($stmt) {
    $stmt->bind_param("iiii", $user_id, $admin_id, $admin_id, $user_id);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        if (strpos($row['message_content'], 'Hello! Welcome to KayuWorks') !== false) {
            $row['sender_id'] = $admin_id;
        }
        $messages[] = $row;
    }
    $stmt->close();
}

// Ensure welcome message appears at the top
$has_welcome = false;
foreach ($messages as $msg) {
    if (strpos($msg['message_content'], 'Hello! Welcome to KayuWorks') !== false) {
        $has_welcome = true;
        break;
    }
}
if (!$has_welcome) {
    array_unshift($messages, [
        'sender_id'       => $admin_id,
        'message_content' => "Hello! Welcome to KayuWorks. Let us know if you have any questions about our custom rehal or woodworking services.",
        'sent_at'         => date('Y-m-d H:i:s'),
    ]);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KayuWorks — Messages</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include '_nav.php'; ?>

    <div class="app-container">
        <main class="main-content">
            <div class="content-inner">

                <div class="page-header">
                    <div class="wood-ornament"></div>
                    <h2>Messages</h2>
                    <p>Chat directly with the KayuWorks workshop team.</p>
                </div>

                <div class="chat-container">
                    <aside class="chat-sidebar">
                        <div class="chat-sidebar-header">Support Desk</div>
                        <div class="chat-user-item active">
                            <div class="chat-avatar gold">KW</div>
                            <div class="chat-user-info">
                                <div class="chat-name"><?= e($admin_name); ?></div>
                                <div class="chat-preview">Craftsmanship &amp; Order Support</div>
                            </div>
                        </div>
                    </aside>

                    <section class="chat-main">
                        <div class="chat-header">
                            <div class="chat-avatar gold" style="width:38px; height:38px;">KW</div>
                            <div>
                                <div style="font-weight:700; color:var(--espresso-900); font-size:0.94rem;"><?= e($admin_name); ?></div>
                                <div style="font-size:0.78rem; color:var(--text-muted);"><span class="chat-status-dot"></span>Typically replies within a few hours</div>
                            </div>
                        </div>

                        <div class="chat-messages" id="chat-messages">
                            <?php
                            $last_date = '';
                            foreach ($messages as $msg):
                                $is_mine  = (intval($msg['sender_id']) === $user_id);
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
                        </div>

                        <div class="chat-input-area">
                            <form method="POST" action="support.php">
                                <input type="hidden" name="action" value="send">
                                <div class="chat-input-row">
                                    <input type="text" name="message_content" placeholder="Write your message..." autocomplete="off" required>
                                    <button type="submit" class="chat-send-btn" title="Send message" aria-label="Send message">
                                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                                    </button>
                                </div>
                            </form>
                        </div>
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
