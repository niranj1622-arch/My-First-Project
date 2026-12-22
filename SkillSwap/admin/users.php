<?php
/**
 * SkillSwap - Admin User Management
 */
$page_title = "Manage Users - Admin";
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

require_admin(); // Force admin authorization

$error_msg = "";
$success_msg = "";

// Handle User promotion, demotion, or deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $target_user_id = (int)($_POST['user_id'] ?? 0);

    if ($target_user_id > 0 && $target_user_id !== $_SESSION['user_id']) {
        try {
            if ($action === 'promote') {
                $stmt = $pdo->prepare("UPDATE users SET role = 'admin' WHERE id = ?");
                $stmt->execute([$target_user_id]);
                $success_msg = "User promoted to admin role successfully.";
            } elseif ($action === 'demote') {
                $stmt = $pdo->prepare("UPDATE users SET role = 'user' WHERE id = ?");
                $stmt->execute([$target_user_id]);
                $success_msg = "Admin demoted to regular user role.";
            } elseif ($action === 'delete') {
                // Fetch profile pic to delete file
                $stmt = $pdo->prepare("SELECT profile_pic FROM users WHERE id = ?");
                $stmt->execute([$target_user_id]);
                $pic = $stmt->fetchColumn();
                if ($pic && $pic !== 'default_avatar.svg' && file_exists(__DIR__ . '/../uploads/' . $pic)) {
                    unlink(__DIR__ . '/../uploads/' . $pic);
                }

                // Cascade delete user
                $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                $stmt->execute([$target_user_id]);
                $success_msg = "User account and all associated skills/requests deleted.";
            }
        } catch (Exception $e) {
            $error_msg = "Operations failed: " . $e->getMessage();
        }
    } else {
        $error_msg = "Action invalid or you cannot demote/delete yourself.";
    }
}

// Fetch all registered users
try {
    $stmt = $pdo->query("SELECT * FROM users ORDER BY role DESC, created_at DESC");
    $users = $stmt->fetchAll();
} catch (Exception $e) {
    $users = [];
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
        
        <a href="index.php" class="sidebar-menu-link">
            <i class="fa-solid fa-chart-line text-danger"></i>
            <span>Overview Stats</span>
        </a>
        <a href="users.php" class="sidebar-menu-link active">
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
                <h3 class="fw-bold mb-0 text-dark">User Administration</h3>
                <p class="text-muted text-sm mb-0">List system members, toggle admin permissions, or delete spammers.</p>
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

        <!-- Members Table -->
        <div class="card card-premium p-4">
            <div class="table-responsive">
                <table class="table align-middle text-sm mb-0">
                    <thead>
                        <tr class="text-muted text-xs">
                            <th>Name</th>
                            <th>Username</th>
                            <th>Email Address</th>
                            <th>Trust Rating</th>
                            <th>Role</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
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
                                    <span class="text-warning text-xs"><i class="fa-solid fa-star"></i> <?php echo number_format($user['reputation'], 1); ?>/5.0</span>
                                </td>
                                <td>
                                    <span class="badge <?php echo $user['role'] === 'admin' ? 'bg-danger' : 'bg-secondary'; ?>">
                                        <?php echo ucfirst($user['role']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="d-flex gap-2">
                                        <?php if ($user['id'] !== $_SESSION['user_id']): ?>
                                            <?php if ($user['role'] === 'user'): ?>
                                                <form action="users.php" method="POST" style="display:inline;">
                                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                    <input type="hidden" name="action" value="promote">
                                                    <button type="submit" class="btn btn-xs btn-outline-primary rounded-pill px-2.5 py-0.5 text-xs">Make Admin</button>
                                                </form>
                                            <?php else: ?>
                                                <form action="users.php" method="POST" style="display:inline;">
                                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                    <input type="hidden" name="action" value="demote">
                                                    <button type="submit" class="btn btn-xs btn-outline-secondary rounded-pill px-2.5 py-0.5 text-xs">Remove Admin</button>
                                                </form>
                                            <?php endif; ?>
                                            <form action="users.php" method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to completely delete this user and all their skills and requests? This action is irreversible.');">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <input type="hidden" name="action" value="delete">
                                                <button type="submit" class="btn btn-xs btn-danger rounded-pill px-2.5 py-0.5 text-xs">Delete User</button>
                                            </form>
                                        <?php else: ?>
                                            <span class="text-muted text-xs">-</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
