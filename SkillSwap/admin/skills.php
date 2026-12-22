<?php
/**
 * SkillSwap - Admin Skill Moderation
 */
$page_title = "Moderate Skills - Admin";
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

require_admin(); // Force admin authorization

$error_msg = "";
$success_msg = "";

// Handle Skill Deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $target_skill_id = (int)($_POST['skill_id'] ?? 0);

    if ($target_skill_id > 0) {
        try {
            $stmt = $pdo->prepare("DELETE FROM skills WHERE id = ?");
            $stmt->execute([$target_skill_id]);
            $success_msg = "Skill listing deleted successfully.";
        } catch (Exception $e) {
            $error_msg = "Failed to delete skill: " . $e->getMessage();
        }
    }
}

// Fetch all listings across the system
try {
    $stmt = $pdo->query("
        SELECT s.*, u.name as user_name, u.username, c.name as category_name 
        FROM skills s
        JOIN users u ON s.user_id = u.id
        JOIN categories c ON s.category_id = c.id
        ORDER BY s.created_at DESC
    ");
    $skills = $stmt->fetchAll();
} catch (Exception $e) {
    $skills = [];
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
        <a href="users.php" class="sidebar-menu-link">
            <i class="fa-solid fa-users"></i>
            <span>Manage Users</span>
        </a>
        <a href="skills.php" class="sidebar-menu-link active">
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
                <h3 class="fw-bold mb-0 text-dark">Skill Moderation</h3>
                <p class="text-muted text-sm mb-0">System-wide skill exchange lists. Delete inappropriate listings or duplicates.</p>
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

        <!-- Skill List Table -->
        <div class="card card-premium p-4">
            <div class="table-responsive">
                <table class="table align-middle text-sm mb-0">
                    <thead>
                        <tr class="text-muted text-xs">
                            <th>Owner</th>
                            <th>Skill Title</th>
                            <th>Type</th>
                            <th>Category</th>
                            <th>Level</th>
                            <th>Created Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($skills)): ?>
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">No skill listings found in database.</td>
                            </tr>
                        <?php else: 
                            foreach ($skills as $skill):
                                $level_class = $skill['level'] === 'Beginner' ? 'badge-beginner' : ($skill['level'] === 'Intermediate' ? 'badge-intermediate' : 'badge-expert');
                                $type_class = $skill['type'] === 'offer' ? 'badge-offer' : 'badge-want';
                                $type_label = $skill['type'] === 'offer' ? 'Teaches' : 'Wants to Learn';
                        ?>
                                <tr>
                                    <td>
                                        <span class="fw-bold d-block text-dark"><?php echo sanitize($skill['user_name']); ?></span>
                                        <small class="text-muted">@<?php echo sanitize($skill['username']); ?></small>
                                    </td>
                                    <td>
                                        <span class="fw-bold text-dark"><?php echo sanitize($skill['title']); ?></span>
                                        <small class="text-muted text-xs d-block text-truncate" style="max-width: 200px;"><?php echo sanitize($skill['description']); ?></small>
                                    </td>
                                    <td><span class="type-badge <?php echo $type_class; ?>"><?php echo $type_label; ?></span></td>
                                    <td><span class="text-gradient text-xs fw-bold"><?php echo sanitize($skill['category_name']); ?></span></td>
                                    <td><span class="experience-badge <?php echo $level_class; ?>"><?php echo $skill['level']; ?></span></td>
                                    <td><?php echo date('M d, Y', strtotime($skill['created_at'])); ?></td>
                                    <td>
                                        <form action="skills.php" method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this skill listing?');">
                                            <input type="hidden" name="skill_id" value="<?php echo $skill['id']; ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <button type="submit" class="btn btn-xs btn-danger rounded-pill px-3 py-1 text-xs">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                        <?php 
                            endforeach;
                        endif; 
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
