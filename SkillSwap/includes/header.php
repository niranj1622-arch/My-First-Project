<?php
/**
 * SkillSwap - Shared HTML Header & Navigation
 */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

$unread_requests_count = 0;
$unread_notifications_count = 0;

if (is_logged_in()) {
    $current_user_id = $_SESSION['user_id'];
    
    // Count pending incoming exchange requests
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM exchange_requests WHERE receiver_id = ? AND status = 'pending'");
    $stmt->execute([$current_user_id]);
    $unread_requests_count = $stmt->fetchColumn();

    // Count unread notifications
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$current_user_id]);
    $unread_notifications_count = $stmt->fetchColumn();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? sanitize($page_title) . " - SkillSwap" : "SkillSwap - Modern Skill Exchange Platform"; ?></title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts (Outfit & Plus Jakarta Sans) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo is_admin() && strpos($_SERVER['PHP_SELF'], '/admin/') !== false ? '../assets/css/style.css' : 'assets/css/style.css'; ?>">
</head>
<body>

    <!-- Main Navigation Bar -->
    <nav class="navbar navbar-expand-lg sticky-top navbar-custom">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="<?php echo is_admin() && strpos($_SERVER['PHP_SELF'], '/admin/') !== false ? '../index.php' : 'index.php'; ?>">
                <div class="brand-icon me-2">
                    <i class="fa-solid fa-arrows-rotate fa-spin-hover text-gradient"></i>
                </div>
                <span class="brand-text">Skill<span class="text-primary-gradient">Swap</span></span>
            </a>
            
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
                <i class="fa-solid fa-bars text-dark"></i>
            </button>
            
            <div class="collapse navbar-collapse" id="mainNavbar">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-4">
                    <li class="nav-item">
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>" href="<?php echo is_admin() && strpos($_SERVER['PHP_SELF'], '/admin/') !== false ? '../index.php' : 'index.php'; ?>">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'search.php' ? 'active' : ''; ?>" href="<?php echo is_admin() && strpos($_SERVER['PHP_SELF'], '/admin/') !== false ? '../search.php' : 'search.php'; ?>">Explore Skills</a>
                    </li>
                    <?php if (is_logged_in()): ?>
                        <li class="nav-item">
                            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>" href="<?php echo is_admin() && strpos($_SERVER['PHP_SELF'], '/admin/') !== false ? '../dashboard.php' : 'dashboard.php'; ?>">Dashboard</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'requests.php' ? 'active' : ''; ?>" href="<?php echo is_admin() && strpos($_SERVER['PHP_SELF'], '/admin/') !== false ? '../requests.php' : 'requests.php'; ?>">
                                Requests 
                                <?php if ($unread_requests_count > 0): ?>
                                    <span class="badge bg-danger rounded-pill ms-1"><?php echo $unread_requests_count; ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'messages.php' ? 'active' : ''; ?>" href="<?php echo is_admin() && strpos($_SERVER['PHP_SELF'], '/admin/') !== false ? '../messages.php' : 'messages.php'; ?>">
                                Messages
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
                
                <div class="d-flex align-items-center gap-3">
                    <?php if (is_logged_in()): ?>
                        <!-- User notifications dropdown -->
                        <div class="dropdown">
                            <button class="btn btn-icon position-relative" type="button" id="notificationDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fa-regular fa-bell fs-5"></i>
                                <?php if ($unread_notifications_count > 0): ?>
                                    <span class="position-absolute top-0 start-100 translate-middle p-1 bg-danger border border-light rounded-circle">
                                        <span class="visually-hidden">New alerts</span>
                                    </span>
                                <?php endif; ?>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end notification-dropdown shadow border-0 py-0" aria-labelledby="notificationDropdown">
                                <div class="dropdown-header d-flex justify-content-between align-items-center border-bottom p-3">
                                    <h6 class="mb-0 fw-bold">Notifications</h6>
                                    <?php if ($unread_notifications_count > 0): ?>
                                        <a href="#" class="text-decoration-none text-xs text-primary" id="markAllRead">Mark all read</a>
                                    <?php endif; ?>
                                </div>
                                <div class="notification-list" style="max-height: 300px; overflow-y: auto;">
                                    <?php
                                    $notif_stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
                                    $notif_stmt->execute([$current_user_id]);
                                    $notifications = $notif_stmt->fetchAll();

                                    if (empty($notifications)):
                                    ?>
                                        <div class="p-4 text-center text-muted">
                                            <i class="fa-regular fa-bell-slash fs-2 mb-2 d-block opacity-50"></i>
                                            <small>No notifications yet</small>
                                        </div>
                                    <?php else: 
                                        foreach ($notifications as $notif):
                                            $bg_class = $notif['is_read'] ? '' : 'bg-light-info';
                                    ?>
                                            <a class="dropdown-item p-3 border-bottom d-flex align-items-start gap-2 text-wrap <?php echo $bg_class; ?>" href="<?php echo sanitize($notif['link']); ?>">
                                                <div class="notif-badge-icon mt-1">
                                                    <?php
                                                    switch ($notif['type']) {
                                                        case 'request_sent':
                                                        case 'request_accepted':
                                                        case 'request_completed':
                                                            echo '<i class="fa-solid fa-handshake text-success"></i>';
                                                            break;
                                                        case 'request_rejected':
                                                            echo '<i class="fa-solid fa-circle-xmark text-danger"></i>';
                                                            break;
                                                        case 'message':
                                                            echo '<i class="fa-regular fa-comment text-primary"></i>';
                                                            break;
                                                        case 'feedback':
                                                            echo '<i class="fa-regular fa-star text-warning"></i>';
                                                            break;
                                                        default:
                                                            echo '<i class="fa-regular fa-bell text-secondary"></i>';
                                                    }
                                                    ?>
                                                </div>
                                                <div>
                                                    <p class="mb-1 text-sm text-dark fw-semibold"><?php echo sanitize($notif['title']); ?></p>
                                                    <p class="mb-1 text-xs text-muted"><?php echo sanitize($notif['content']); ?></p>
                                                    <span class="text-xxs text-muted d-block"><?php echo date('M d, H:i', strtotime($notif['created_at'])); ?></span>
                                                </div>
                                            </a>
                                    <?php 
                                        endforeach;
                                    endif; 
                                    ?>
                                </div>
                            </ul>
                        </div>

                        <!-- User Profile Dropdown -->
                        <div class="dropdown">
                            <a href="#" class="d-flex align-items-center text-decoration-none dropdown-toggle gap-2" id="profileDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                                <img src="<?php echo is_admin() && strpos($_SERVER['PHP_SELF'], '/admin/') !== false ? '../uploads/' : 'uploads/'; ?><?php echo isset($_SESSION['user_pic']) && !empty($_SESSION['user_pic']) ? sanitize($_SESSION['user_pic']) : 'default_avatar.svg'; ?>" alt="Profile" class="avatar-sm rounded-circle border border-primary border-2">
                                <span class="d-none d-lg-inline text-dark fw-medium"><?php echo sanitize($_SESSION['user_name']); ?></span>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2" aria-labelledby="profileDropdown">
                                <li>
                                    <a class="dropdown-item py-2" href="<?php echo is_admin() && strpos($_SERVER['PHP_SELF'], '/admin/') !== false ? '../profile.php' : 'profile.php'; ?>">
                                        <i class="fa-regular fa-user me-2 text-primary"></i> My Profile
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item py-2" href="<?php echo is_admin() && strpos($_SERVER['PHP_SELF'], '/admin/') !== false ? '../dashboard.php' : 'dashboard.php'; ?>">
                                        <i class="fa-solid fa-chart-line me-2 text-success"></i> My Dashboard
                                    </a>
                                </li>
                                <?php if (is_admin()): ?>
                                    <li><hr class="dropdown-divider"></li>
                                    <li>
                                        <a class="dropdown-item py-2 fw-semibold text-danger" href="<?php echo strpos($_SERVER['PHP_SELF'], '/admin/') !== false ? 'index.php' : 'admin/index.php'; ?>">
                                            <i class="fa-solid fa-lock me-2"></i> Admin Panel
                                        </a>
                                    </li>
                                <?php endif; ?>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <a class="dropdown-item py-2 text-secondary" href="<?php echo is_admin() && strpos($_SERVER['PHP_SELF'], '/admin/') !== false ? '../logout.php' : 'logout.php'; ?>">
                                        <i class="fa-solid fa-arrow-right-from-bracket me-2"></i> Logout
                                    </a>
                                </li>
                            </ul>
                        </div>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-link text-decoration-none fw-medium text-dark">Log In</a>
                        <a href="register.php" class="btn btn-primary-gradient px-4 py-2 rounded-pill fw-semibold">Sign Up</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>
    <main class="main-wrapper">
