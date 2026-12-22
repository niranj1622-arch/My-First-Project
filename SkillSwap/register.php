<?php
/**
 * SkillSwap - User Registration Page
 */
$page_title = "Join SkillSwap";
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

// Redirect to dashboard if already logged in
if (is_logged_in()) {
    header("Location: dashboard.php");
    exit;
}

$error_msg = "";
$success_msg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $bio = trim($_POST['bio'] ?? '');

    // Server-side validation
    if (empty($name) || empty($username) || empty($email) || empty($password) || empty($confirm_password)) {
        $error_msg = "Please fill in all required fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_msg = "Please enter a valid email address.";
    } elseif (strlen($username) < 4) {
        $error_msg = "Username must be at least 4 characters long.";
    } elseif (strlen($password) < 6) {
        $error_msg = "Password must be at least 6 characters long.";
    } elseif ($password !== $confirm_password) {
        $error_msg = "Passwords do not match.";
    } else {
        try {
            // Check if username already exists
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
            $stmt->execute([$username]);
            if ($stmt->fetchColumn() > 0) {
                $error_msg = "Username is already taken.";
            } else {
                // Check if email already exists
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
                $stmt->execute([$email]);
                if ($stmt->fetchColumn() > 0) {
                    $error_msg = "Email address is already registered.";
                } else {
                    // Hash password and insert
                    $hashed_password = password_hash($password, PASSWORD_BCRYPT);
                    $stmt = $pdo->prepare("INSERT INTO users (name, username, email, password, bio, profile_pic) VALUES (?, ?, ?, ?, ?, 'default_avatar.svg')");
                    $stmt->execute([$name, $username, $email, $hashed_password, $bio]);

                    $success_msg = "Registration successful! You can now log in.";
                    // Redirect after 2 seconds
                    header("Refresh: 2; URL=login.php");
                }
            }
        } catch (Exception $e) {
            $error_msg = "Registration failed. Please try again. Info: " . $e->getMessage();
        }
    }
}
?>

<?php require_once __DIR__ . '/includes/header.php'; ?>

<section class="py-5 bg-gradient-glow min-vh-100 d-flex align-items-center">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="card card-premium p-4 p-md-5">
                    <div class="text-center mb-4">
                        <div class="brand-icon mb-2 d-inline-block">
                            <i class="fa-solid fa-arrows-rotate text-gradient fs-2"></i>
                        </div>
                        <h3 class="fw-bold">Create an Account</h3>
                        <p class="text-muted text-sm">Join the network and start exchanging skills.</p>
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

                    <form action="register.php" method="POST" class="needs-validation" novalidate>
                        <div class="row g-3">
                            <div class="col-12">
                                <label for="name" class="form-label text-sm fw-bold">Full Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" id="name" class="form-control rounded-3" placeholder="John Doe" value="<?php echo isset($name) ? sanitize($name) : ''; ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="username" class="form-label text-sm fw-bold">Username <span class="text-danger">*</span></label>
                                <input type="text" name="username" id="username" class="form-control rounded-3" placeholder="john_doe" value="<?php echo isset($username) ? sanitize($username) : ''; ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="email" class="form-label text-sm fw-bold">Email Address <span class="text-danger">*</span></label>
                                <input type="email" name="email" id="email" class="form-control rounded-3" placeholder="john@example.com" value="<?php echo isset($email) ? sanitize($email) : ''; ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="password" class="form-label text-sm fw-bold">Password <span class="text-danger">*</span></label>
                                <input type="password" name="password" id="password" class="form-control rounded-3" placeholder="At least 6 chars" required>
                            </div>
                            <div class="col-md-6">
                                <label for="confirm_password" class="form-label text-sm fw-bold">Confirm Password <span class="text-danger">*</span></label>
                                <input type="password" name="confirm_password" id="confirm_password" class="form-control rounded-3" placeholder="Retype password" required>
                            </div>
                            <div class="col-12">
                                <label for="bio" class="form-label text-sm fw-bold">Biography / Short Intro</label>
                                <textarea name="bio" id="bio" rows="3" class="form-control rounded-3" placeholder="Tell us what you do and what you are looking to learn..."><?php echo isset($bio) ? sanitize($bio) : ''; ?></textarea>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary-gradient w-100 rounded-pill py-2.5 fw-bold mt-4">Register Account</button>
                        
                        <div class="text-center mt-4">
                            <span class="text-xs text-muted">Already have an account? <a href="login.php" class="text-primary fw-bold text-decoration-none">Log In</a></span>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
