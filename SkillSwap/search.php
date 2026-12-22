<?php
/**
 * SkillSwap - Explorer / Search Skills Page
 */
$page_title = "Explore Skill Exchange Listings";
require_once __DIR__ . '/includes/header.php';

// Fetch categories for filter dropdown
$categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();

// Default values from URL
$url_q = $_GET['q'] ?? '';
$url_category = $_GET['category'] ?? '';
$url_level = $_GET['level'] ?? '';
$url_type = $_GET['type'] ?? 'offer'; // defaults to searching offers (skills taught)

// Fetch default matching list in PHP (if JS is slow or disabled, fallback)
try {
    $where = ["u.role = 'user'"];
    $params = [];

    if (!empty($url_q)) {
        $where[] = "(s.title LIKE ? OR s.description LIKE ? OR u.name LIKE ?)";
        $params[] = "%$url_q%";
        $params[] = "%$url_q%";
        $params[] = "%$url_q%";
    }
    if (!empty($url_category)) {
        $where[] = "s.category_id = ?";
        $params[] = (int)$url_category;
    }
    if (!empty($url_level)) {
        $where[] = "s.level = ?";
        $params[] = $url_level;
    }
    if (!empty($url_type)) {
        $where[] = "s.type = ?";
        $params[] = $url_type;
    }

    $where_sql = implode(' AND ', $where);
    $stmt = $pdo->prepare("
        SELECT s.*, u.name as user_name, u.profile_pic, u.reputation, c.name as category_name
        FROM skills s
        JOIN users u ON s.user_id = u.id
        JOIN categories c ON s.category_id = c.id
        WHERE $where_sql
        ORDER BY s.created_at DESC
    ");
    $stmt->execute($params);
    $default_skills = $stmt->fetchAll();
} catch (Exception $e) {
    $default_skills = [];
}
?>

<section class="py-5">
    <div class="container">
        <div class="row align-items-center mb-5">
            <div class="col-md-6 text-center text-md-start">
                <h2 class="fw-bold mb-1">Explore <span class="text-gradient">Skill Listings</span></h2>
                <p class="text-muted text-sm mb-0">Search and filter active skill exchanges posted by other users.</p>
            </div>
        </div>

        <div class="row g-4">
            <!-- Sidebar Filters -->
            <div class="col-lg-3">
                <div class="card card-premium p-4 sticky-top" style="top: 90px; z-index: 10;">
                    <h5 class="fw-bold mb-3 text-dark"><i class="fa-solid fa-sliders text-primary me-2"></i>Filter Options</h5>
                    <form id="searchForm" onsubmit="event.preventDefault();">
                        <div class="mb-3">
                            <label for="searchInput" class="form-label text-xs fw-bold">Search Keywords</label>
                            <input type="text" id="searchInput" class="form-control text-sm" placeholder="e.g. Guitar, PHP..." value="<?php echo sanitize($url_q); ?>">
                        </div>

                        <div class="mb-3">
                            <label for="categoryFilter" class="form-label text-xs fw-bold">Category</label>
                            <select id="categoryFilter" class="form-select text-sm">
                                <option value="">All Categories</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>" <?php echo $url_category == $cat['id'] ? 'selected' : ''; ?>>
                                        <?php echo sanitize($cat['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="typeFilter" class="form-label text-xs fw-bold">Listing Type</label>
                            <select id="typeFilter" class="form-select text-sm">
                                <option value="offer" <?php echo $url_type === 'offer' ? 'selected' : ''; ?>>Offers (Skills they teach)</option>
                                <option value="want" <?php echo $url_type === 'want' ? 'selected' : ''; ?>>Wants (Skills they learn)</option>
                            </select>
                        </div>

                        <div class="mb-4">
                            <label for="levelFilter" class="form-label text-xs fw-bold">Skill Experience Level</label>
                            <select id="levelFilter" class="form-select text-sm">
                                <option value="">All Levels</option>
                                <option value="Beginner" <?php echo $url_level === 'Beginner' ? 'selected' : ''; ?>>Beginner</option>
                                <option value="Intermediate" <?php echo $url_level === 'Intermediate' ? 'selected' : ''; ?>>Intermediate</option>
                                <option value="Expert" <?php echo $url_level === 'Expert' ? 'selected' : ''; ?>>Expert</option>
                            </select>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Search Results Output -->
            <div class="col-lg-9">
                <div class="row" id="searchResults">
                    <?php if (empty($default_skills)): ?>
                        <div class="col-12 text-center py-5 card-premium p-4">
                            <i class="fa-solid fa-face-sad-tear text-muted fs-1 mb-3"></i>
                            <h5 class="fw-bold">No Listings Found</h5>
                            <p class="text-muted text-sm mb-0">Try adjusting your filters or search keywords.</p>
                        </div>
                    <?php else: 
                        foreach ($default_skills as $skill):
                            $level_class = $skill['level'] === 'Beginner' ? 'badge-beginner' : ($skill['level'] === 'Intermediate' ? 'badge-intermediate' : 'badge-expert');
                            $type_class = $skill['type'] === 'offer' ? 'badge-offer' : 'badge-want';
                            $type_label = $skill['type'] === 'offer' ? 'Teaches' : 'Wants to Learn';
                    ?>
                            <div class="col-md-6 col-lg-4 mb-4">
                                <div class="card card-premium h-100 d-flex flex-column justify-content-between">
                                    <div class="card-body">
                                        <div class="d-flex align-items-center gap-2 mb-3">
                                            <span class="type-badge <?php echo $type_class; ?>"><?php echo $type_label; ?></span>
                                            <span class="experience-badge <?php echo $level_class; ?>"><?php echo $skill['level']; ?></span>
                                        </div>
                                        <h5 class="card-title fw-bold text-dark mb-1"><?php echo sanitize($skill['title']); ?></h5>
                                        <p class="text-primary-gradient text-xs fw-semibold mb-3">
                                            <i class="fa-solid fa-tag me-1"></i> <?php echo sanitize($skill['category_name']); ?>
                                        </p>
                                        <p class="card-text text-muted text-sm line-clamp-3 mb-4"><?php echo sanitize($skill['description'] ?: 'No description provided.'); ?></p>
                                    </div>
                                    <div class="card-footer bg-transparent border-top p-3 d-flex align-items-center justify-content-between">
                                        <div class="d-flex align-items-center gap-2">
                                            <img src="uploads/<?php echo sanitize($skill['profile_pic']); ?>" alt="Avatar" class="avatar-sm rounded-circle border">
                                            <div>
                                                <small class="d-block fw-bold text-dark text-xs"><?php echo sanitize($skill['user_name']); ?></small>
                                                <small class="text-warning text-xxs">
                                                    <i class="fa-solid fa-star"></i> <?php echo number_format($skill['reputation'], 1); ?>/5.0
                                                </small>
                                            </div>
                                        </div>
                                        <a href="profile.php?id=<?php echo $skill['user_id']; ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">Connect</a>
                                    </div>
                                </div>
                            </div>
                    <?php 
                        endforeach;
                    endif; 
                    ?>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
