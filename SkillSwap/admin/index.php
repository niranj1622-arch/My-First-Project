<?php
/**
 * SkillSwap - Admin Dashboard
 */
$page_title = "Admin Dashboard Overview";
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

require_admin(); // Force admin authorization

// Fetch analytics figures
try {
    $total_users = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn();
    $total_skills = $pdo->query("SELECT COUNT(*) FROM skills")->fetchColumn();
    $total_swaps = $pdo->query("SELECT COUNT(*) FROM exchange_requests")->fetchColumn();
    $completed_swaps = $pdo->query("SELECT COUNT(*) FROM exchange_requests WHERE status = 'completed'")->fetchColumn();
    $total_reviews = $pdo->query("SELECT COUNT(*) FROM feedback")->fetchColumn();
} catch (Exception $e) {
    $total_users = 0;
    $total_skills = 0;
    $total_swaps = 0;
    $completed_swaps = 0;
    $total_reviews = 0;
}

// Fetch 5 recently registered users
try {
    $recent_users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 5")->fetchAll();
} catch (Exception $e) {
    $recent_users = [];
}
?>

<?php require_once __DIR__ . '/../includes/header.php'; ?>

<div class="dashboard-layout">
    <!-- Admin Sidebar Navigation -->
    <div class="dashboard-sidebar d-none d-lg-flex bg-light">
        <div class="text-center mb-4 pb-3 border-bottom border-danger">
            <h5 class="fw-bold mb-0 text-danger"><i class="fa-solid fa-screwdriver-wrench me-1"></i>Admin Console</h5>
            <small class="text-muted">Logged in as Admin</small>
        </div>
        
        <a href="index.php" class="sidebar-menu-link active">
            <i class="fa-solid fa-chart-line text-danger"></i>
            <span>Overview Stats</span>
        </a>
        <a href="users.php" class="sidebar-menu-link">
            <i class="fa-solid fa-users"></i>
            <span>Manage Users</span>
        </a>
        <a href="skills.php" class="sidebar-menu-link">
            <i class="fa-solid fa-list-check"></i>
            <span>Moderate Skills</span>
        </a>
        <a href="../dashboard.php" class="sidebar-menu-link mt-auto">
            <i class="fa-solid fa-house"></i>
            <span>Main Platform</span>
        </a>
    </div>

    <!-- Admin Content Area -->
    <div class="dashboard-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-bold mb-0 text-dark">Platform Administration</h3>
                <p class="text-muted text-sm mb-0">System metrics overview, moderating listings and users.</p>
            </div>
        </div>

        <!-- System Stats Grid -->
        <div class="row g-4 mb-4">
            <div class="col-md-3">
                <div class="card card-premium p-4 d-flex flex-row align-items-center justify-content-between">
                    <div>
                        <small class="text-muted fw-bold d-block text-xs mb-1">Total Users</small>
                        <h2 class="fw-extrabold mb-0"><?php echo $total_users; ?></h2>
                    </div>
                    <div class="bg-light-info rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                        <i class="fa-solid fa-users text-primary fs-4"></i>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card card-premium p-4 d-flex flex-row align-items-center justify-content-between">
                    <div>
                        <small class="text-muted fw-bold d-block text-xs mb-1">Skills Listed</small>
                        <h2 class="fw-extrabold mb-0"><?php echo $total_skills; ?></h2>
                    </div>
                    <div class="bg-light-success rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                        <i class="fa-solid fa-code text-success fs-4"></i>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card card-premium p-4 d-flex flex-row align-items-center justify-content-between">
                    <div>
                        <small class="text-muted fw-bold d-block text-xs mb-1">Swap Requests</small>
                        <h2 class="fw-extrabold mb-0"><?php echo $total_swaps; ?></h2>
                    </div>
                    <div class="bg-light-info rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                        <i class="fa-solid fa-handshake text-info fs-4"></i>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card card-premium p-4 d-flex flex-row align-items-center justify-content-between">
                    <div>
                        <small class="text-muted fw-bold d-block text-xs mb-1">Completed Swaps</small>
                        <h2 class="fw-extrabold mb-0"><?php echo $completed_swaps; ?></h2>
                    </div>
                    <div class="bg-light-success rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                        <i class="fa-solid fa-circle-check text-success fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- Recent Registrations Table -->
            <div class="col-12">
                <div class="card card-premium p-4">
                    <h5 class="fw-bold mb-3 text-dark">Recently Registered Swappers</h5>
                    <div class="table-responsive">
                        <table class="table align-middle text-sm mb-0">
                            <thead>
                                <tr class="text-muted text-xs">
                                    <th>User</th>
                                    <th>Username</th>
                                    <th>Email Address</th>
                                    <th>Role</th>
                                    <th>Registered Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_users as $user): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <img src="../uploads/<?php echo sanitize($user['profile_pic']); ?>" alt="Avatar" class="avatar-sm rounded-circle border">
                                                <span class="fw-bold"><?php echo sanitize($user['name']); ?></span>
                                            </div>
                                        </td>
                                        <td>@<?php echo sanitize($user['username']); ?></td>
                                        <td><?php echo sanitize($user['email']); ?></td>
                                        <td>
                                            <span class="badge <?php echo $user['role'] === 'admin' ? 'bg-danger' : 'bg-secondary'; ?>">
                                                <?php echo ucfirst($user['role']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
