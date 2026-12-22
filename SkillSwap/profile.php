<?php
/**
 * SkillSwap - Profile Viewer and Editor
 */
$page_title = "User Profile";
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

require_login(); // Force user authentication

$current_user_id = $_SESSION['user_id'];
$is_own_profile = true;
$profile_user_id = $current_user_id;

// Check if viewing someone else's profile
if (isset($_GET['id']) && (int)$_GET['id'] !== $current_user_id) {
    $is_own_profile = false;
    $profile_user_id = (int)$_GET['id'];
}

$error_msg = "";
$success_msg = "";

// --------------------------------------------------
// A. HANDLE PROFILE PHOTO UPLOAD
// --------------------------------------------------
if ($is_own_profile && isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
    $file_tmp = $_FILES['profile_pic']['tmp_name'];
    $file_name = $_FILES['profile_pic']['name'];
    $file_size = $_FILES['profile_pic']['size'];
    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

    $allowed_extensions = ['jpg', 'jpeg', 'png', 'svg', 'gif'];
    
    if (!in_array($file_ext, $allowed_extensions)) {
        $error_msg = "Invalid file type. Allowed: " . implode(', ', $allowed_extensions);
    } elseif ($file_size > 2 * 1024 * 1024) { // 2MB Limit
        $error_msg = "File is too large. Max size is 2MB.";
    } else {
        $new_file_name = "user_" . $current_user_id . "_" . time() . "." . $file_ext;
        $upload_dir = __DIR__ . '/uploads/';
        
        // Ensure directory exists
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }

        if (move_uploaded_file($file_tmp, $upload_dir . $new_file_name)) {
            // Delete old avatar if it isn't default
            $old_pic_stmt = $pdo->prepare("SELECT profile_pic FROM users WHERE id = ?");
            $old_pic_stmt->execute([$current_user_id]);
            $old_pic = $old_pic_stmt->fetchColumn();
            if ($old_pic && $old_pic !== 'default_avatar.svg' && file_exists($upload_dir . $old_pic)) {
                unlink($upload_dir . $old_pic);
            }

            // Update database
            $stmt = $pdo->prepare("UPDATE users SET profile_pic = ? WHERE id = ?");
            $stmt->execute([$new_file_name, $current_user_id]);
            
            // Update session
            $_SESSION['user_pic'] = $new_file_name;
            $success_msg = "Profile photo updated successfully.";
        } else {
            $error_msg = "Failed to save the uploaded file.";
        }
    }
}

// --------------------------------------------------
// B. HANDLE PROFILE DATA EDIT (NAME, BIO, SOCIALS)
// --------------------------------------------------
if ($is_own_profile && isset($_POST['update_profile'])) {
    $name = trim($_POST['name'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    $social_github = trim($_POST['social_github'] ?? '');
    $social_linkedin = trim($_POST['social_linkedin'] ?? '');
    $social_twitter = trim($_POST['social_twitter'] ?? '');

    if (empty($name)) {
        $error_msg = "Name cannot be empty.";
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE users SET name = ?, bio = ?, social_github = ?, social_linkedin = ?, social_twitter = ? WHERE id = ?");
            $stmt->execute([$name, $bio, $social_github, $social_linkedin, $social_twitter, $current_user_id]);
            $_SESSION['user_name'] = $name; // update session name
            $success_msg = "Profile details updated successfully.";
        } catch (Exception $e) {
            $error_msg = "Failed to update profile: " . $e->getMessage();
        }
    }
}

// --------------------------------------------------
// C. HANDLE ADD SKILL CRUD
// --------------------------------------------------
if ($is_own_profile && isset($_POST['add_skill'])) {
    $title = trim($_POST['skill_title'] ?? '');
    $description = trim($_POST['skill_desc'] ?? '');
    $category_id = (int)($_POST['skill_category'] ?? 0);
    $type = $_POST['skill_type'] ?? '';
    $level = $_POST['skill_level'] ?? '';

    if (empty($title) || $category_id === 0 || !in_array($type, ['offer', 'want']) || !in_array($level, ['Beginner', 'Intermediate', 'Expert'])) {
        $error_msg = "Please fill in all skill details correctly.";
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO skills (user_id, category_id, title, description, type, level) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$current_user_id, $category_id, $title, $description, $type, $level]);
            $success_msg = "Skill listing added successfully.";
        } catch (Exception $e) {
            $error_msg = "Failed to add skill: " . $e->getMessage();
        }
    }
}

// --------------------------------------------------
// D. HANDLE DELETE SKILL CRUD
// --------------------------------------------------
if ($is_own_profile && isset($_GET['delete_skill_id'])) {
    $del_skill_id = (int)$_GET['delete_skill_id'];
    try {
        $stmt = $pdo->prepare("DELETE FROM skills WHERE id = ? AND user_id = ?");
        $stmt->execute([$del_skill_id, $current_user_id]);
        $success_msg = "Skill listing deleted successfully.";
    } catch (Exception $e) {
        $error_msg = "Failed to delete skill: " . $e->getMessage();
    }
}

// --------------------------------------------------
// E. FETCH PROFILE OWNER INFO
// --------------------------------------------------
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$profile_user_id]);
$profile_user = $stmt->fetch();

if (!$profile_user) {
    die("User profile not found.");
}

// Fetch user's skills
$stmt = $pdo->prepare("
    SELECT s.*, c.name as category_name 
    FROM skills s 
    JOIN categories c ON s.category_id = c.id 
    WHERE s.user_id = ?
");
$stmt->execute([$profile_user_id]);
$all_skills = $stmt->fetchAll();

$offered_skills = array_filter($all_skills, function($s) { return $s['type'] === 'offer'; });
$wanted_skills = array_filter($all_skills, function($s) { return $s['type'] === 'want'; });

// Fetch reviews/feedbacks for this user
$stmt = $pdo->prepare("
    SELECT f.*, u.name as reviewer_name, u.profile_pic 
    FROM feedback f
    JOIN users u ON f.reviewer_id = u.id
    WHERE f.reviewee_id = ?
    ORDER BY f.created_at DESC
");
$stmt->execute([$profile_user_id]);
$feedbacks = $stmt->fetchAll();

// Fetch categories for form selects
$categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();
?>

<?php require_once __DIR__ . '/includes/header.php'; ?>

<section class="py-5 bg-gradient-glow">
    <div class="container">
        <!-- Error & Success Alerts -->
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

        <!-- PROFILE HEADER CARD -->
        <div class="card card-premium overflow-hidden mb-4">
            <div class="profile-cover"></div>
            <div class="profile-avatar-container">
                <img src="uploads/<?php echo sanitize($profile_user['profile_pic']); ?>" alt="Profile avatar" class="profile-avatar-img">
                <?php if ($is_own_profile): ?>
                    <form action="profile.php" method="POST" enctype="multipart/form-data" id="avatarForm">
                        <label for="avatar_input" class="avatar-upload-overlay">
                            <i class="fa-solid fa-camera text-xs"></i>
                        </label>
                        <input type="file" name="profile_pic" id="avatar_input" style="display:none;" onchange="document.getElementById('avatarForm').submit();">
                    </form>
                <?php endif; ?>
            </div>
            
            <div class="px-4 pb-4">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-start gap-3">
                    <div>
                        <h2 class="fw-bold mb-1 text-dark"><?php echo sanitize($profile_user['name']); ?></h2>
                        <p class="text-muted text-sm mb-2">@<?php echo sanitize($profile_user['username']); ?></p>
                        <div class="d-flex flex-wrap gap-3 align-items-center">
                            <span class="text-warning text-sm fw-bold">
                                <i class="fa-solid fa-star"></i> <?php echo number_format($profile_user['reputation'], 1); ?>/5.0 Reputation
                            </span>
                            <span class="text-xs text-muted">Member since <?php echo date('M Y', strtotime($profile_user['created_at'])); ?></span>
                        </div>
                    </div>
                    
                    <div class="d-flex gap-2">
                        <?php if ($is_own_profile): ?>
                            <button class="btn btn-outline-primary rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#editProfileModal">
                                <i class="fa-regular fa-pen-to-square me-1"></i> Edit Profile
                            </button>
                            <button class="btn btn-primary-gradient rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#addSkillModal">
                                <i class="fa-solid fa-plus me-1"></i> Add Skill
                            </button>
                        <?php else: ?>
                            <!-- Action button for swapping -->
                            <button class="btn btn-primary-gradient rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#requestSwapModal">
                                <i class="fa-solid fa-arrows-rotate me-1"></i> Request Skill Swap
                            </button>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="mt-4 border-top pt-3">
                    <h6 class="fw-bold text-dark">Biography</h6>
                    <p class="text-muted text-sm mb-3">
                        <?php echo !empty($profile_user['bio']) ? nl2br(sanitize($profile_user['bio'])) : 'No biography added yet.'; ?>
                    </p>
                    
                    <div class="d-flex gap-3">
                        <?php if (!empty($profile_user['social_github'])): ?>
                            <a href="<?php echo sanitize($profile_user['social_github']); ?>" target="_blank" class="social-link"><i class="fa-brands fa-github"></i></a>
                        <?php endif; ?>
                        <?php if (!empty($profile_user['social_linkedin'])): ?>
                            <a href="<?php echo sanitize($profile_user['social_linkedin']); ?>" target="_blank" class="social-link"><i class="fa-brands fa-linkedin-in"></i></a>
                        <?php endif; ?>
                        <?php if (!empty($profile_user['social_twitter'])): ?>
                            <a href="<?php echo sanitize($profile_user['social_twitter']); ?>" target="_blank" class="social-link"><i class="fa-brands fa-twitter"></i></a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- Left Side: Offered and Wanted Skills -->
            <div class="col-lg-7">
                <!-- SKILLS OFFERED (TEACHING) -->
                <div class="card card-premium p-4 mb-4">
                    <h5 class="fw-bold text-dark mb-3"><i class="fa-solid fa-graduation-cap text-success me-2"></i>Skills Offered (Teaching)</h5>
                    <div class="d-flex flex-column gap-3">
                        <?php if (empty($offered_skills)): ?>
                            <p class="text-muted text-sm mb-0">No offered skills listed.</p>
                        <?php else: 
                            foreach ($offered_skills as $skill):
                                $level_class = $skill['level'] === 'Beginner' ? 'badge-beginner' : ($skill['level'] === 'Intermediate' ? 'badge-intermediate' : 'badge-expert');
                        ?>
                                <div class="p-3 border rounded border-light bg-light-success position-relative">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <div>
                                            <h6 class="fw-bold text-dark mb-0"><?php echo sanitize($skill['title']); ?></h6>
                                            <small class="text-gradient text-xxs fw-bold"><?php echo sanitize($skill['category_name']); ?></small>
                                        </div>
                                        <span class="experience-badge <?php echo $level_class; ?>"><?php echo $skill['level']; ?></span>
                                    </div>
                                    <p class="text-xs text-muted mb-0"><?php echo sanitize($skill['description']); ?></p>
                                    
                                    <?php if ($is_own_profile): ?>
                                        <a href="profile.php?delete_skill_id=<?php echo $skill['id']; ?>" class="position-absolute top-0 end-0 mt-2 me-2 text-danger hover-opacity text-xs" onclick="return confirm('Are you sure you want to delete this skill listing?');">
                                            <i class="fa-regular fa-trash-can"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                        <?php 
                            endforeach;
                        endif; 
                        ?>
                    </div>
                </div>

                <!-- SKILLS WANTED (LEARNING) -->
                <div class="card card-premium p-4">
                    <h5 class="fw-bold text-dark mb-3"><i class="fa-solid fa-circle-question text-primary me-2"></i>Skills Wanted (Learning)</h5>
                    <div class="d-flex flex-column gap-3">
                        <?php if (empty($wanted_skills)): ?>
                            <p class="text-muted text-sm mb-0">No wanted skills listed.</p>
                        <?php else: 
                            foreach ($wanted_skills as $skill):
                                $level_class = $skill['level'] === 'Beginner' ? 'badge-beginner' : ($skill['level'] === 'Intermediate' ? 'badge-intermediate' : 'badge-expert');
                        ?>
                                <div class="p-3 border rounded border-light bg-light-info position-relative">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <div>
                                            <h6 class="fw-bold text-dark mb-0"><?php echo sanitize($skill['title']); ?></h6>
                                            <small class="text-gradient text-xxs fw-bold"><?php echo sanitize($skill['category_name']); ?></small>
                                        </div>
                                        <span class="experience-badge <?php echo $level_class; ?>"><?php echo $skill['level']; ?></span>
                                    </div>
                                    <p class="text-xs text-muted mb-0"><?php echo sanitize($skill['description']); ?></p>
                                    
                                    <?php if ($is_own_profile): ?>
                                        <a href="profile.php?delete_skill_id=<?php echo $skill['id']; ?>" class="position-absolute top-0 end-0 mt-2 me-2 text-danger hover-opacity text-xs" onclick="return confirm('Are you sure you want to delete this skill listing?');">
                                            <i class="fa-regular fa-trash-can"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                        <?php 
                            endforeach;
                        endif; 
                        ?>
                    </div>
                </div>
            </div>

            <!-- Right Side: User Reviews & Feedback -->
            <div class="col-lg-5">
                <div class="card card-premium p-4">
                    <h5 class="fw-bold text-dark mb-3"><i class="fa-regular fa-comment-dots text-warning me-2"></i>User Reviews & Feedback</h5>
                    <div class="d-flex flex-column gap-3">
                        <?php if (empty($feedbacks)): ?>
                            <p class="text-muted text-sm mb-0">No reviews received yet.</p>
                        <?php else: 
                            foreach ($feedbacks as $fb):
                        ?>
                                <div class="p-3 border border-light rounded">
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <div class="d-flex align-items-center gap-2">
                                            <img src="uploads/<?php echo sanitize($fb['profile_pic']); ?>" alt="Reviewer Avatar" class="avatar-sm rounded-circle border">
                                            <div>
                                                <small class="fw-bold d-block text-dark"><?php echo sanitize($fb['reviewer_name']); ?></small>
                                                <small class="text-xxs text-muted"><?php echo date('M d, Y', strtotime($fb['created_at'])); ?></small>
                                            </div>
                                        </div>
                                        <span class="text-warning text-xs">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <i class="fa-<?php echo $i <= $fb['rating'] ? 'solid' : 'regular'; ?> fa-star"></i>
                                            <?php endfor; ?>
                                        </span>
                                    </div>
                                    <p class="text-xs text-muted mb-0 italic">"<?php echo sanitize($fb['comment']); ?>"</p>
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
</section>

<!-- ==================================================
     MODALS FOR ACTION DIALOGUES
     ================================================== -->

<!-- 1. EDIT PROFILE DETAILS MODAL -->
<?php if ($is_own_profile): ?>
<div class="modal fade" id="editProfileModal" tabindex="-1" aria-labelledby="editProfileModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 card-premium">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold" id="editProfileModalLabel">Edit Profile Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="profile.php" method="POST">
                <div class="modal-body py-4">
                    <div class="mb-3">
                        <label for="name" class="form-label text-sm fw-bold">Full Name</label>
                        <input type="text" name="name" class="form-control" value="<?php echo sanitize($profile_user['name']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="bio" class="form-label text-sm fw-bold">Biography</label>
                        <textarea name="bio" class="form-control" rows="3"><?php echo sanitize($profile_user['bio']); ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="social_github" class="form-label text-sm fw-bold"><i class="fa-brands fa-github me-1 text-dark"></i> GitHub URL</label>
                        <input type="url" name="social_github" class="form-control" placeholder="https://github.com/..." value="<?php echo sanitize($profile_user['social_github']); ?>">
                    </div>
                    <div class="mb-3">
                        <label for="social_linkedin" class="form-label text-sm fw-bold"><i class="fa-brands fa-linkedin-in me-1 text-primary"></i> LinkedIn URL</label>
                        <input type="url" name="social_linkedin" class="form-control" placeholder="https://linkedin.com/in/..." value="<?php echo sanitize($profile_user['social_linkedin']); ?>">
                    </div>
                    <div class="mb-3">
                        <label for="social_twitter" class="form-label text-sm fw-bold"><i class="fa-brands fa-twitter me-1 text-info"></i> Twitter/X URL</label>
                        <input type="url" name="social_twitter" class="form-control" placeholder="https://twitter.com/..." value="<?php echo sanitize($profile_user['social_twitter']); ?>">
                    </div>
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="update_profile" class="btn btn-sm btn-primary-gradient rounded-pill px-4">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 2. ADD SKILL LISTING MODAL -->
<div class="modal fade" id="addSkillModal" tabindex="-1" aria-labelledby="addSkillModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 card-premium">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold" id="addSkillModalLabel">Add New Skill Listing</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="profile.php" method="POST">
                <div class="modal-body py-4">
                    <div class="mb-3">
                        <label for="skill_title" class="form-label text-sm fw-bold">Skill Title</label>
                        <input type="text" name="skill_title" class="form-control" placeholder="e.g. Advanced Guitar Lessons, Web Development" required>
                    </div>
                    <div class="mb-3">
                        <label for="skill_category" class="form-label text-sm fw-bold">Skill Category</label>
                        <select name="skill_category" class="form-select" required>
                            <option value="">-- Choose Category --</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>"><?php echo sanitize($cat['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="skill_type" class="form-label text-sm fw-bold">Listing Type</label>
                        <select name="skill_type" class="form-select" required>
                            <option value="offer">Offer (I can teach this)</option>
                            <option value="want">Want (I want to learn this)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="skill_level" class="form-label text-sm fw-bold">Experience / Skill Level</label>
                        <select name="skill_level" class="form-select" required>
                            <option value="Beginner">Beginner</option>
                            <option value="Intermediate">Intermediate</option>
                            <option value="Expert">Expert</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="skill_desc" class="form-label text-sm fw-bold">Description</label>
                        <textarea name="skill_desc" class="form-control" rows="3" placeholder="Briefly describe your skill details, experience level, what tools/instruments you cover..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_skill" class="btn btn-sm btn-primary-gradient rounded-pill px-4">Add Skill</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- 3. REQUEST SWAP MODAL -->
<?php if (!$is_own_profile): ?>
<div class="modal fade" id="requestSwapModal" tabindex="-1" aria-labelledby="requestSwapModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 card-premium">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold" id="requestSwapModalLabel">Propose a Skill Swap</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <?php
            // Fetch my offers (what I teach)
            $stmt = $pdo->prepare("SELECT * FROM skills WHERE user_id = ? AND type = 'offer'");
            $stmt->execute([$current_user_id]);
            $my_offers = $stmt->fetchAll();

            // Fetch target user's offers (what they teach)
            $stmt = $pdo->prepare("SELECT * FROM skills WHERE user_id = ? AND type = 'offer'");
            $stmt->execute([$profile_user_id]);
            $their_offers = $stmt->fetchAll();
            ?>

            <form action="api/manage_request.php" method="POST">
                <input type="hidden" name="action" value="send_request">
                <input type="hidden" name="receiver_id" value="<?php echo $profile_user_id; ?>">

                <div class="modal-body py-4">
                    <?php if (empty($my_offers) || empty($their_offers)): ?>
                        <div class="alert alert-warning border-0 text-sm py-2 px-3 mb-0">
                            <i class="fa-solid fa-triangle-exclamation"></i>
                            <span>You both must have active skill offers to trade. Please make sure you have at least one "Offered" skill listed on your profile before sending requests.</span>
                        </div>
                    <?php else: ?>
                        <div class="mb-3">
                            <label class="form-label text-sm fw-bold">Select Skill You Want to Learn from <?php echo sanitize($profile_user['name']); ?></label>
                            <select name="wanted_skill_id" class="form-select" required>
                                <option value="">-- Choose Skill --</option>
                                <?php foreach ($their_offers as $off): ?>
                                    <option value="<?php echo $off['id']; ?>"><?php echo sanitize($off['title']); ?> (<?php echo $off['level']; ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label text-sm fw-bold">Select Skill You Offer to Teach Them in Exchange</label>
                            <select name="offered_skill_id" class="form-select" required>
                                <option value="">-- Choose Skill --</option>
                                <?php foreach ($my_offers as $off): ?>
                                    <option value="<?php echo $off['id']; ?>"><?php echo sanitize($off['title']); ?> (<?php echo $off['level']; ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="proposal_message" class="form-label text-sm fw-bold">Personal Message</label>
                            <textarea name="message" id="proposal_message" rows="3" class="form-control" placeholder="Hi! I saw your profile and I would love to trade coding for guitar..."></textarea>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                    <?php if (!empty($my_offers) && !empty($their_offers)): ?>
                        <button type="submit" class="btn btn-sm btn-primary-gradient rounded-pill px-4">Submit Proposal</button>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
