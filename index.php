<?php
/**
 * Cafe Management System Landing Page - Exact Clone Layout
 */

require_once __DIR__ . '/includes/config/config.php';
require_once __DIR__ . '/includes/database/Database.php';
require_once __DIR__ . '/includes/auth/Auth.php';

$auth = new Auth();
$isLoggedIn = $auth->isLoggedIn();
$currentUser = $isLoggedIn ? $auth->currentUser() : null;

// Fetch dynamic menu items
$menuItems = [];
try {
    $db = Database::getInstance()->getConnection();
    $stmt = $db->query("SELECT * FROM menu WHERE is_available = TRUE LIMIT 7");
    $menuItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // Fail silently
}

// Fallback default signature dishes if database is empty/unseeded
if (empty($menuItems)) {
    $menuItems = [
        [
            'name' => 'Miso-Glazed Scallops',
            'price' => 20.00,
            'image_url' => 'https://images.unsplash.com/photo-1532636875304-0c8fe119aa9e?q=80&w=600&auto=format&fit=crop',
            'category' => 'Main Course'
        ],
        [
            'name' => 'Café Sunrise Latte',
            'price' => 5.00,
            'image_url' => 'https://images.unsplash.com/photo-1541167760496-1628856ab772?q=80&w=600&auto=format&fit=crop',
            'category' => 'Beverages'
        ],
        [
            'name' => 'Cloud Nine Scrambled Eggs',
            'price' => 12.00,
            'image_url' => 'https://images.unsplash.com/photo-1525351484163-7529414344d8?q=80&w=600&auto=format&fit=crop',
            'category' => 'Snacks'
        ],
        [
            'name' => 'Avocado Dream Toast',
            'price' => 15.00,
            'image_url' => 'https://images.unsplash.com/photo-1541518763669-27fef04b14ea?q=80&w=600&auto=format&fit=crop',
            'category' => 'Snacks'
        ],
        [
            'name' => 'Rise & Shine French Toast',
            'price' => 14.00,
            'image_url' => 'https://images.unsplash.com/photo-1484723091739-30a097e8f929?q=80&w=600&auto=format&fit=crop',
            'category' => 'Desserts'
        ],
        [
            'name' => 'Golden Sunrise Pancakes',
            'price' => 11.00,
            'image_url' => 'https://images.unsplash.com/photo-1567620905732-2d1ec7ab7445?q=80&w=600&auto=format&fit=crop',
            'category' => 'Desserts'
        ],
        [
            'name' => 'Citrus Morning Refresher',
            'price' => 6.00,
            'image_url' => 'https://images.unsplash.com/photo-1621506289937-a8e4df240d0b?q=80&w=600&auto=format&fit=crop',
            'category' => 'Beverages'
        ]
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CORNER - Luxury Dining Experience</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome Icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Custom Landing Page Styles -->
    <link href="<?php echo BASE_URL; ?>/assets/css/landing.css" rel="stylesheet">
</head>
<body>

    <!-- Loading Cup Animation Overlay -->
    <div id="loader-wrapper">
        <div class="cup-loader-container">
            <div class="coffee-cup">
                <div class="cup-liquid-wrapper">
                    <div class="coffee-liquid"></div>
                </div>
            </div>
            <div class="loader-text">Loading CORNER...</div>
        </div>
        <div class="loader-progress-bar-container">
            <div class="loader-progress-bar"></div>
        </div>
        <div class="loader-progress-text-container">
            <span class="loader-progress-text">0</span>
        </div>
    </div>

    <!-- Header Navigation -->
    <nav class="navbar navbar-expand-lg landing-nav fixed-top py-3">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="#">
                <div class="logo-steam-cup">
                    <div class="steam-container">
                        <div class="steam-line steam-1"></div>
                        <div class="steam-line steam-2"></div>
                        <div class="steam-line steam-3"></div>
                    </div>
                    <div class="logo-cup">
                        <div class="logo-handle"></div>
                    </div>
                </div>
                <span>CORNER</span>
            </a>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navMenu">
                <ul class="navbar-nav mx-auto mb-2 mb-lg-0 gap-4">
                    <li class="nav-item"><a class="nav-link fw-semibold text-dark" href="#signature">Menus</a></li>
                    <li class="nav-item"><a class="nav-link fw-semibold text-dark" href="#passion">About Us</a></li>
                    <li class="nav-item"><a class="nav-link fw-semibold text-dark" href="#testimonials">Testimonials</a></li>
                    <li class="nav-item"><a class="nav-link fw-semibold text-dark" href="#blogs">Blogs</a></li>
                </ul>
                <div class="d-flex align-items-center gap-3">
                    <?php if ($isLoggedIn): ?>
                        <span class="text-secondary small d-none d-lg-inline">Welcome, <strong><?php echo htmlspecialchars($currentUser['username']); ?></strong></span>
                        <a href="<?php echo BASE_URL; ?>/customer/index.php" class="btn-luxury-cta">Storefront</a>
                    <?php else: ?>
                        <a href="<?php echo BASE_URL; ?>/customer/index.php" class="cart-icon-btn"><i class="fas fa-shopping-basket"></i></a>
                        <a href="<?php echo BASE_URL; ?>/register.php" class="btn btn-luxury-cta">Book A Table</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-wrapper" id="home">
        <div class="container text-center mt-5 pt-4">
            <h1 class="display-large mb-4" style="font-size: 8.5rem; letter-spacing: -2px;">Luxury In Dining</h1>
            <p class="text-secondary lead serif-italic mb-0" style="font-size: 1.1rem; letter-spacing: 0.5px;">Top Dining Experience in The French Quarter, San Francisco. <span class="ms-3">( Scroll ↓ )</span></p>
            
            <div class="hero-image-container shadow-sm">
                <img src="https://images.unsplash.com/photo-1544025162-d76694265947?q=80&w=1600&auto=format&fit=crop" alt="Luxury Table Backdrop">
            </div>
        </div>
    </section>

    <!-- Signature Menu Section (Vertical White Cards, Dark Backdrop, spaced gaps) -->
    <section class="signature-section" id="signature">
        <div class="container px-lg-5 py-4">
            <div class="text-center mb-5">
                <h1 class="display-large mb-2" style="font-size: 7.5rem;">Luxury In Dining</h1>
            </div>

            <div class="row g-4 menu-grid-container">
                <?php foreach ($menuItems as $index => $item): 
                    $num = str_pad($index + 1, 2, '0', STR_PAD_LEFT);
                    $img = (strpos($item['image_url'], 'http') === 0 || strpos($item['image_url'], 'https') === 0) 
                        ? $item['image_url'] 
                        : BASE_URL . '/' . $item['image_url'];
                    
                    // Dynamic redirect based on authentication role
                    $addCartUrl = BASE_URL . '/login.php';
                    if ($isLoggedIn) {
                        if (isset($currentUser['role']) && $currentUser['role'] === 'customer') {
                            $addCartUrl = BASE_URL . '/customer/index.php';
                        } else {
                            $addCartUrl = BASE_URL . '/dashboard/index.php';
                        }
                    }
                ?>
                    <div class="col-lg-4 col-md-6">
                        <div class="menu-grid-card">
                            <div class="menu-card-top">
                                <div class="menu-card-num"><?php echo $num; ?>.</div>
                                <div class="menu-card-right">
                                    <img src="<?php echo $img; ?>" class="menu-card-image" alt="<?php echo htmlspecialchars($item['name']); ?>">
                                </div>
                            </div>
                            <div class="menu-card-bottom">
                                <div class="menu-card-price">₹ <?php echo number_format($item['price'], 2); ?></div>
                                <h4 class="menu-card-name"><?php echo htmlspecialchars($item['name']); ?></h4>
                                <a href="<?php echo $addCartUrl; ?>" class="menu-card-add-link">Add to Cart</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Passion and Categories Section (3 Columns) -->
    <section class="py-5 bg-white" id="passion">
        <div class="container-fluid px-lg-5 py-5">
            <div class="row g-5 align-items-center">
                <!-- Column 1: Categories -->
                <div class="col-lg-2">
                    <div class="passion-col-side">
                        <a href="javascript:void(0)" class="passion-link-item active" onclick="showCategoryPreview('breakfast', this)">Breakfast</a>
                        <a href="javascript:void(0)" class="passion-link-item" onclick="showCategoryPreview('lunch', this)">Lunch</a>
                        <a href="javascript:void(0)" class="passion-link-item" onclick="showCategoryPreview('dinner', this)">Dinner</a>
                        <a href="javascript:void(0)" class="passion-link-item" onclick="showCategoryPreview('snacks', this)">Snacks</a>
                    </div>
                </div>

                <!-- Column 2: Central Title, Image, CTA -->
                <div class="col-lg-8 text-center px-lg-5">
                    <h1 class="display-large mb-4" style="font-size: 5.5rem; letter-spacing: -1px;">Where Passion<br>Meets Flavor.</h1>
                    
                    <div class="my-4 mx-auto" style="max-width: 600px; height: 320px; overflow: hidden;">
                        <img id="category-preview-img" src="https://images.unsplash.com/photo-1498837167922-ddd27525d352?q=80&w=800&auto=format&fit=crop" class="img-fluid rounded w-100 h-100" alt="Showcase" style="object-fit: cover;">
                    </div>
                    
                    <p class="text-secondary mx-auto mb-4" style="max-width: 600px; font-size: 0.9rem; line-height: 1.6;">
                        Mouth-watering delicacies infused with a unique tradition. Our kitchen combines the fleeting flair of our recipes in San Francisco with the richness of natural local ingredients.
                    </p>
                    
                    <a href="<?php echo BASE_URL; ?>/register.php" class="btn btn-passion-more">More About Us</a>
                </div>

                <!-- Column 3: Event Atmospheres -->
                <div class="col-lg-2">
                    <div class="passion-col-side text-lg-end">
                        <a href="javascript:void(0)" class="passion-link-item active" onclick="showEventPreview('parties', this)">Parties</a>
                        <a href="javascript:void(0)" class="passion-link-item" onclick="showEventPreview('romantic', this)">Romantic</a>
                        <a href="javascript:void(0)" class="passion-link-item" onclick="showEventPreview('business', this)">Business</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Chef's Techniques Dark Green Section -->
    <section class="green-banner-section py-0" id="techniques">
        <div class="row g-0 align-items-center">
            <!-- Left Info Panel -->
            <div class="col-md-6 p-5 p-lg-6">
                <div class="green-tag-list mb-4">
                    <div>Fresh Ingredients</div>
                    <div>Event Hosting Capabilities</div>
                    <div>Seasonal Menus</div>
                </div>

                <!-- Floating polaroid image -->
                <div class="floating-tea-card rounded shadow">
                    <img src="https://images.unsplash.com/photo-1597481499750-3e6b22637e12?q=80&w=400&auto=format&fit=crop" alt="Fresh Tea Polaroid">
                    <div class="text-white small fw-bold mt-2 font-monospace">.01</div>
                </div>

                <h2 class="display-6 fw-bold mb-4" style="letter-spacing: -1px; font-size: 2.2rem; line-height: 1.2;">Our chefs combine the freshest ingredients with creative techniques to bring you flavors.</h2>
                
                <a href="<?php echo BASE_URL; ?>/register.php" class="btn btn-green-cta">Book A Table</a>
            </div>

            <!-- Right Full Banner Image -->
            <div class="col-md-6 h-100">
                <img src="https://images.unsplash.com/photo-1543257580-7269da773bf5?q=80&w=850&auto=format&fit=crop" class="green-banner-img" alt="Green Banner Prep" style="min-height: 700px;">
            </div>
        </div>
    </section>

    <!-- Dining Dishes Center Overlay Section -->
    <section class="dining-dishes-section" style="background-image: url('https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?q=80&w=1600&auto=format&fit=crop');">
        <div class="container-fluid px-lg-5">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-4 w-100">
                <!-- Left Title -->
                <div class="dishes-side-text">Dining</div>

                <!-- Center Floating Card -->
                <div class="center-dishes-card rounded shadow-lg">
                    <span class="text-muted small font-monospace d-block mb-2">01 - 04</span>
                    <h5 class="fw-bold text-uppercase mb-3" style="letter-spacing: 1px;">Main Dishes</h5>
                    <div class="fs-4 text-secondary mb-3"><i class="fas fa-plus-circle"></i></div>
                    
                    <div class="mb-4" style="height: 120px; overflow:hidden;">
                        <img src="https://images.unsplash.com/photo-1546069901-ba9599a7e63c?q=80&w=400&auto=format&fit=crop" class="img-fluid rounded w-100 h-100" style="object-fit: cover;" alt="Salad">
                    </div>

                    <p class="text-secondary small mb-4">We believe that food should not only taste amazing but also be made with care. That's why we source the best local ingredients.</p>
                    
                    <a href="<?php echo BASE_URL; ?>/register.php" class="btn-explore-menu">Explore All Menu</a>
                </div>

                <!-- Right Title -->
                <div class="dishes-side-text text-end">Dishes. <div class="serif-italic fs-6 text-white text-capitalize mt-2" style="font-family: var(--font-serif); font-weight: normal; letter-spacing: normal;">( Scroll ↓ )</div></div>
            </div>
        </div>
    </section>

    <!-- Testimonials Section -->
    <section class="py-5 bg-white" id="testimonials">
        <div class="container py-5">
            <div class="text-center mb-5">
                <span class="text-uppercase small fw-bold font-monospace text-secondary">4.20K Customers</span>
                <h1 class="display-large mt-2" style="font-size: 5rem; letter-spacing: -1px;">What Customer Talked About Us.</h1>
                <div class="text-secondary mt-2 small font-monospace"><i class="fas fa-star text-warning"></i> AVERAGE 4.7</div>
            </div>
            
            <div class="row g-4">
                <!-- Card 1 -->
                <div class="col-md-4">
                    <div class="testimonial-card rounded shadow-sm">
                        <div class="d-flex align-items-center gap-3 mb-4">
                            <img src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?q=80&w=150&auto=format&fit=crop" class="testimonial-avatar" alt="Leslie">
                            <div>
                                <div class="star-rating mb-1">
                                    <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
                                </div>
                                <h6 class="fw-bold mb-0 text-dark">Leslie Alexander</h6>
                                <span class="text-secondary small">Austin, TX</span>
                            </div>
                        </div>
                        <p class="text-secondary mb-0">"Absolutely amazing! The food was fresh, flavorful, and beautifully presented. The service was top-notch—friendly and attentive. I can’t wait to come back."</p>
                    </div>
                </div>
                <!-- Card 2 (Dark) -->
                <div class="col-md-4">
                    <div class="testimonial-card testimonial-dark-card rounded shadow">
                        <div class="d-flex align-items-center gap-3 mb-4">
                            <img src="https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?q=80&w=150&auto=format&fit=crop" class="testimonial-avatar" alt="Dominik">
                            <div>
                                <div class="star-rating mb-1">
                                    <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
                                </div>
                                <h6 class="fw-bold mb-0 text-white">Dominik Szoboszlai</h6>
                                <span class="text-secondary small">Houston, TX</span>
                            </div>
                        </div>
                        <p class="mb-0" style="opacity: 0.8;">"Ambiance was inviting, the staff was courteous, and the food was outstanding. Every dish was thoughtfully prepared, showcasing fresh ingredients and innovative flavors."</p>
                    </div>
                </div>
                <!-- Card 3 -->
                <div class="col-md-4">
                    <div class="testimonial-card rounded shadow-sm">
                        <div class="d-flex align-items-center gap-3 mb-4">
                            <img src="https://images.unsplash.com/photo-1492562080023-ab3db95bfbce?q=80&w=150&auto=format&fit=crop" class="testimonial-avatar" alt="Marvin">
                            <div>
                                <div class="star-rating mb-1">
                                    <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
                                </div>
                                <h6 class="fw-bold mb-0 text-dark">Marvin McKinney</h6>
                                <span class="text-secondary small">San Francisco, CA</span>
                            </div>
                        </div>
                        <p class="text-secondary mb-0">"The ambiance is perfect, and the dishes are truly a work of art. This is my go-to spot for date nights and special occasions. Highly recommend to everyone!"</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Private Dining Parallax Section -->
    <section class="private-dining-section" style="background-image: url('https://images.unsplash.com/photo-1544025162-d76694265947?q=80&w=1600&auto=format&fit=crop');">
        <div class="private-dining-content text-center text-white px-3">
            <span class="text-uppercase small fw-bold tracking-wider mb-2 d-block" style="color: var(--luxury-accent);">We Are Since 1960</span>
            <h1 class="display-large text-white mb-0" style="font-size: 8rem; letter-spacing: 1px;">Private Dining</h1>
            <div class="serif-italic mt-3" style="font-size: 1.15rem; color: rgba(255,255,255,0.8);">Taste Of Dininest</div>
        </div>
    </section>

    <!-- Blogs Section (Alternating columns layout) -->
    <section class="py-5 bg-white" id="blogs">
        <div class="container py-5">
            <div class="text-center mb-5">
                <h1 class="display-large" style="font-size: 6.5rem;">Dining Blogs</h1>
            </div>

            <!-- Blog 1: Text Left, Image Right -->
            <div class="row align-items-center blog-row-item g-5">
                <div class="col-md-6">
                    <span class="text-muted small font-monospace">01 / Foodie Life &bull; 12 Mar, 2026</span>
                    <h3 class="fw-bold mt-3 mb-4" style="font-size: 2rem; line-height: 1.25;">The Art of Flavor: How We Craft Each Plate with Care.</h3>
                    <p class="text-secondary mb-4">We believe in a rigorous selection process for spices, fresh produce, and cooking temperatures to compose harmonious flavor experiences that delight all senses.</p>
                    <a href="<?php echo BASE_URL; ?>/login.php" class="btn btn-blog-read">Read Full Blog</a>
                </div>
                <div class="col-md-6">
                    <div class="blog-image-wrapper rounded shadow-sm">
                        <img src="https://images.unsplash.com/photo-1544161515-4ab6ce6db874?q=80&w=800&auto=format&fit=crop" alt="Plating art">
                    </div>
                </div>
            </div>

            <!-- Blog 2: Image Left, Text Right -->
            <div class="row align-items-center blog-row-item g-5 flex-md-row-reverse">
                <div class="col-md-6">
                    <span class="text-muted small font-monospace">02 / Business &bull; 12 Mar, 2026</span>
                    <h3 class="fw-bold mt-3 mb-4" style="font-size: 2rem; line-height: 1.25;">A Taste of Tradition: The Story Behind Our Signature Dish.</h3>
                    <p class="text-secondary mb-4">Blending classical French culinary foundations with bold modern culinary methods, we present heritage dishes re-envisioned for contemporary palates.</p>
                    <a href="<?php echo BASE_URL; ?>/login.php" class="btn btn-blog-read">Read Full Blog</a>
                </div>
                <div class="col-md-6">
                    <div class="blog-image-wrapper rounded shadow-sm">
                        <img src="https://images.unsplash.com/photo-1414235077428-338989a2e8c0?q=80&w=800&auto=format&fit=crop" alt="Restaurant Interior">
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Experience Split CTA Section -->
    <section class="py-0 border-top">
        <div class="row g-0">
            <div class="col-md-6">
                <img src="https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?q=80&w=800&auto=format&fit=crop" class="split-cta-image" alt="Dining experience window">
            </div>
            <div class="col-md-6 bg-light">
                <div class="split-cta-text">
                    <h2 class="display-6 fw-bold mb-4" style="letter-spacing: -1px; font-size: 2rem;">Experience Unforgettable Dining, Where Taste Meets Quality And Happiness.</h2>
                    
                    <div class="mt-4 pt-3 border-top" style="border-color: var(--luxury-border) !important;">
                        <a href="<?php echo BASE_URL; ?>/register.php" class="btn btn-luxury-cta mb-4">Book A Table</a>
                        <div class="row g-3 small">
                            <div class="col-6">
                                <div class="text-muted text-uppercase mb-1">Direct Us Anytime</div>
                                <strong class="text-dark">contact@cornercafe.example</strong>
                            </div>
                            <div class="col-6">
                                <div class="text-muted text-uppercase mb-1">Call Us Anytime</div>
                                <strong class="text-dark">+91 00000 00000</strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Newsletters Subscription -->
    <section class="newsletter-section py-6">
        <div class="container py-5">
            <div class="newsletter-arrow"><i class="fas fa-arrow-down-left"></i></div>
            <div class="row align-items-center g-4">
                <div class="col-lg-6">
                    <h2 class="display-5 fw-bold mb-2 text-uppercase" style="font-family: var(--font-bebas); letter-spacing: 2px;">Newsletters</h2>
                    <p class="mb-0 text-secondary small">Stay Tuned & Subscribe to Our Newsletter.</p>
                </div>
                <div class="col-lg-6">
                    <form onsubmit="event.preventDefault(); alert('Subscribed successfully!');" class="newsletter-input-group">
                        <input type="email" class="newsletter-input" placeholder="Enter email address..." required autocomplete="email">
                        <button type="submit" class="btn btn-newsletter-sub">Subscribe Now</button>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="luxury-footer py-5 text-secondary">
        <div class="container py-4">
            <div class="row g-4">
                <div class="col-md-3">
                    <h6 class="mb-4">CORNER</h6>
                    <p class="small">The ambiance was inviting, the staff was courteous, and the food was outstanding.</p>
                    <a href="<?php echo BASE_URL; ?>/register.php" class="btn btn-luxury-cta border-white text-white mt-3">Make A Reservation</a>
                </div>
                <div class="col-md-2">
                    <h6 class="mb-4">Company</h6>
                    <ul class="list-unstyled small d-flex flex-column gap-2">
                        <li><a href="#">Home</a></li>
                        <li><a href="#signature">Menus</a></li>
                        <li><a href="#passion">About Us</a></li>
                        <li><a href="#techniques">Techniques</a></li>
                        <li><a href="#blogs">Blogs</a></li>
                    </ul>
                </div>
                <div class="col-md-3">
                    <h6 class="mb-4">Contact Us</h6>
                    <p class="small mb-0">
                        123 Demo St, New York, NY<br>
                        Phone: +44 98746501<br>
                        Email: yourmail@domain.com
                    </p>
                </div>
                <div class="col-md-2">
                    <h6 class="mb-4">Opening Hours</h6>
                    <p class="small mb-0">
                        Mon: CLOSED<br>
                        Tue to Fri: 11 AM - 10 PM<br>
                        Sat to Sun: 12 PM - 11 PM
                    </p>
                </div>
            </div>
            <hr class="my-4 border-secondary opacity-10">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 small">
                <span>&copy; <?php echo date('Y'); ?> CORNER | Designed by Flowzai | Licensing</span>
                <span>Powered by Webflow</span>
            </div>
        </div>
    </footer>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const categoryImages = {
            breakfast: 'https://images.unsplash.com/photo-1498837167922-ddd27525d352?q=80&w=800&auto=format&fit=crop',
            lunch: 'https://images.unsplash.com/photo-1546069901-ba9599a7e63c?q=80&w=800&auto=format&fit=crop',
            dinner: 'https://images.unsplash.com/photo-1544025162-d76694265947?q=80&w=800&auto=format&fit=crop',
            snacks: 'https://images.unsplash.com/photo-1534422298391-e4f8c172dddb?q=80&w=800&auto=format&fit=crop'
        };

        const eventImages = {
            parties: 'https://images.unsplash.com/photo-1496024840928-4c417dad745f?q=80&w=800&auto=format&fit=crop',
            romantic: 'https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?q=80&w=800&auto=format&fit=crop',
            business: 'https://images.unsplash.com/photo-1551836022-d5d88e9218df?q=80&w=800&auto=format&fit=crop'
        };

        function showCategoryPreview(category, btn) {
            const btns = document.querySelectorAll(".passion-link-item");
            btns.forEach(b => b.classList.remove("active"));
            btn.classList.add("active");

            const img = document.getElementById("category-preview-img");
            img.classList.add("fade-out");
            setTimeout(() => {
                img.src = categoryImages[category];
                img.classList.remove("fade-out");
            }, 250);
        }

        function showEventPreview(eventKey, btn) {
            const btns = document.querySelectorAll(".passion-link-item");
            btns.forEach(b => b.classList.remove("active"));
            btn.classList.add("active");

            const img = document.getElementById("category-preview-img");
            img.classList.add("fade-out");
            setTimeout(() => {
                img.src = eventImages[eventKey];
                img.classList.remove("fade-out");
            }, 250);
        }

        // Hide landing page loader after progress count reaches 100%
        document.addEventListener("DOMContentLoaded", function () {
            const loader = document.getElementById("loader-wrapper");
            if (loader) {
                const progressText = loader.querySelector(".loader-progress-text");
                const progressBar = loader.querySelector(".loader-progress-bar");
                
                let startTimestamp = null;
                const duration = 2500; // 2.5 seconds count animation
                
                const animate = (timestamp) => {
                    if (!startTimestamp) startTimestamp = timestamp;
                    const progress = Math.min((timestamp - startTimestamp) / duration, 1);
                    const currentVal = Math.floor(progress * 100);
                    
                    if (progressText) progressText.textContent = currentVal;
                    if (progressBar) progressBar.style.width = `${currentVal}%`;
                    
                    if (progress < 1) {
                        window.requestAnimationFrame(animate);
                    } else {
                        // Wait 500ms after reaching 100%, then fade out
                        setTimeout(() => {
                            loader.style.opacity = "0";
                            setTimeout(() => loader.style.display = "none", 500);
                        }, 500);
                    }
                };
                window.requestAnimationFrame(animate);
            }
        });
    </script>
</body>
</html>
