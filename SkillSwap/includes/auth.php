<?php
/**
 * SkillSwap - Authentication & Helper Utilities
 * Provides functions for session validation, profile completion metrics, and matching logic.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Checks if user is logged in
 */
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

/**
 * Enforces user authentication, redirects to login if not authenticated
 */
function require_login() {
    if (!is_logged_in()) {
        header("Location: login.php");
        exit;
    }
}

/**
 * Checks if logged in user is an administrator
 */
function is_admin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

/**
 * Enforces admin authorization, redirects to admin login if not authenticated
 */
function require_admin() {
    if (!is_admin()) {
        header("Location: " . (is_logged_in() ? "../dashboard.php" : "login.php"));
        exit;
    }
}

/**
 * Calculates Profile Completion Percentage (0-100)
 * Metric: Name (15%), Custom Avatar (15%), Bio (20%), Offered Skills (25%), Wanted Skills (25%)
 */
function calculate_profile_completion($pdo, $user_id) {
    $score = 0;

    // Fetch user details
    $stmt = $pdo->prepare("SELECT name, bio, profile_pic FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();

    if ($user) {
        if (!empty($user['name'])) $score += 15;
        if (!empty($user['profile_pic']) && $user['profile_pic'] !== 'default_avatar.svg') $score += 15;
        if (!empty($user['bio']) && trim($user['bio']) !== '') $score += 20;
    }

    // Check skills offered
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM skills WHERE user_id = ? AND type = 'offer'");
    $stmt->execute([$user_id]);
    $offered_count = $stmt->fetchColumn();
    if ($offered_count > 0) $score += 25;

    // Check skills wanted
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM skills WHERE user_id = ? AND type = 'want'");
    $stmt->execute([$user_id]);
    $wanted_count = $stmt->fetchColumn();
    if ($wanted_count > 0) $score += 25;

    return $score;
}

/**
 * Suggests matching skill exchanges.
 * Matches users whose 'offered' skill categories align with the current user's 'wanted' skill categories,
 * AND/OR whose 'wanted' skill categories align with the current user's 'offered' skill categories.
 */
function get_skill_matches($pdo, $user_id, $limit = 5) {
    // 1. Get current user's offered category IDs
    $stmt = $pdo->prepare("SELECT category_id FROM skills WHERE user_id = ? AND type = 'offer'");
    $stmt->execute([$user_id]);
    $offered_cats = $stmt->fetchAll(PDO::FETCH_COLUMN);

    // 2. Get current user's wanted category IDs
    $stmt = $pdo->prepare("SELECT category_id FROM skills WHERE user_id = ? AND type = 'want'");
    $stmt->execute([$user_id]);
    $wanted_cats = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (empty($offered_cats) && empty($wanted_cats)) {
        // Fallback: Recommend highly rated users if user hasn't defined skills yet
        $stmt = $pdo->prepare("SELECT id, name, username, bio, profile_pic, reputation 
                               FROM users WHERE id != ? AND role = 'user' 
                               ORDER BY reputation DESC LIMIT ?");
        $stmt->execute([$user_id, $limit]);
        return $stmt->fetchAll();
    }

    // Build matching query
    // We want to find other users who:
    // Case A: Offer a skill category that current user wants (Category Match Type: Learn Match)
    // Case B: Want a skill category that current user offers (Category Match Type: Teach Match)
    
    $where_clauses = [];
    $params = [$user_id]; // Exclude self

    if (!empty($wanted_cats)) {
        // Find other users who offer what current user wants
        $in_wanted = implode(',', array_map('intval', $wanted_cats));
        $where_clauses[] = "s.category_id IN ($in_wanted) AND s.type = 'offer'";
    }

    if (!empty($offered_cats)) {
        // Find other users who want what current user offers
        $in_offered = implode(',', array_map('intval', $offered_cats));
        $where_clauses[] = "s.category_id IN ($in_offered) AND s.type = 'want'";
    }

    $where_sql = implode(' OR ', $where_clauses);

    $sql = "SELECT DISTINCT u.id, u.name, u.username, u.bio, u.profile_pic, u.reputation 
            FROM users u
            JOIN skills s ON u.id = s.user_id
            WHERE u.id != ? AND u.role = 'user' AND ($where_sql)
            ORDER BY u.reputation DESC
            LIMIT ?";
    
    $params[] = $limit;
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Clean user inputs for secure display (prevents XSS)
 */
function sanitize($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}
?>
