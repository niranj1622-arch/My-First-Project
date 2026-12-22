<?php
/**
 * SkillSwap - User Dashboard
 */
$page_title = "My Dashboard";
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

require_login(); // Force user authentication

$user_id = $_SESSION['user_id'];

// 1. Calculate profile completion percentage
$completion_pct = calculate_profile_completion($pdo, $user_id);

// 2. Fetch User Stats
try {
    // Total completed swaps
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM exchange_requests 
                           WHERE (sender_id = ? OR receiver_id = ?) AND status = 'completed'");
    $stmt->execute([$user_id, $user_id]);
    $completed_swaps = $stmt->fetchColumn();

    // Active swaps (pending or accepted)
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM exchange_requests 
                           WHERE (sender_id = ? OR receiver_id = ?) AND status IN ('pending', 'accepted')");
    $stmt->execute([$user_id, $user_id]);
    $active_swaps = $stmt->fetchColumn();

    // Reputation Score
    $stmt = $pdo->prepare("SELECT reputation FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $reputation = $stmt->fetchColumn();
} catch (Exception $e) {
    $completed_swaps = 0;
    $active_swaps = 0;
    $reputation = 5.0;
}

// 3. Fetch Skill Matching Suggestions
$matches = get_skill_matches($pdo, $user_id, 3);

// 4. Fetch Incoming Requests
try {
    $incoming_stmt = $pdo->prepare("
        SELECT r.*, u.name as sender_name, u.profile_pic, 
               s1.title as offered_skill, s2.title as wanted_skill
        FROM exchange_requests r
        JOIN users u ON r.sender_id = u.id
        JOIN skills s1 ON r.offered_skill_id = s1.id
        JOIN skills s2 ON r.wanted_skill_id = s2.id
        WHERE r.receiver_id = ? AND r.status = 'pending'
        ORDER BY r.created_at DESC LIMIT 3
    ");
    $incoming_stmt->execute([$user_id]);
    $incoming_requests = $incoming_stmt->fetchAll();
} catch (Exception $e) {
    $incoming_requests = [];
}

// 5. Fetch Outgoing Requests
try {
    $outgoing_stmt = $pdo->prepare("
        SELECT r.*, u.name as receiver_name, u.profile_pic,
               s1.title as offered_skill, s2.title as wanted_skill
        FROM exchange_requests r
        JOIN users u ON r.receiver_id = u.id
        JOIN skills s1 ON r.offered_skill_id = s1.id
        JOIN skills s2 ON r.wanted_skill_id = s2.id
        WHERE r.sender_id = ?
        ORDER BY r.created_at DESC LIMIT 3
    ");
    $outgoing_stmt->execute([$user_id]);
    $outgoing_requests = $outgoing_stmt->fetchAll();
} catch (Exception $e) {
    $outgoing_requests = [];
}

// 6. Fetch Chart Data (Categories distribution for user's skills)
$chart_labels = [];
$chart_values = [];
try {
    $chart_stmt = $pdo->prepare("
        SELECT c.name, COUNT(s.id) as count 
        FROM skills s 
        JOIN categories c ON s.category_id = c.id 
        WHERE s.user_id = ? 
        GROUP BY c.id
    ");
    $chart_stmt->execute([$user_id]);
    $chart_data = $chart_stmt->fetchAll();
    
    foreach ($chart_data as $row) {
        $chart_labels[] = $row['name'];
        $chart_values[] = (int)$row['count'];
    }
} catch (Exception $e) {
    // empty datasets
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
        
        <a href="dashboard.php" class="sidebar-menu-link active">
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
        <a href="messages.php" class="sidebar-menu-link">
            <i class="fa-regular fa-comment"></i>
            <span>Conversations</span>
        </a>
        <a href="logout.php" class="sidebar-menu-link mt-auto text-danger">
            <i class="fa-solid fa-arrow-right-from-bracket"></i>
            <span>Logout</span>
        </a>
    </div>

    <!-- Dashboard Content Area -->
    <div class="dashboard-content">
        <!-- Top Metrics row -->
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
            <div>
                <h3 class="fw-bold mb-0 text-dark">Dashboard Overview</h3>
                <p class="text-muted text-sm mb-0">Track and manage your barter exchange requests.</p>
            </div>
            
            <!-- Mobile nav drawer trigger -->
            <div class="d-lg-none w-100 d-flex gap-2">
                <a href="profile.php" class="btn btn-sm btn-outline-primary px-3 rounded-pill">Edit Profile</a>
                <a href="requests.php" class="btn btn-sm btn-outline-secondary px-3 rounded-pill">Exchanges</a>
                <a href="messages.php" class="btn btn-sm btn-outline-success px-3 rounded-pill">Messages</a>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <!-- Profile Completion Meter -->
            <div class="col-12">
                <div class="card card-premium p-4">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-sm fw-bold">Profile Completion Meter</span>
                        <span class="text-xs text-primary fw-bold"><?php echo $completion_pct; ?>%</span>
                    </div>
                    <div class="progress progress-custom">
                        <div class="progress-bar bg-primary-gradient" role="progressbar" style="width: <?php echo $completion_pct; ?>%" aria-valuenow="<?php echo $completion_pct; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                    <?php if ($completion_pct < 100): ?>
                        <small class="text-muted text-xxs mt-2 d-block">
                            <i class="fa-solid fa-circle-info text-primary"></i> 
                            Complete your biography, upload a profile photo, and list both offered/wanted skills to reach 100% and rank higher in searches!
                        </small>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Stats Boxes -->
            <div class="col-md-4">
                <div class="card card-premium p-4 d-flex flex-row align-items-center justify-content-between">
                    <div>
                        <small class="text-muted fw-semibold d-block mb-1 text-xs">Completed Swaps</small>
                        <h2 class="fw-extrabold mb-0"><?php echo $completed_swaps; ?></h2>
                    </div>
                    <div class="bg-light-success rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                        <i class="fa-solid fa-check text-success fs-4"></i>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card card-premium p-4 d-flex flex-row align-items-center justify-content-between">
                    <div>
                        <small class="text-muted fw-semibold d-block mb-1 text-xs">Active Exchanges</small>
                        <h2 class="fw-extrabold mb-0"><?php echo $active_swaps; ?></h2>
                    </div>
                    <div class="bg-light-info rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                        <i class="fa-solid fa-arrows-rotate fa-spin-hover text-primary fs-4"></i>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card card-premium p-4 d-flex flex-row align-items-center justify-content-between">
                    <div>
                        <small class="text-muted fw-semibold d-block mb-1 text-xs">Trust Reputation</small>
                        <h2 class="fw-extrabold mb-0"><?php echo number_format($reputation, 1); ?>/5.0</h2>
                    </div>
                    <div class="bg-light-danger rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                        <i class="fa-solid fa-star text-warning fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- Left Side: Requests Tables -->
            <div class="col-xl-8">
                <!-- INCOMING REQUESTS -->
                <div class="card card-premium mb-4">
                    <div class="card-header bg-transparent border-0 pt-4 px-4 d-flex justify-content-between align-items-center">
                        <h5 class="fw-bold mb-0">Incoming Requests</h5>
                        <a href="requests.php" class="text-xs text-primary text-decoration-none">View All</a>
                    </div>
                    <div class="card-body px-4 pb-4">
                        <?php if (empty($incoming_requests)): ?>
                            <div class="text-center py-4 text-muted">
                                <i class="fa-solid fa-handshake-slash fs-2 mb-2 opacity-50"></i>
                                <p class="text-xs mb-0">No pending incoming requests found.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table align-middle text-sm mb-0">
                                    <thead>
                                        <tr class="text-muted text-xs">
                                            <th>Sender</th>
                                            <th>They Teach You</th>
                                            <th>You Teach Them</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($incoming_requests as $req): ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center gap-2">
                                                        <img src="uploads/<?php echo sanitize($req['profile_pic']); ?>" alt="Avatar" class="avatar-sm rounded-circle border">
                                                        <span class="fw-bold"><?php echo sanitize($req['sender_name']); ?></span>
                                                    </div>
                                                </td>
                                                <td><span class="badge badge-offer"><?php echo sanitize($req['offered_skill']); ?></span></td>
                                                <td><span class="badge badge-want"><?php echo sanitize($req['wanted_skill']); ?></span></td>
                                                <td>
                                                    <div class="d-flex gap-2">
                                                        <form action="api/manage_request.php" method="POST" style="display:inline;">
                                                            <input type="hidden" name="request_id" value="<?php echo $req['id']; ?>">
                                                            <input type="hidden" name="action" value="accept">
                                                            <button type="submit" class="btn btn-xs btn-success rounded-pill px-3 py-1 text-xs">Accept</button>
                                                        </form>
                                                        <form action="api/manage_request.php" method="POST" style="display:inline;">
                                                            <input type="hidden" name="request_id" value="<?php echo $req['id']; ?>">
                                                            <input type="hidden" name="action" value="reject">
                                                            <button type="submit" class="btn btn-xs btn-outline-danger rounded-pill px-3 py-1 text-xs">Reject</button>
                                                        </form>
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

                <!-- OUTGOING REQUESTS -->
                <div class="card card-premium">
                    <div class="card-header bg-transparent border-0 pt-4 px-4 d-flex justify-content-between align-items-center">
                        <h5 class="fw-bold mb-0">Sent Swap Requests</h5>
                        <a href="requests.php" class="text-xs text-primary text-decoration-none">View All</a>
                    </div>
                    <div class="card-body px-4 pb-4">
                        <?php if (empty($outgoing_requests)): ?>
                            <div class="text-center py-4 text-muted">
                                <i class="fa-solid fa-paper-plane fs-3 mb-2 opacity-50"></i>
                                <p class="text-xs mb-0">No outgoing requests sent yet.</p>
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
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($outgoing_requests as $req): ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center gap-2">
                                                        <img src="uploads/<?php echo sanitize($req['profile_pic']); ?>" alt="Avatar" class="avatar-sm rounded-circle border">
                                                        <span class="fw-bold"><?php echo sanitize($req['receiver_name']); ?></span>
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
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Right Side: Suggestions & Charts -->
            <div class="col-xl-4">
                <!-- CHART ANALYTICS -->
                <div class="card card-premium mb-4">
                    <div class="card-header bg-transparent border-0 pt-4 px-4">
                        <h5 class="fw-bold mb-0">Skills Distribution</h5>
                    </div>
                    <div class="card-body px-4 pb-4">
                        <?php if (empty($chart_labels)): ?>
                            <div class="text-center py-4 text-muted">
                                <i class="fa-solid fa-chart-line fs-2 mb-2 opacity-50"></i>
                                <p class="text-xs mb-0">Add skills in profile to activate analytics chart.</p>
                            </div>
                        <?php else: ?>
                            <div style="position: relative; height: 180px;">
                                <canvas id="analyticsChart" 
                                        data-labels='<?php echo json_encode($chart_labels); ?>'
                                        data-values='<?php echo json_encode($chart_values); ?>'></canvas>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- SUGGESTED MATCHES -->
                <div class="card card-premium">
                    <div class="card-header bg-transparent border-0 pt-4 px-4">
                        <h5 class="fw-bold mb-0">Suggested Matches</h5>
                    </div>
                    <div class="card-body px-4 pb-4">
                        <div class="d-flex flex-column gap-3">
                            <?php if (empty($matches)): ?>
                                <p class="text-xs text-muted text-center mb-0">No matching suggestions yet. List more skills to trigger auto-matches!</p>
                            <?php else: 
                                foreach ($matches as $match):
                            ?>
                                    <div class="d-flex align-items-center justify-content-between p-2 rounded border border-light">
                                        <div class="d-flex align-items-center gap-2">
                                            <img src="uploads/<?php echo sanitize($match['profile_pic']); ?>" alt="Avatar" class="avatar-sm rounded-circle border">
                                            <div>
                                                <small class="fw-bold d-block text-dark"><?php echo sanitize($match['name']); ?></small>
                                                <small class="text-warning text-xxs"><i class="fa-solid fa-star"></i> <?php echo number_format($match['reputation'], 1); ?>/5.0</small>
                                            </div>
                                        </div>
                                        <a href="profile.php?id=<?php echo $match['id']; ?>" class="btn btn-xs btn-primary-gradient rounded-pill px-2.5 py-1 text-xxs">View</a>
                                    </div>
                            <?php 
                                endforeach;
                            endif; 
                            ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
