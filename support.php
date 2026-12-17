<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit(); }

require 'db_connect.php';

$user_id = intval($_SESSION['user_id']);

// Automatically find the Admin's user_id
$admin_id = 1; // Fallback ID
$admin_name = "KayuWorks Support";

$admin_res = $conn->query("SELECT user_id, full_name FROM tbl_user WHERE role = 'Admin' LIMIT 1");
if ($admin_res && $admin_res->num_rows > 0) {
    $admin_data = $admin_res->fetch_assoc();
    $admin_id = intval($admin_data['user_id']);
    $admin_name = $admin_data['full_name'];
}

// --- SEND message ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'send') {
    $message_content = trim($_POST['message_content']);
    
    // Prevent empty or malicious SQL injections
    if ($message_content !== '') {
        $clean_message = $conn->real_escape_string($message_content);
        $sql = "INSERT INTO tbl_chat (sender_id, receiver_id, message_content, sent_at)
                VALUES ($user_id, $admin_id, '$clean_message', NOW())";
        $conn->query($sql);
    }
    header("Location: support.php");
    exit();
}

// --- Fetch chat history between this User and the Admin ---
$messages = [];
$res = $conn->query("SELECT sender_id, message_content, sent_at 
                     FROM tbl_chat 
                     WHERE (sender_id = $user_id AND receiver_id = $admin_id) 
                        OR (sender_id = $admin_id AND receiver_id = $user_id)
                     ORDER BY sent_at ASC");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        // FIX: Intercept the automated message and force it to be from the Admin
        if (strpos($row['message_content'], 'Hello! Welcome to KayuWorks') !== false) {
            $row['sender_id'] = $admin_id; // Overrides incorrect customer sender ID
        }
        $messages[] = $row;
    }
}

// Always ensure the automated welcome message exists at the top
$has_welcome = false;
foreach ($messages as $msg) {
    if (strpos($msg['message_content'], 'Hello! Welcome to KayuWorks') !== false) {
        $has_welcome = true;
        break;
    }
}

// If no welcome message is found, inject a virtual one
if (!$has_welcome) {
    $welcome_msg = [
        'sender_id' => $admin_id,
        'message_content' => "Hello! Welcome to KayuWorks. Let us know if you have any questions about our custom rehal or woodworking services.",
        'sent_at' => date('Y-m-d H:i:s')
    ];
    array_unshift($messages, $welcome_msg); // Adds it to the very beginning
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
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css?v=<?php echo time(); ?>">
</head>
<body>
    <?php include '_nav.php'; ?>

    <div class="app-container">
        <div class="main-content">

            <div class="page-header">
                <div class="wood-ornament"></div>
                <h2>Messages</h2>
                <p>Chat directly with our support team.</p>
            </div>

            <div class="chat-container">
                
                <div class="chat-sidebar">
                    <div class="chat-user-item active">
                        <div class="chat-avatar" style="background: var(--gold); color: white;">KW</div>
                        <div class="chat-user-info">
                            <div class="chat-name"><?= htmlspecialchars($admin_name); ?></div>
                            <div class="chat-preview">Customer Support</div>
                        </div>
                    </div>
                </div>

                <div class="chat-main">
                    <div class="chat-header">
                        <div class="chat-avatar" style="width:40px;height:40px;font-size:1rem;background:var(--gold);color:white;">KW</div>
                        <div>
                            <div style="font-weight:600;color:var(--wood-deep);"><?= htmlspecialchars($admin_name); ?></div>
                            <div style="font-size:0.8rem;color:var(--text-light);">Typically replies within a few hours</div>
                        </div>
                    </div>

                    <div class="chat-messages" id="chat-messages">
                        <?php 
                        $last_date = '';
                        foreach ($messages as $msg): 
                            // Because we forced sender_id = $admin_id above, this will evaluate to false for the welcome message
                            $is_mine = ($msg['sender_id'] == $user_id);
                            $msg_date = date('M d, Y', strtotime($msg['sent_at']));
                            $msg_time = date('h:i A', strtotime($msg['sent_at']));
                            
                            if ($msg_date !== $last_date) {
                                echo "<div class='chat-date-divider'><span>$msg_date</span></div>";
                                $last_date = $msg_date;
                            }
                        ?>
                            <div class="chat-bubble-wrap <?= $is_mine ? 'mine' : 'theirs'; ?>">
                                <div class="chat-bubble">
                                    <?= nl2br(htmlspecialchars($msg['message_content'])); ?>
                                </div>
                                <div class="chat-time"><?= $msg_time; ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="chat-input-area">
                        <form method="POST" action="support.php">
                            <input type="hidden" name="action" value="send">
                            <div class="chat-input-row">
                                <input type="text" name="message_content" placeholder="Type your message here..." autocomplete="off" required>
                                <button type="submit" title="Send">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                        <line x1="22" y1="2" x2="11" y2="13"/>
                                        <polygon points="22 2 15 22 11 13 2 9 22 2"/>
                                    </svg>
                                </button>
                            </div>
                        </form>
                    </div>

                </div>
            </div>

        </div>
    </div>

    <script>
        // Forces the chat box to automatically scroll to the bottom so the newest messages are visible
        const chatBox = document.getElementById('chat-messages');
        if (chatBox) chatBox.scrollTop = chatBox.scrollHeight;
    </script>
</body>
</html>