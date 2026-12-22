<?php
/**
 * SkillSwap - Messaging Center (Chat)
 */
$page_title = "Conversations";
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

require_login(); // Force user authentication

$user_id = $_SESSION['user_id'];
$active_request_id = isset($_GET['request_id']) ? (int)$_GET['request_id'] : 0;

// 1. Fetch all active/completed swap exchanges where chat is enabled (status: accepted, completed)
try {
    $stmt = $pdo->prepare("
        SELECT r.id as request_id, r.status,
               u.id as partner_id, u.name as partner_name, u.profile_pic as partner_pic,
               s1.title as sender_skill, s2.title as receiver_skill
        FROM exchange_requests r
        JOIN users u ON (r.sender_id = u.id OR r.receiver_id = u.id)
        JOIN skills s1 ON r.offered_skill_id = s1.id
        JOIN skills s2 ON r.wanted_skill_id = s2.id
        WHERE u.id != ? AND (r.sender_id = ? OR r.receiver_id = ?) AND r.status IN ('accepted', 'completed')
        ORDER BY r.updated_at DESC
    ");
    $stmt->execute([$user_id, $user_id, $user_id]);
    $active_chats = $stmt->fetchAll();
} catch (Exception $e) {
    $active_chats = [];
}

// 2. Select default chat if none requested explicitly
if ($active_request_id === 0 && !empty($active_chats)) {
    $active_request_id = $active_chats[0]['request_id'];
}

// 3. Fetch details of selected chat partner
$current_chat = null;
$messages = [];
if ($active_request_id > 0) {
    foreach ($active_chats as $chat) {
        if ($chat['request_id'] === $active_request_id) {
            $current_chat = $chat;
            break;
        }
    }

    if ($current_chat) {
        // Fetch message logs
        try {
            $msg_stmt = $pdo->prepare("
                SELECT m.*, (m.sender_id = ?) as is_me
                FROM messages m
                WHERE m.request_id = ?
                ORDER BY m.created_at ASC
            ");
            $msg_stmt->execute([$user_id, $active_request_id]);
            $messages = $msg_stmt->fetchAll();
            
            // Mark unread messages as read
            $upd_stmt = $pdo->prepare("UPDATE messages SET is_read = 1 WHERE request_id = ? AND sender_id != ?");
            $upd_stmt->execute([$active_request_id, $user_id]);
        } catch (Exception $e) {
            //
        }
    }
}
?>

<?php require_once __DIR__ . '/includes/header.php'; ?>

<div class="dashboard-layout">
    <!-- Sidebar Navigation -->
    <div class="dashboard-sidebar d-none d-lg-flex">
        <div class="text-center mb-4 pb-3 border-bottom">
            <img src="uploads/<?php echo isset($_SESSION['user_pic']) && !empty($_SESSION['user_pic']) ? sanitize($_SESSION['user_pic']) : 'default_avatar.svg'; ?>" alt="User Avatar" class="profile-avatar-img mb-2" style="width: 90px; height: 90px;">
            <h6 class="fw-bold mb-0 text-dark"><?php echo sanitize($_SESSION['user_name']); ?></h6>
            <small class="text-muted">@<?php echo sanitize($_SESSION['user_username']); ?></small>
        </div>
        
        <a href="dashboard.php" class="sidebar-menu-link">
            <i class="fa-solid fa-chart-pie"></i>
            <span>Overview</span>
        </a>
        <a href="profile.php" class="sidebar-menu-link">
            <i class="fa-regular fa-user"></i>
            <span>Edit Profile</span>
        </a>
        <a href="search.php" class="sidebar-menu-link">
            <i class="fa-solid fa-magnifying-glass"></i>
            <span>Explore Skills</span>
        </a>
        <a href="requests.php" class="sidebar-menu-link">
            <i class="fa-solid fa-handshake"></i>
            <span>Exchanges</span>
        </a>
        <a href="messages.php" class="sidebar-menu-link active">
            <i class="fa-regular fa-comment"></i>
            <span>Conversations</span>
        </a>
        <a href="logout.php" class="sidebar-menu-link mt-auto text-danger">
            <i class="fa-solid fa-arrow-right-from-bracket"></i>
            <span>Logout</span>
        </a>
    </div>

    <!-- Main Content Area -->
    <div class="dashboard-content">
        <div class="card-premium chat-window shadow-md">
            <div class="row g-0 h-100">
                <!-- Chats Sidebar List -->
                <div class="col-md-4 border-end chat-users-list bg-white">
                    <div class="p-3 border-bottom">
                        <h6 class="fw-bold mb-0 text-dark">Active Contacts</h6>
                    </div>
                    <?php if (empty($active_chats)): ?>
                        <div class="p-4 text-center text-muted">
                            <i class="fa-regular fa-comment-dots fs-1 mb-2 opacity-50"></i>
                            <p class="text-xs mb-0">No active conversations found. Propose a skill exchange swap to begin chatting!</p>
                        </div>
                    <?php else: 
                        foreach ($active_chats as $chat):
                            $active_class = $chat['request_id'] === $active_request_id ? 'active' : '';
                    ?>
                            <a href="messages.php?request_id=<?php echo $chat['request_id']; ?>" class="chat-user-item <?php echo $active_class; ?>">
                                <img src="uploads/<?php echo sanitize($chat['partner_pic']); ?>" alt="Partner Avatar" class="avatar-sm rounded-circle border">
                                <div class="overflow-hidden">
                                    <small class="fw-bold d-block text-dark text-truncate"><?php echo sanitize($chat['partner_name']); ?></small>
                                    <span class="text-xxs text-muted d-block text-truncate">Swap #<?php echo $chat['request_id']; ?>: <?php echo sanitize($chat['sender_skill']); ?></span>
                                </div>
                            </a>
                    <?php 
                        endforeach;
                    endif; 
                    ?>
                </div>

                <!-- Active Chat Logs Area -->
                <div class="col-md-8 d-flex flex-column h-100">
                    <?php if (!$current_chat): ?>
                        <div class="flex-grow-1 d-flex flex-column align-items-center justify-content-center text-muted bg-light p-5">
                            <i class="fa-regular fa-comments fs-1 mb-3 opacity-50 text-primary"></i>
                            <h5 class="fw-bold text-dark">No Chat Selected</h5>
                            <p class="text-xs text-center">Select an active contact from the sidebar to load the conversation log.</p>
                        </div>
                    <?php else: ?>
                        <!-- Chat Box Header -->
                        <div class="p-3 border-bottom d-flex align-items-center justify-content-between bg-white">
                            <div class="d-flex align-items-center gap-2">
                                <img src="uploads/<?php echo sanitize($current_chat['partner_pic']); ?>" alt="Avatar" class="avatar-sm rounded-circle border">
                                <div>
                                    <h6 class="fw-bold mb-0 text-dark"><?php echo sanitize($current_chat['partner_name']); ?></h6>
                                    <small class="text-xxs text-muted">Exchange Active</small>
                                </div>
                            </div>
                            <span class="badge bg-light-info text-primary rounded-pill px-3 py-1 text-xxs">Swap ID: #<?php echo $current_chat['request_id']; ?></span>
                        </div>

                        <!-- Chat Messages List -->
                        <div class="chat-messages-container" id="chatMessagesContainer">
                            <?php if (empty($messages)): ?>
                                <div class="text-center py-5 text-muted opacity-75">
                                    <i class="fa-regular fa-comment-dots fs-3 mb-2 d-block"></i>
                                    <small>Send your first message to begin trading skills!</small>
                                </div>
                            <?php else: 
                                foreach ($messages as $msg):
                                    $is_me_class = $msg['is_me'] ? 'sent' : 'received';
                            ?>
                                    <div class="chat-bubble <?php echo $is_me_class; ?>">
                                        <span><?php echo sanitize($msg['message']); ?></span>
                                        <span class="chat-time"><?php echo date('H:i', strtotime($msg['created_at'])); ?></span>
                                    </div>
                            <?php 
                                endforeach;
                            endif; 
                            ?>
                        </div>

                        <!-- Chat Input Box -->
                        <div class="chat-input-area bg-white">
                            <form id="chatMsgForm">
                                <input type="hidden" id="currentRequestId" value="<?php echo $active_request_id; ?>">
                                <div class="input-group">
                                    <input type="text" id="chatMsgInput" class="form-control text-sm border-end-0 py-2 rounded-start-pill" placeholder="Write a message..." required autocomplete="off">
                                    <button class="btn btn-primary-gradient px-4 rounded-end-pill fw-semibold text-sm" type="submit">
                                        <i class="fa-solid fa-paper-plane"></i>
                                    </button>
                                </div>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
