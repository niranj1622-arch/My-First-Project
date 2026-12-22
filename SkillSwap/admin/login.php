<?php
/**
 * SkillSwap - Admin Login Page
 */
$page_title = "Admin Login";
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

// Redirect if already admin
if (is_logged_in() && is_admin()) {
    header("Location: index.php");
    exit;
}

$error_msg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login_input = trim($_POST['login_input'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($login_input) || empty($password)) {
        $error_msg = "Please enter admin username/email and password.";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE (username = ? OR email = ?) AND role = 'admin'");
            $stmt->execute([$login_input, $login_input]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password'])) {
                $_SESSION['user_id'] = $admin['id'];
                $_SESSION['user_name'] = $admin['name'];
                $_SESSION['user_username'] = $admin['username'];
                $_SESSION['user_role'] = $admin['role'];
                $_SESSION['user_pic'] = $admin['profile_pic'];

                header("Location: index.php");
                exit;
            } else {
                $error_msg = "Invalid administrator credentials.";
            }
        } catch (Exception $e) {
            $error_msg = "An error occurred: " . $e->getMessage();
        }
    }
}
?>

<?php require_once __DIR__ . '/../includes/header.php'; ?>

<section class="py-5 bg-gradient-glow min-vh-100 d-flex align-items-center">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="card card-premium p-4 p-md-5 border-danger">
                    <div class="text-center mb-4">
                        <div class="brand-icon mb-2 d-inline-block text-danger">
                            <i class="fa-solid fa-lock fs-2"></i>
                        </div>
                        <h3 class="fw-bold">Admin Console</h3>
                        <p class="text-muted text-sm">Log in using system administrator credentials.</p>
                    </div>

                    <?php if (!empty($error_msg)): ?>
                        <div class="alert alert-danger border-0 text-sm py-2 px-3 mb-3 d-flex align-items-center gap-2">
                            <i class="fa-solid fa-triangle-exclamation"></i>
                            <span><?php echo sanitize($error_msg); ?></span>
                        </div>
                    <?php endif; ?>

                    <form action="login.php" method="POST">
                        <div class="mb-3">
                            <label for="login_input" class="form-label text-sm fw-bold">Admin Email or Username</label>
                            <input type="text" name="login_input" id="login_input" class="form-control rounded-3" placeholder="admin" value="<?php echo isset($login_input) ? sanitize($login_input) : ''; ?>" required>
                        </div>
                        
                        <div class="mb-4">
                            <label for="password" class="form-label text-sm fw-bold">Password</label>
                            <input type="password" name="password" id="password" class="form-control rounded-3" placeholder="••••••••" required>
                        </div>

                        <button type="submit" class="btn btn-danger w-100 rounded-pill py-2.5 fw-bold">Authenticate Admin</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
