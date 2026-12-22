<?php
/**
 * SkillSwap - User Login Page
 */
$page_title = "Log In to SkillSwap";
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

// Redirect if already logged in
if (is_logged_in()) {
    header("Location: dashboard.php");
    exit;
}

$error_msg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login_input = trim($_POST['login_input'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($login_input) || empty($password)) {
        $error_msg = "Please enter your username/email and password.";
    } else {
        try {
            // Find user by username or email
            $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$login_input, $login_input]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                // Set session details
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_username'] = $user['username'];
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['user_pic'] = $user['profile_pic'];

                // Redirect based on role
                if ($user['role'] === 'admin') {
                    header("Location: admin/index.php");
                } else {
                    header("Location: dashboard.php");
                }
                exit;
            } else {
                $error_msg = "Invalid username/email or password.";
            }
        } catch (Exception $e) {
            $error_msg = "An error occurred. Please try again. Info: " . $e->getMessage();
        }
    }
}
?>

<?php require_once __DIR__ . '/includes/header.php'; ?>

<section class="py-5 bg-gradient-glow min-vh-100 d-flex align-items-center">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="card card-premium p-4 p-md-5">
                    <div class="text-center mb-4">
                        <div class="brand-icon mb-2 d-inline-block">
                            <i class="fa-solid fa-arrows-rotate text-gradient fs-2"></i>
                        </div>
                        <h3 class="fw-bold">Welcome Back</h3>
                        <p class="text-muted text-sm">Log in to manage your skill exchanges.</p>
                    </div>

                    <?php if (!empty($error_msg)): ?>
                        <div class="alert alert-danger border-0 text-sm py-2 px-3 mb-3 d-flex align-items-center gap-2">
                            <i class="fa-solid fa-triangle-exclamation"></i>
                            <span><?php echo sanitize($error_msg); ?></span>
                        </div>
                    <?php endif; ?>

                    <form action="login.php" method="POST">
                        <div class="mb-3">
                            <label for="login_input" class="form-label text-sm fw-bold">Username or Email Address</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0 text-muted"><i class="fa-regular fa-envelope"></i></span>
                                <input type="text" name="login_input" id="login_input" class="form-control border-start-0 rounded-end-3" placeholder="john_doe or john@example.com" value="<?php echo isset($login_input) ? sanitize($login_input) : ''; ?>" required>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <label for="password" class="form-label text-sm fw-bold">Password</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0 text-muted"><i class="fa-solid fa-lock"></i></span>
                                <input type="password" name="password" id="password" class="form-control border-start-0 rounded-end-3" placeholder="Enter your password" required>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary-gradient w-100 rounded-pill py-2.5 fw-bold mt-2">Log In</button>

                        <div class="text-center mt-4">
                            <span class="text-xs text-muted">Don't have an account? <a href="register.php" class="text-primary fw-bold text-decoration-none">Sign Up</a></span>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
