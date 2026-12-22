<?php
/**
 * SkillSwap - Exchange Requests Center
 */
$page_title = "Exchange Requests Center";
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

require_login(); // Force user authentication

$user_id = $_SESSION['user_id'];
$error_msg = "";
$success_msg = "";

// --------------------------------------------------
// POST ACTIONS FOR ACCEPT/REJECT/COMPLETE
// --------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $request_id = (int)($_POST['request_id'] ?? 0);

    if ($request_id > 0) {
        try {
            // Verify current user ownership of the request
            $stmt = $pdo->prepare("SELECT * FROM exchange_requests WHERE id = ?");
            $stmt->execute([$request_id]);
            $request = $stmt->fetch();

            if ($request) {
                if ($action === 'accept' && $request['receiver_id'] === $user_id) {
                    // Update state to accepted
                    $stmt = $pdo->prepare("UPDATE exchange_requests SET status = 'accepted' WHERE id = ?");
                    $stmt->execute([$request_id]);

                    // Add Notification to Sender
                    $stmt = $pdo->prepare("INSERT INTO notifications (user_id, type, title, content, link) VALUES (?, 'request_accepted', 'Request Accepted', 'Your swap request was accepted! You can now start chatting.', 'messages.php')");
                    $stmt->execute([$request['sender_id']]);

                    $success_msg = "Request accepted successfully. You can now message them!";
                } elseif ($action === 'reject' && $request['receiver_id'] === $user_id) {
                    // Update state to rejected
                    $stmt = $pdo->prepare("UPDATE exchange_requests SET status = 'rejected' WHERE id = ?");
                    $stmt->execute([$request_id]);

                    // Notification
                    $stmt = $pdo->prepare("INSERT INTO notifications (user_id, type, title, content, link) VALUES (?, 'request_rejected', 'Request Declined', 'Your swap request was declined.', 'requests.php')");
                    $stmt->execute([$request['sender_id']]);

                    $success_msg = "Request declined.";
                } elseif ($action === 'complete' && ($request['sender_id'] === $user_id || $request['receiver_id'] === $user_id)) {
                    // Update state to completed
                    $stmt = $pdo->prepare("UPDATE exchange_requests SET status = 'completed' WHERE id = ?");
                    $stmt->execute([$request_id]);

                    // Alert other partner
                    $target_user_id = ($request['sender_id'] === $user_id) ? $request['receiver_id'] : $request['sender_id'];
                    $stmt = $pdo->prepare("INSERT INTO notifications (user_id, type, title, content, link) VALUES (?, 'request_completed', 'Swap Completed', 'A skill swap was marked completed. Please leave rating feedback.', 'requests.php')");
                    $stmt->execute([$target_user_id]);

                    $success_msg = "Swap marked as completed. Please leave rating feedback!";
                }
            } else {
                $error_msg = "Request proposal not found.";
            }
        } catch (Exception $e) {
            $error_msg = "Action failed: " . $e->getMessage();
        }
    }
}

// --------------------------------------------------
// FETCH INCOMING REQUESTS
// --------------------------------------------------
$incoming_requests = [];
try {
    $stmt = $pdo->prepare("
        SELECT r.*, u.id as user_id, u.name as user_name, u.profile_pic, u.reputation,
               s1.title as offered_skill, s2.title as wanted_skill
        FROM exchange_requests r
        JOIN users u ON r.sender_id = u.id
        JOIN skills s1 ON r.offered_skill_id = s1.id
        JOIN skills s2 ON r.wanted_skill_id = s2.id
        WHERE r.receiver_id = ?
        ORDER BY r.created_at DESC
    ");
    $stmt->execute([$user_id]);
    $incoming_requests = $stmt->fetchAll();
} catch (Exception $e) {
    //
}

// --------------------------------------------------
// FETCH OUTGOING REQUESTS
// --------------------------------------------------
$outgoing_requests = [];
try {
    $stmt = $pdo->prepare("
        SELECT r.*, u.id as user_id, u.name as user_name, u.profile_pic, u.reputation,
               s1.title as offered_skill, s2.title as wanted_skill,
               (SELECT COUNT(*) FROM feedback f WHERE f.request_id = r.id AND f.reviewer_id = ?) as feedback_given
        FROM exchange_requests r
        JOIN users u ON r.receiver_id = u.id
        JOIN skills s1 ON r.offered_skill_id = s1.id
        JOIN skills s2 ON r.wanted_skill_id = s2.id
        WHERE r.sender_id = ?
        ORDER BY r.created_at DESC
    ");
    $stmt->execute([$user_id, $user_id]);
    $outgoing_requests = $stmt->fetchAll();
} catch (Exception $e) {
    //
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
        <a href="requests.php" class="sidebar-menu-link active">
            <i class="fa-solid fa-handshake"></i>
            <span>Exchanges</span>
        </a>
        <a href="messages.php" class="sidebar-menu-link">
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
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-bold mb-0 text-dark">Exchange Center</h3>
                <p class="text-muted text-sm mb-0">Accept proposals, manage active chats, and rate completed swaps.</p>
            </div>
        </div>

        <?php if (!empty($error_msg)): ?>
            <div class="alert alert-danger border-0 text-sm py-2 px-3 mb-3 d-flex align-items-center gap-2">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <span><?php echo sanitize($error_msg); ?></span>
            </div>
        <?php endif; ?>
        <?php if (!empty($success_msg)): ?>
            <div class="alert alert-success border-0 text-sm py-2 px-3 mb-3 d-flex align-items-center gap-2">
                <i class="fa-solid fa-circle-check"></i>
                <span><?php echo sanitize($success_msg); ?></span>
            </div>
        <?php endif; ?>

        <!-- INCOMING PROPOSALS SECTION -->
        <div class="card card-premium p-4 mb-4">
            <h5 class="fw-bold mb-3 text-dark"><i class="fa-solid fa-envelope-open text-primary me-2"></i>Incoming Swap Proposals</h5>
            <?php if (empty($incoming_requests)): ?>
                <div class="text-center py-4 text-muted">
                    <i class="fa-solid fa-handshake-slash fs-2 mb-2 opacity-50"></i>
                    <p class="text-xs mb-0">No incoming exchange proposals found.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table align-middle text-sm mb-0">
                        <thead>
                            <tr class="text-muted text-xs">
                                <th>Sender</th>
                                <th>They Teach You</th>
                                <th>You Teach Them</th>
                                <th>Personal Message</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($incoming_requests as $req): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <img src="uploads/<?php echo sanitize($req['profile_pic']); ?>" alt="Avatar" class="avatar-sm rounded-circle border">
                                            <div>
                                                <small class="fw-bold d-block text-dark"><?php echo sanitize($req['user_name']); ?></small>
                                                <small class="text-warning text-xxs"><i class="fa-solid fa-star"></i> <?php echo number_format($req['reputation'], 1); ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td><span class="badge badge-offer"><?php echo sanitize($req['offered_skill']); ?></span></td>
                                    <td><span class="badge badge-want"><?php echo sanitize($req['wanted_skill']); ?></span></td>
                                    <td class="text-muted text-xs text-wrap" style="max-width: 250px;">
                                        "<?php echo sanitize($req['message']); ?>"
                                    </td>
                                    <td>
                                        <?php if ($req['status'] === 'pending'): ?>
                                            <div class="d-flex gap-2">
                                                <form action="requests.php" method="POST" style="display:inline;">
                                                    <input type="hidden" name="request_id" value="<?php echo $req['id']; ?>">
                                                    <input type="hidden" name="action" value="accept">
                                                    <button type="submit" class="btn btn-sm btn-success rounded-pill px-3 py-1">Accept</button>
                                                </form>
                                                <form action="requests.php" method="POST" style="display:inline;">
                                                    <input type="hidden" name="request_id" value="<?php echo $req['id']; ?>">
                                                    <input type="hidden" name="action" value="reject">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3 py-1">Reject</button>
                                                </form>
                                            </div>
                                        <?php else: ?>
                                            <span class="badge bg-secondary"><?php echo ucfirst($req['status']); ?></span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- SENT PROPOSALS SECTION -->
        <div class="card card-premium p-4">
            <h5 class="fw-bold mb-3 text-dark"><i class="fa-solid fa-paper-plane text-success me-2"></i>Sent Proposals & Actions</h5>
            <?php if (empty($outgoing_requests)): ?>
                <div class="text-center py-4 text-muted">
                    <i class="fa-solid fa-paper-plane fs-3 mb-2 opacity-50"></i>
                    <p class="text-xs mb-0">No outgoing requests sent yet. Search skills to connect!</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table align-middle text-sm mb-0">
                        <thead>
                            <tr class="text-muted text-xs">
                                <th>Recipient</th>
                                <th>They Teach You</th>
                                <th>You Teach Them</th>
                                <th>Status</th>
                                <th>Action Link</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($outgoing_requests as $req): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <img src="uploads/<?php echo sanitize($req['profile_pic']); ?>" alt="Avatar" class="avatar-sm rounded-circle border">
                                            <div>
                                                <small class="fw-bold d-block text-dark"><?php echo sanitize($req['user_name']); ?></small>
                                                <small class="text-warning text-xxs"><i class="fa-solid fa-star"></i> <?php echo number_format($req['reputation'], 1); ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td><span class="badge badge-offer"><?php echo sanitize($req['wanted_skill']); ?></span></td>
                                    <td><span class="badge badge-want"><?php echo sanitize($req['offered_skill']); ?></span></td>
                                    <td>
                                        <?php
                                        $status = $req['status'];
                                        $badge_class = 'bg-secondary';
                                        if ($status === 'pending') $badge_class = 'bg-warning text-dark';
                                        elseif ($status === 'accepted') $badge_class = 'bg-primary text-white';
                                        elseif ($status === 'rejected') $badge_class = 'bg-danger text-white';
                                        elseif ($status === 'completed') $badge_class = 'bg-success text-white';
                                        ?>
                                        <span class="badge <?php echo $badge_class; ?> rounded-pill px-3 py-1 text-xs"><?php echo ucfirst($status); ?></span>
                                    </td>
                                    <td>
                                        <div class="d-flex gap-2">
                                            <?php if ($status === 'accepted'): ?>
                                                <a href="messages.php?request_id=<?php echo $req['id']; ?>" class="btn btn-sm btn-primary rounded-pill px-3 py-1 text-xs">
                                                    <i class="fa-regular fa-comment me-1"></i> Chat
                                                </a>
                                                <form action="requests.php" method="POST" style="display:inline;">
                                                    <input type="hidden" name="request_id" value="<?php echo $req['id']; ?>">
                                                    <input type="hidden" name="action" value="complete">
                                                    <button type="submit" class="btn btn-sm btn-success rounded-pill px-3 py-1 text-xs">
                                                        <i class="fa-solid fa-circle-check me-1"></i> Complete Swap
                                                    </button>
                                                </form>
                                            <?php elseif ($status === 'completed'): ?>
                                                <?php if ($req['feedback_given'] == 0): ?>
                                                    <a href="feedback.php?request_id=<?php echo $req['id']; ?>" class="btn btn-sm btn-warning rounded-pill px-3 py-1 text-xs text-dark">
                                                        <i class="fa-regular fa-star me-1"></i> Rate Swap
                                                    </a>
                                                <?php else: ?>
                                                    <span class="text-xs text-muted"><i class="fa-solid fa-check-double text-success"></i> Feedback Sent</span>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="text-xs text-muted">-</span>
                                            <?php endif; ?>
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

<?php require_once __DIR__ . '/includes/footer.php'; ?>
