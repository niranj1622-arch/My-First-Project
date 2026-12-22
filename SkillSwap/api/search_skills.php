<?php
/**
 * SkillSwap - AJAX Skill Search API
 * Returns JSON dataset matching filters
 */
header('Content-Type: application/json');

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

$query = $_GET['q'] ?? '';
$category = $_GET['category'] ?? '';
$level = $_GET['level'] ?? '';
$type = $_GET['type'] ?? 'offer'; // defaults to offers

try {
    $where = ["u.role = 'user'"];
    $params = [];

    // Search keywords
    if (!empty($query)) {
        $where[] = "(s.title LIKE ? OR s.description LIKE ? OR u.name LIKE ?)";
        $params[] = "%$query%";
        $params[] = "%$query%";
        $params[] = "%$query%";
    }

    // Category filter
    if (!empty($category)) {
        $where[] = "s.category_id = ?";
        $params[] = (int)$category;
    }

    // Experience Level filter
    if (!empty($level)) {
        $where[] = "s.level = ?";
        $params[] = $level;
    }

    // Listing Type filter (offer or want)
    if (!empty($type)) {
        $where[] = "s.type = ?";
        $params[] = $type;
    }

    $where_sql = implode(' AND ', $where);

    $sql = "
        SELECT s.*, u.name as user_name, u.profile_pic, u.reputation, c.name as category_name
        FROM skills s
        JOIN users u ON s.user_id = u.id
        JOIN categories c ON s.category_id = c.id
        WHERE $where_sql
        ORDER BY s.created_at DESC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $skills = $stmt->fetchAll();

    echo json_encode($skills);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'API search failed: ' . $e->getMessage()]);
}
?>
