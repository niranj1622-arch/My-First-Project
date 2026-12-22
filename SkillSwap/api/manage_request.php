<?php
/**
 * SkillSwap - AJAX/Form Request Operations API
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

// Enforce authentication
if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit;
}

$user_id = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';

// 1. MARK NOTIFICATIONS AS READ (AJAX JSON)
if ($action === 'mark_notifications_read') {
    header('Content-Type: application/json');
    try {
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
        $stmt->execute([$user_id]);
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// 2. SEND SWAP REQUEST (Form Action POST Redirect)
if ($action === 'send_request') {
    $receiver_id = (int)($_POST['receiver_id'] ?? 0);
    $offered_skill_id = (int)($_POST['offered_skill_id'] ?? 0);
    $wanted_skill_id = (int)($_POST['wanted_skill_id'] ?? 0);
    $message = trim($_POST['message'] ?? '');

    if ($receiver_id === 0 || $offered_skill_id === 0 || $wanted_skill_id === 0) {
        die("Invalid swap proposal parameters.");
    }

    if ($receiver_id === $user_id) {
        die("You cannot request a skill swap with yourself.");
    }

    try {
        // Check for existing pending/accepted swap request between these users
        $chk_stmt = $pdo->prepare("
            SELECT COUNT(*) FROM exchange_requests 
            WHERE ((sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?)) 
            AND status IN ('pending', 'accepted')
        ");
        $chk_stmt->execute([$user_id, $receiver_id, $receiver_id, $user_id]);
        if ($chk_stmt->fetchColumn() > 0) {
            die("An active or pending swap request already exists between you two.");
        }

        // Insert swap request
        $ins_stmt = $pdo->prepare("
            INSERT INTO exchange_requests (sender_id, receiver_id, offered_skill_id, wanted_skill_id, status, message)
            VALUES (?, ?, ?, ?, 'pending', ?)
        ");
        $ins_stmt->execute([$user_id, $receiver_id, $offered_skill_id, $wanted_skill_id, $message]);
        
        // Add Notification to recipient
        $sender_name = $_SESSION['user_name'];
        $notif_stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, type, title, content, link)
            VALUES (?, 'request_sent', 'New Swap Proposal', 'You received a new swap proposal from $sender_name.', 'requests.php')
        ");
        $notif_stmt->execute([$receiver_id]);

        // Redirect with success flash
        header("Location: ../requests.php?success=1");
        exit;
    } catch (Exception $e) {
        die("Failed to propose swap: " . $e->getMessage());
    }
}

// Fallback error
http_response_code(400);
echo json_encode(['success' => false, 'message' => 'Invalid API action.']);
exit;
?>
