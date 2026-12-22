<?php
/**
 * SkillSwap - AJAX Real-Time Chat API
 * Handles message retrieval and posting
 */
header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

// Enforce login
if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized access.']);
    exit;
}

$user_id = $_SESSION['user_id'];

// 1. GET METHOD: FETCH MESSAGES
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $request_id = isset($_GET['request_id']) ? (int)$_GET['request_id'] : 0;

    if ($request_id === 0) {
        http_response_code(400);
        echo json_encode(['error' => 'Missing request_id.']);
        exit;
    }

    try {
        // Verify current user ownership of the request
        $stmt = $pdo->prepare("SELECT sender_id, receiver_id FROM exchange_requests WHERE id = ? AND status IN ('accepted', 'completed')");
        $stmt->execute([$request_id]);
        $request = $stmt->fetch();

        if (!$request || ($request['sender_id'] !== $user_id && $request['receiver_id'] !== $user_id)) {
            http_response_code(403);
            echo json_encode(['error' => 'Forbidden access to chat details.']);
            exit;
        }

        // Fetch messages
        $stmt = $pdo->prepare("
            SELECT m.*, (m.sender_id = ?) as is_me 
            FROM messages m 
            WHERE m.request_id = ? 
            ORDER BY m.created_at ASC
        ");
        $stmt->execute([$user_id, $request_id]);
        $raw_messages = $stmt->fetchAll();

        // Format dates cleanly
        $formatted_messages = [];
        foreach ($raw_messages as $msg) {
            $formatted_messages[] = [
                'id' => $msg['id'],
                'message' => $msg['message'],
                'is_me' => (bool)$msg['is_me'],
                'time' => date('H:i', strtotime($msg['created_at'])),
                'date' => date('M d', strtotime($msg['created_at']))
            ];
        }

        echo json_encode($formatted_messages);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to fetch messages: ' . $e->getMessage()]);
    }
    exit;
}

// 2. POST METHOD: SUBMIT NEW MESSAGE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $request_id = isset($_POST['request_id']) ? (int)$_POST['request_id'] : 0;
    $message = trim($_POST['message'] ?? '');

    if ($request_id === 0 || empty($message)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Missing parameters.']);
        exit;
    }

    try {
        // Verify user involvement in accepted swap
        $stmt = $pdo->prepare("SELECT sender_id, receiver_id FROM exchange_requests WHERE id = ? AND status = 'accepted'");
        $stmt->execute([$request_id]);
        $request = $stmt->fetch();

        if (!$request || ($request['sender_id'] !== $user_id && $request['receiver_id'] !== $user_id)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Forbidden access.']);
            exit;
        }

        // Write message log
        $ins_stmt = $pdo->prepare("INSERT INTO messages (request_id, sender_id, message) VALUES (?, ?, ?)");
        $ins_stmt->execute([$request_id, $user_id, $message]);

        // Send a notification alert to the partner
        $partner_id = ($request['sender_id'] === $user_id) ? $request['receiver_id'] : $request['sender_id'];
        $sender_name = $_SESSION['user_name'];
        
        // Only notify if there is no other unread message notification from this request to avoid spamming
        $notif_chk = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND type = 'message' AND is_read = 0 AND link LIKE ?");
        $notif_chk->execute([$partner_id, "%request_id=$request_id%"]);
        if ($notif_chk->fetchColumn() == 0) {
            $notif_stmt = $pdo->prepare("
                INSERT INTO notifications (user_id, type, title, content, link)
                VALUES (?, 'message', 'New Message', 'You received a message from $sender_name.', 'messages.php?request_id=$request_id')
            ");
            $notif_stmt->execute([$partner_id]);
        }

        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'API failed to post message: ' . $e->getMessage()]);
    }
    exit;
}
?>
