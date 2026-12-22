<?php
/**
 * SkillSwap - Home Landing Page
 */
$page_title = "Exchange Skills & Collaborate";
require_once __DIR__ . '/includes/header.php';

// Fetch all categories for browsing
try {
    $cat_stmt = $pdo->query("SELECT c.*, 
        (SELECT COUNT(*) FROM skills s WHERE s.category_id = c.id) as skill_count 
        FROM categories c ORDER BY name ASC");
    $categories = $cat_stmt->fetchAll();
} catch (Exception $e) {
    $categories = [];
}

// Fetch 3 recent expert skill offers for spotlight
try {
    $spot_stmt = $pdo->query("SELECT s.*, u.name as user_name, u.profile_pic, u.reputation, c.name as category_name 
        FROM skills s 
        JOIN users u ON s.user_id = u.id 
        JOIN categories c ON s.category_id = c.id 
        WHERE s.type = 'offer' AND s.level = 'Expert' 
        ORDER BY s.created_at DESC LIMIT 3");
    $spotlight_skills = $spot_stmt->fetchAll();
} catch (Exception $e) {
    $spotlight_skills = [];
}

// Dynamic platform statistics
try {
    $users_count = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn();
    $swaps_count = $pdo->query("SELECT COUNT(*) FROM exchange_requests WHERE status = 'completed'")->fetchColumn();
    $skills_count = $pdo->query("SELECT COUNT(*) FROM skills WHERE type = 'offer'")->fetchColumn();
} catch (Exception $e) {
    $users_count = 4; // defaults if db empty
    $swaps_count = 12;
    $skills_count = 15;
}
?>

<!-- 1. HERO SECTION -->
<section class="hero-section text-center text-lg-start">
    <div class="container">
        <div class="row align-items-center gy-5">
            <div class="col-lg-6">
                <div class="hero-badge animate__animated animate__fadeIn">
                    <i class="fa-solid fa-sparkles text-warning"></i>
                    <span>Barter-Based Learning Network</span>
                </div>
                <h1 class="display-4 fw-extrabold mb-3 text-dark">
                    Learn Any Skill Without <br>
                    <span class="text-gradient">Spending Money.</span>
                </h1>
                <p class="lead text-muted mb-4 pe-lg-5">
                    Connect with thousands of creators, coders, and artists. Teach what you do best and learn whatever you've always wanted—absolutely free.
                </p>
                
                <!-- Search bar in Hero -->
                <form action="search.php" method="GET" class="mb-4 pe-lg-4">
                    <div class="input-group input-group-lg p-2 bg-white shadow-md rounded-pill border border-light">
                        <span class="input-group-text bg-transparent border-0 text-muted ps-3">
                            <i class="fa-solid fa-magnifying-glass"></i>
                        </span>
                        <input type="text" name="q" class="form-control border-0 bg-transparent text-sm" placeholder="What do you want to learn? (e.g. Guitar, Python)..." aria-label="Search skills" required>
                        <button class="btn btn-primary-gradient px-4 rounded-pill fw-semibold text-sm" type="submit">Search</button>
                    </div>
                </form>

                <div class="d-flex flex-wrap gap-4 justify-content-center justify-content-lg-start mt-4">
                    <div class="stat-item">
                        <h4 class="fw-bold mb-0 text-dark"><?php echo $users_count; ?>+</h4>
                        <small class="text-muted">Active Swappers</small>
                    </div>
                    <div class="border-end d-none d-sm-block"></div>
                    <div class="stat-item">
                        <h4 class="fw-bold mb-0 text-dark"><?php echo $skills_count; ?>+</h4>
                        <small class="text-muted">Skills Offered</small>
                    </div>
                    <div class="border-end d-none d-sm-block"></div>
                    <div class="stat-item">
                        <h4 class="fw-bold mb-0 text-dark"><?php echo $swaps_count; ?>+</h4>
                        <small class="text-muted">Successful Swaps</small>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-6 text-center position-relative">
                <div class="shimmer-glow rounded-circle bg-gradient-glow position-absolute top-50 start-50 translate-middle" style="width: 500px; height: 500px; z-index: -1;"></div>
                <div class="hero-image-wrapper p-3">
                    <!-- Vector-style clean presentation graphic using cards overlapping -->
                    <div class="row g-3 justify-content-center">
                        <div class="col-6 col-sm-5 mt-5">
                            <div class="card card-premium p-4 text-center">
                                <div class="avatar-lg bg-light-info rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width:70px; height:70px;">
                                    <i class="fa-solid fa-code text-primary fs-3"></i>
                                </div>
                                <h6 class="fw-bold mb-1">Web Development</h6>
                                <p class="text-xxs text-muted mb-0">Offered by John Doe</p>
                                <span class="badge badge-expert mt-2 mx-auto">Expert</span>
                            </div>
                        </div>
                        <div class="col-6 col-sm-5">
                            <div class="card card-premium p-4 text-center border-primary shadow-lg">
                                <div class="avatar-lg bg-light-success rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width:70px; height:70px;">
                                    <i class="fa-solid fa-language text-success fs-3"></i>
                                </div>
                                <h6 class="fw-bold mb-1">Spanish Practice</h6>
                                <p class="text-xxs text-muted mb-0">Offered by Jane Smith</p>
                                <span class="badge badge-expert mt-2 mx-auto">Expert</span>
                            </div>
                        </div>
                        <div class="col-10 col-sm-8 mt-3">
                            <div class="card card-premium p-3 d-flex flex-row align-items-center gap-3">
                                <div class="swap-arrows bg-light-danger rounded-circle d-flex align-items-center justify-content-center" style="width:50px; height:50px; flex-shrink: 0;">
                                    <i class="fa-solid fa-handshake text-gradient fs-4"></i>
                                </div>
                                <div class="text-start">
                                    <small class="fw-bold text-success d-block"><i class="fa-solid fa-circle-check"></i> Matching Match Made!</small>
                                    <span class="text-xs text-muted">John teaches Jane Coding & Jane teaches John Spanish.</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 2. BROWSE SKILLS BY CATEGORY -->
<section class="py-5" id="categories">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="fw-bold">Browse by <span class="text-gradient">Categories</span></h2>
            <p class="text-muted text-sm max-width-md mx-auto">Find the right skillset matching your needs or list your own expertise under our curated categories.</p>
        </div>
        <div class="row g-4">
            <?php foreach ($categories as $cat): ?>
                <div class="col-6 col-md-4 col-lg-3">
                    <a href="search.php?category=<?php echo $cat['id']; ?>" class="text-decoration-none text-dark">
                        <div class="card card-premium category-card">
                            <div class="category-icon">
                                <i class="fa-solid <?php echo sanitize($cat['icon']); ?>"></i>
                            </div>
                            <h6 class="fw-bold mb-1"><?php echo sanitize($cat['name']); ?></h6>
                            <span class="text-xxs text-muted d-block"><?php echo $cat['skill_count']; ?> listings</span>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 3. HOW IT WORKS -->
<section class="py-5 bg-white border-top border-bottom" id="about">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="fw-bold">How <span class="text-primary-gradient">SkillSwap</span> Works</h2>
            <p class="text-muted text-sm">Four simple steps to barter and exchange skills without any currency.</p>
        </div>
        <div class="row g-4 text-center">
            <div class="col-md-3">
                <div class="p-3">
                    <div class="bg-light-info rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width:70px; height:70px;">
                        <span class="fs-4 fw-bold text-primary">1</span>
                    </div>
                    <h5 class="fw-bold mb-2">Create Profile</h5>
                    <p class="text-muted text-xs">Sign up, customize your biography, and specify your social links.</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="p-3">
                    <div class="bg-light-success rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width:70px; height:70px;">
                        <span class="fs-4 fw-bold text-success">2</span>
                    </div>
                    <h5 class="fw-bold mb-2">Add Your Skills</h5>
                    <p class="text-muted text-xs">Add skills you can offer (Teach) and skills you want to learn (Want).</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="p-3">
                    <div class="bg-light-info rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width:70px; height:70px;">
                        <span class="fs-4 fw-bold text-primary">3</span>
                    </div>
                    <h5 class="fw-bold mb-2">Find a Match</h5>
                    <p class="text-muted text-xs">Search using filters. Request a swap. Our system suggests complementary matchings.</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="p-3">
                    <div class="bg-light-success rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width:70px; height:70px;">
                        <span class="fs-4 fw-bold text-success">4</span>
                    </div>
                    <h5 class="fw-bold mb-2">Swap & Rate</h5>
                    <p class="text-muted text-xs">Chat live, complete the exchange, and rate your partner to build reputation.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 4. SKILL SPOTLIGHT -->
<?php if (!empty($spotlight_skills)): ?>
<section class="py-5 bg-light">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="fw-bold">Featured <span class="text-gradient">Experts</span></h2>
            <p class="text-muted text-sm">Learn from top-rated members offering professional level instruction.</p>
        </div>
        <div class="row g-4">
            <?php foreach ($spotlight_skills as $skill): ?>
                <div class="col-md-4">
                    <div class="card card-premium h-100 d-flex flex-column justify-content-between">
                        <div class="card-body">
                            <div class="d-flex align-items-center gap-2 mb-3">
                                <span class="type-badge badge-offer">Teaches</span>
                                <span class="experience-badge badge-expert">Expert</span>
                            </div>
                            <h5 class="card-title fw-bold text-dark mb-1"><?php echo sanitize($skill['title']); ?></h5>
                            <p class="text-primary-gradient text-xs fw-semibold mb-3">
                                <i class="fa-solid fa-tag me-1"></i> <?php echo sanitize($skill['category_name']); ?>
                            </p>
                            <p class="card-text text-muted text-sm line-clamp-3 mb-4"><?php echo sanitize($skill['description']); ?></p>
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
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- 5. FAQ SECTION -->
<section class="py-5" id="faq">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="text-center mb-5">
                    <h2 class="fw-bold">Frequently Asked <span class="text-primary-gradient">Questions</span></h2>
                    <p class="text-muted text-sm">Everything you need to know about SkillSwap barter exchanges.</p>
                </div>
                <div class="accordion accordion-flush" id="faqAccordion">
                    <div class="accordion-item card-premium mb-3 border-0">
                        <h2 class="accordion-header" id="faq-h1">
                            <button class="accordion-button collapsed fw-bold text-dark rounded-3 bg-transparent" type="button" data-bs-toggle="collapse" data-bs-target="#faq-c1" aria-expanded="false" aria-controls="faq-c1">
                                Is SkillSwap really free?
                            </button>
                        </h2>
                        <div id="faq-c1" class="accordion-collapse collapse" aria-labelledby="faq-h1" data-bs-parent="#faqAccordion">
                            <div class="accordion-body text-muted text-sm">
                                Yes! SkillSwap operates entirely on a barter framework. You exchange your time and skills for someone else's. No monetary transactions occur on the platform.
                            </div>
                        </div>
                    </div>
                    <div class="accordion-item card-premium mb-3 border-0">
                        <h2 class="accordion-header" id="faq-h2">
                            <button class="accordion-button collapsed fw-bold text-dark rounded-3 bg-transparent" type="button" data-bs-toggle="collapse" data-bs-target="#faq-c2" aria-expanded="false" aria-controls="faq-c2">
                                What if I don't think I have any skills to teach?
                            </button>
                        </h2>
                        <div id="faq-c2" class="accordion-collapse collapse" aria-labelledby="faq-h2" data-bs-parent="#faqAccordion">
                            <div class="accordion-body text-muted text-sm">
                                Everyone has something to offer! Whether it is speaking your native language, basic cooking recipes, gardening tips, math tutoring, or styling advice. Skills do not have to be limited to coding or music.
                            </div>
                        </div>
                    </div>
                    <div class="accordion-item card-premium mb-3 border-0">
                        <h2 class="accordion-header" id="faq-h3">
                            <button class="accordion-button collapsed fw-bold text-dark rounded-3 bg-transparent" type="button" data-bs-toggle="collapse" data-bs-target="#faq-c3" aria-expanded="false" aria-controls="faq-c3">
                                How is safety and rating managed?
                            </button>
                        </h2>
                        <div id="faq-c3" class="accordion-collapse collapse" aria-labelledby="faq-h3" data-bs-parent="#faqAccordion">
                            <div class="accordion-body text-muted text-sm">
                                Users review and rate each other out of 5 stars after completing an exchange. This builds a reputation score on their public profiles, ensuring trust and quality.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
