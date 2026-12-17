<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: index.php"); exit();
}

$admin_id = $_SESSION['user_id'];

// --- SEND message ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'send') {
    $receiver_id     = intval($_POST['receiver_id']);
    $message_content = trim($_POST['message_content']);
    if ($message_content !== '') {
        $sql = "INSERT INTO tbl_chat (sender_id, receiver_id, message_content, sent_at)
                VALUES ($admin_id, $receiver_id, '$message_content', NOW())";
        $conn->query($sql);
    }
    header("Location: admin_support.php?user=" . $receiver_id);
    exit();
}

$selected_user_id = isset($_GET['user']) ? intval($_GET['user']) : 0;

// --- Fetch list of customers who have chatted with admin ---
$chat_users = [];
$res = $conn->query("SELECT DISTINCT u.user_id, u.full_name
                     FROM tbl_chat c
                     JOIN tbl_user u ON (c.sender_id = u.user_id OR c.receiver_id = u.user_id)
                     WHERE (c.sender_id = $admin_id OR c.receiver_id = $admin_id)
                       AND u.user_id != $admin_id
                       AND u.role = 'Customer'
                     ORDER BY u.full_name ASC");
if ($res) {
    while ($row = $res->fetch_assoc()) $chat_users[] = $row;
}

// --- Fetch conversation with selected user ---
$messages      = [];
$selected_user = null;
if ($selected_user_id > 0) {
    $res = $conn->query("SELECT * FROM tbl_user WHERE user_id = $selected_user_id LIMIT 1");
    if ($res) $selected_user = $res->fetch_assoc();

    $res = $conn->query("SELECT * FROM tbl_chat
                         WHERE (sender_id = $admin_id   AND receiver_id = $selected_user_id)
                            OR (sender_id = $selected_user_id AND receiver_id = $admin_id)
                         ORDER BY sent_at ASC");
    if ($res) {
        while ($row = $res->fetch_assoc()) $messages[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KayuWorks Admin — Chat</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        .chat-layout { display: flex; gap: 20px; height: calc(100vh - 200px); min-height: 500px; }

        .chat-users { width: 270px; flex-shrink: 0; background: white; border-radius: var(--radius); border: 1px solid rgba(215,204,200,0.4); overflow-y: auto; box-shadow: var(--shadow-sm); }
        .chat-users-header { padding: 16px 18px; font-weight: 600; font-size: 0.9rem; color: var(--wood-deep); border-bottom: 1px solid var(--wood-pale); background: var(--wood-pale); border-radius: var(--radius) var(--radius) 0 0; }
        .chat-user-item { display: flex; align-items: center; gap: 12px; padding: 14px 16px; cursor: pointer; transition: var(--transition); border-bottom: 1px solid var(--wood-pale); text-decoration: none; }
        .chat-user-item:hover { background: var(--bg-cream); }
        .chat-user-item.active { background: rgba(201,169,110,0.1); border-left: 3px solid var(--gold); }
        .chat-user-avatar { width: 38px; height: 38px; background: linear-gradient(135deg, var(--wood-warm), var(--wood-dark)); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.85rem; color: white; flex-shrink: 0; }
        .chat-user-name { font-weight: 500; font-size: 0.9rem; color: var(--wood-deep); }

        .chat-window { flex: 1; display: flex; flex-direction: column; background: white; border-radius: var(--radius); border: 1px solid rgba(215,204,200,0.4); overflow: hidden; box-shadow: var(--shadow-sm); }
        .chat-window-header { padding: 16px 20px; background: var(--wood-deep); color: white; display: flex; align-items: center; gap: 12px; flex-shrink: 0; }
        .chat-window-header .name { font-weight: 600; font-size: 0.95rem; }
        .chat-window-header .sub  { font-size: 0.78rem; color: var(--wood-light); }

        .chat-messages { flex: 1; overflow-y: auto; padding: 20px; background: var(--bg-main); display: flex; flex-direction: column; gap: 10px; }

        .bubble-wrap { display: flex; }
        .bubble-wrap.sent     { justify-content: flex-end; }
        .bubble-wrap.received { justify-content: flex-start; }

        .bubble { max-width: 65%; padding: 10px 14px; border-radius: 12px; font-size: 0.9rem; line-height: 1.5; }
        .bubble.sent     { background: var(--wood-med); color: white; border-bottom-right-radius: 3px; }
        .bubble.received { background: white; color: var(--text-dark); border-bottom-left-radius: 3px; box-shadow: 0 1px 3px rgba(0,0,0,0.08); }
        .bubble-time { font-size: 0.7rem; margin-top: 4px; opacity: 0.65; display: block; text-align: right; }

        .chat-input-bar { padding: 14px 16px; border-top: 1px solid var(--wood-pale); background: white; flex-shrink: 0; }
        .chat-input-row { display: flex; gap: 10px; align-items: center; }
        .chat-input-row input { flex: 1; margin: 0; padding: 11px 14px; border-radius: 24px; border: 1.5px solid var(--wood-light); background: var(--bg-cream); }
        .chat-input-row button { background: var(--wood-med); border: none; color: white; width: 42px; height: 42px; border-radius: 50%; cursor: pointer; display: flex; align-items: center; justify-content: center; flex-shrink: 0; transition: var(--transition); }
        .chat-input-row button:hover { background: var(--wood-dark); }
        .chat-placeholder { flex: 1; display: flex; align-items: center; justify-content: center; flex-direction: column; gap: 12px; background: var(--bg-main); color: var(--text-light); }
    </style>
</head>
<body>
    <?php include '_nav_admin.php'; ?>

    <div class="app-container">
        <div class="main-content">

            <div class="page-header">
                <div class="wood-ornament"></div>
                <h2>Customer Messages</h2>
                <p>Chat with customers about their orders.</p>
            </div>

            <div class="chat-layout">

                <!-- LEFT: Customer List -->
                <div class="chat-users">
                    <div class="chat-users-header">💬 Select Chat</div>
                    <?php if (empty($chat_users)): ?>
                        <div style="padding:30px; text-align:center; color:var(--text-light); font-size:0.88rem;">No customer messages yet.</div>
                    <?php else: ?>
                        <?php foreach ($chat_users as $cu):
                            $initials = '';
                            foreach (explode(' ', $cu['full_name']) as $w) $initials .= strtoupper(substr($w, 0, 1));
                            $initials = substr($initials, 0, 2);
                        ?>
                        <a href="admin_support.php?user=<?= $cu['user_id']; ?>"
                           class="chat-user-item <?= $selected_user_id == $cu['user_id'] ? 'active' : ''; ?>">
                            <div class="chat-user-avatar"><?= $initials; ?></div>
                            <div class="chat-user-name"><?= htmlspecialchars($cu['full_name']); ?></div>
                        </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- RIGHT: Chat Window -->
                <div class="chat-window">
                    <?php if ($selected_user):
                        $i = '';
                        foreach (explode(' ', $selected_user['full_name']) as $w) $i .= strtoupper(substr($w, 0, 1));
                        $i = substr($i, 0, 2);
                    ?>

                        <!-- Chat Header -->
                        <div class="chat-window-header">
                            <div style="width:36px;height:36px;background:rgba(255,255,255,0.2);border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:0.85rem;flex-shrink:0;"><?= $i; ?></div>
                            <div>
                                <div class="name"><?= htmlspecialchars($selected_user['full_name']); ?></div>
                                <div class="sub">Customer</div>
                            </div>
                        </div>

                        <!-- Messages -->
                        <div class="chat-messages" id="chat-messages">
                            <?php if (empty($messages)): ?>
                                <div style="text-align:center; color:var(--text-light); margin:auto; font-size:0.88rem;">No messages yet. Start the conversation!</div>
                            <?php else: ?>
                                <?php foreach ($messages as $msg):
                                    $is_sent = ($msg['sender_id'] == $admin_id);
                                ?>
                                <div class="bubble-wrap <?= $is_sent ? 'sent' : 'received'; ?>">
                                    <div class="bubble <?= $is_sent ? 'sent' : 'received'; ?>">
                                        <?= htmlspecialchars($msg['message_content']); ?>
                                        <span class="bubble-time"><?= date('h:i A', strtotime($msg['sent_at'])); ?></span>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>

                        <!-- Input Bar -->
                        <div class="chat-input-bar">
                            <form method="POST" action="admin_support.php?user=<?= $selected_user_id; ?>">
                                <input type="hidden" name="action" value="send">
                                <input type="hidden" name="receiver_id" value="<?= $selected_user_id; ?>">
                                <div class="chat-input-row">
                                    <input type="text" name="message_content" placeholder="Type a message..." autocomplete="off" required>
                                    <button type="submit" title="Send">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                            <line x1="22" y1="2" x2="11" y2="13"/>
                                            <polygon points="22 2 15 22 11 13 2 9 22 2"/>
                                        </svg>
                                    </button>
                                </div>
                            </form>
                        </div>

                    <?php else: ?>
                        <div class="chat-placeholder">
                            <div style="font-size:3rem;">💬</div>
                            <p style="font-weight:500; color:var(--wood-med);">Select a customer to view messages</p>
                            <p style="font-size:0.85rem;">Choose from the list on the left</p>
                        </div>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </div>

    <script>
        const chatBox = document.getElementById('chat-messages');
        if (chatBox) chatBox.scrollTop = chatBox.scrollHeight;
    </script>
</body>
</html>