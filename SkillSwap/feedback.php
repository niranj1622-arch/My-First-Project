<?php
/**
 * SkillSwap - Feedback & Review Submission
 */
$page_title = "Leave Swap Feedback";
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

require_login(); // Force user authentication

$user_id = $_SESSION['user_id'];
$request_id = isset($_GET['request_id']) ? (int)$_GET['request_id'] : 0;

if ($request_id === 0) {
    header("Location: requests.php");
    exit;
}

// 1. Fetch swap details to verify legitimacy
$stmt = $pdo->prepare("
    SELECT r.*, 
           u1.name as sender_name, u1.id as sender_id,
           u2.name as receiver_name, u2.id as receiver_id
    FROM exchange_requests r
    JOIN users u1 ON r.sender_id = u1.id
    JOIN users u2 ON r.receiver_id = u2.id
    WHERE r.id = ? AND r.status = 'completed' AND (r.sender_id = ? OR r.receiver_id = ?)
");
$stmt->execute([$request_id, $user_id, $user_id]);
$request = $stmt->fetch();

if (!$request) {
    die("Invalid request or swap not completed yet.");
}

// Define reviewer and reviewee roles
$reviewer_id = $user_id;
$reviewee_id = ($request['sender_id'] === $user_id) ? $request['receiver_id'] : $request['sender_id'];
$reviewee_name = ($request['sender_id'] === $user_id) ? $request['receiver_name'] : $request['sender_name'];

// 2. Check if feedback is already submitted by this user
$check_stmt = $pdo->prepare("SELECT COUNT(*) FROM feedback WHERE request_id = ? AND reviewer_id = ?");
$check_stmt->execute([$request_id, $reviewer_id]);
if ($check_stmt->fetchColumn() > 0) {
    die("Feedback review already submitted for this swap.");
}

$error_msg = "";
$success_msg = "";

// 3. Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rating = isset($_POST['rating']) ? (int)$_POST['rating'] : 0;
    $comment = trim($_POST['comment'] ?? '');

    if ($rating < 1 || $rating > 5) {
        $error_msg = "Please select a rating between 1 and 5 stars.";
    } else {
        try {
            $pdo->beginTransaction();

            // Insert feedback
            $insert_stmt = $pdo->prepare("INSERT INTO feedback (request_id, reviewer_id, reviewee_id, rating, comment) VALUES (?, ?, ?, ?, ?)");
            $insert_stmt->execute([$request_id, $reviewer_id, $reviewee_id, $rating, $comment]);

            // Recalculate and update user's reputation score
            $rep_stmt = $pdo->prepare("SELECT AVG(rating) FROM feedback WHERE reviewee_id = ?");
            $rep_stmt->execute([$reviewee_id]);
            $avg_rating = $rep_stmt->fetchColumn();

            $upd_user_stmt = $pdo->prepare("UPDATE users SET reputation = ? WHERE id = ?");
            $upd_user_stmt->execute([$avg_rating, $reviewee_id]);

            // Add notification to reviewee
            $notif_stmt = $pdo->prepare("INSERT INTO notifications (user_id, type, title, content, link) VALUES (?, 'feedback', 'New Feedback Received', 'You received a new review with rating score $rating/5.', 'profile.php')");
            $notif_stmt->execute([$reviewee_id]);

            $pdo->commit();

            $success_msg = "Feedback submitted successfully! Redirecting...";
            header("Refresh: 2; URL=requests.php");
        } catch (Exception $e) {
            $pdo->rollBack();
            $error_msg = "Submission failed: " . $e->getMessage();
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
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="card card-premium p-4 p-md-5">
                    <div class="text-center mb-4">
                        <h4 class="fw-bold text-dark">Rate Your Partner</h4>
                        <p class="text-muted text-sm">Please rate your skill exchange experience with <span class="fw-bold text-primary"><?php echo sanitize($reviewee_name); ?></span>.</p>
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

                    <form action="feedback.php?request_id=<?php echo $request_id; ?>" method="POST">
                        <!-- Rating Star Selector -->
                        <div class="text-center mb-4">
                            <label class="form-label text-sm fw-bold d-block mb-2">Overall Rating Score</label>
                            <div class="rating-stars">
                                <input type="radio" id="star5" name="rating" value="5" required>
                                <label for="star5" title="5 stars"><i class="fa-solid fa-star"></i></label>
                                <input type="radio" id="star4" name="rating" value="4">
                                <label for="star4" title="4 stars"><i class="fa-solid fa-star"></i></label>
                                <input type="radio" id="star3" name="rating" value="3">
                                <label for="star3" title="3 stars"><i class="fa-solid fa-star"></i></label>
                                <input type="radio" id="star2" name="rating" value="2">
                                <label for="star2" title="2 stars"><i class="fa-solid fa-star"></i></label>
                                <input type="radio" id="star1" name="rating" value="1">
                                <label for="star1" title="1 star"><i class="fa-solid fa-star"></i></label>
                            </div>
                        </div>

                        <!-- Written Comment -->
                        <div class="mb-4">
                            <label for="comment" class="form-label text-sm fw-bold">Review Comment</label>
                            <textarea name="comment" id="comment" rows="4" class="form-control" placeholder="Share your experience learning/teaching with them. How did it go? What was helpful?" maxlength="500"></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary-gradient w-100 rounded-pill py-2.5 fw-bold">Submit Review</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
