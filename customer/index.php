<?php
/**
 * Customer Self-Ordering Digital Menu Storefront
 */

require_once dirname(__DIR__) . '/includes/config/config.php';
require_once dirname(__DIR__) . '/includes/helpers/utils.php';
require_once dirname(__DIR__) . '/includes/auth/Auth.php';
require_once dirname(__DIR__) . '/includes/middleware/AuthMiddleware.php';

$authMiddleware = new AuthMiddleware();
$authMiddleware->requireCustomer(); // STRICT SECURITY CHECK

$auth = new Auth();
$currentUser = $auth->currentUser();
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu - CORNER Storefront</title>
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome Icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- SweetAlert2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <!-- Main Style (Theme variables) -->
    <link href="<?php echo BASE_URL; ?>/assets/css/style.css" rel="stylesheet">
    <link href="<?php echo BASE_URL; ?>/assets/css/dashboard.css" rel="stylesheet">
    <style>
        .store-nav {
            background-color: var(--bg-secondary);
            border-bottom: 1px solid var(--border-color);
        }
        .menu-card {
            border-radius: var(--border-radius);
            overflow: hidden;
            border: 1px solid var(--border-color);
            background-color: var(--card-bg);
            transition: all 0.2s ease;
        }
        .menu-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--card-shadow);
        }
        .menu-card-img {
            height: 140px;
            object-fit: cover;
            width: 100%;
        }
    </style>
</head>
<body>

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

    <!-- Top Store Header -->
    <nav class="navbar navbar-expand-lg store-nav py-3 shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold text-dark d-flex align-items-center" href="index.php">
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
            
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#storeNavbar" aria-controls="storeNavbar" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="storeNavbar">
                <ul class="navbar-nav mx-auto mb-2 mb-lg-0 gap-1 gap-lg-3">
                    <li class="nav-item">
                        <a class="nav-link fw-bold text-primary" href="index.php"><i class="fas fa-utensils me-1"></i>Order Food</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link fw-bold text-secondary" href="orders.php"><i class="fas fa-history me-1"></i>My Orders</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link fw-bold text-secondary" href="profile.php"><i class="fas fa-user-circle me-1"></i>My Profile</a>
                    </li>
                </ul>

                <div class="d-flex align-items-center gap-3">
                    <button type="button" id="theme-toggle" class="theme-toggle-btn" title="Toggle theme">
                        <i class="fas fa-moon"></i>
                    </button>
                    
                    <span class="text-secondary small d-none d-lg-inline">Welcome, <strong><?php echo e($currentUser['username']); ?></strong></span>
                    <a href="../logout.php" class="btn btn-outline-danger btn-sm"><i class="fas fa-sign-out-alt me-1"></i>Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Container -->
    <div class="container py-5">
        <!-- Banner Alert -->
        <?php display_flash_messages(); ?>

        <div class="row g-4">
            <!-- Menu Column -->
            <div class="col-lg-8">
                <!-- Search & filter toolbar -->
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
                    <div>
                        <h3 class="fw-bold mb-0 text-dark">Digital Food Menu</h3>
                        <p class="text-secondary small mb-0">Select delicious dishes and add them to your basket.</p>
                    </div>
                    <div class="input-group search-group">
                        <span class="input-group-text"><i class="fas fa-search"></i></span>
                        <input type="text" id="storeSearch" class="form-control" placeholder="Search dish...">
                    </div>
                </div>

                <!-- Categories Quick Tab links -->
                <div class="mb-4">
                    <div class="d-flex gap-2 overflow-x-auto pb-2 scrollbar-none" id="storeCategories">
                        <button type="button" class="btn btn-sm btn-primary active" onclick="filterByStoreCat('all')">All Options</button>
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="filterByStoreCat('Beverages')">Beverages</button>
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="filterByStoreCat('Desserts')">Desserts</button>
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="filterByStoreCat('Snacks')">Snacks</button>
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="filterByStoreCat('Main Course')">Main Course</button>
                    </div>
                </div>

                <!-- Grid List of menu items -->
                <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 g-3" id="menuStoreGrid">
                    <!-- Populated dynamically -->
                </div>
            </div>

            <!-- Cart Summary Column -->
            <div class="col-lg-4">
                <div class="card shadow-sm border-0 sticky-top" style="top: 24px; z-index: 100;">
                    <div class="card-header bg-light py-3 border-0">
                        <h5 class="mb-0 text-dark d-flex align-items-center justify-content-between">
                            <span>My Order Basket</span>
                            <span class="badge bg-primary" id="basketCount">0</span>
                        </h5>
                    </div>
                    <div class="card-body d-flex flex-column" style="max-height: 80vh;">
                        
                        <!-- Order Option Selection -->
                        <div class="mb-3">
                            <label class="form-label small d-block mb-2 fw-bold">Order Option</label>
                            <div class="d-flex gap-2">
                                <input type="radio" class="btn-check" name="order_type" id="order_dine_in" value="dine_in" checked onchange="toggleStoreOrderType()">
                                <label class="btn btn-sm btn-outline-primary flex-fill py-2" for="order_dine_in">
                                    <i class="fas fa-chair me-1"></i>Dine-in (At Table)
                                </label>

                                <input type="radio" class="btn-check" name="order_type" id="order_takeaway" value="takeaway" onchange="toggleStoreOrderType()">
                                <label class="btn btn-sm btn-outline-primary flex-fill py-2" for="order_takeaway">
                                    <i class="fas fa-shopping-bag me-1"></i>Takeaway (For Home)
                                </label>
                            </div>
                        </div>

                        <!-- Table select -->
                        <div class="mb-3" id="tableSelectContainer">
                            <label for="orderTable" class="form-label">Dining Table Number</label>
                            <select id="orderTable" class="form-select">
                                <option value="">Select Table</option>
                                <!-- Loaded dynamic -->
                            </select>
                            <div class="form-text small text-muted">Select dining table number if you are seated inside the cafe.</div>
                        </div>

                        <!-- Basket Scroll List -->
                        <div class="cart-items-list mb-3" id="basketList">
                            <div class="text-center py-4 text-secondary">
                                <i class="fas fa-shopping-basket fa-2x mb-2 text-muted"></i>
                                <p class="small">Basket is empty.</p>
                            </div>
                        </div>

                        <!-- Computations -->
                        <div class="border-top pt-3">
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-secondary small">Subtotal</span>
                                <span class="fw-bold" id="basketSubtotal">₹ 0.00</span>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-secondary small">GST (<span id="storeTaxPercent">5</span>%)</span>
                                <span class="fw-bold" id="basketTax">₹ 0.00</span>
                            </div>
                            <hr class="my-2">
                            <div class="d-flex justify-content-between mb-3">
                                <span class="fw-bold">Grand Total</span>
                                <span class="fw-bold text-primary fs-5" id="basketGrandTotal">₹ 0.00</span>
                            </div>

                            <!-- Payment Choice -->
                            <div class="mb-3">
                                <label class="form-label small d-block mb-2">Billing Resolution</label>
                                <div class="d-flex gap-2">
                                    <input type="radio" class="btn-check" name="payment_method" id="pay_counter" value="cash" checked>
                                    <label class="btn btn-sm btn-outline-secondary flex-fill py-2" for="pay_counter">
                                        <i class="fas fa-wallet me-1"></i>Pay Counter
                                    </label>

                                    <input type="radio" class="btn-check" name="payment_method" id="pay_online" value="razorpay">
                                    <label class="btn btn-sm btn-outline-secondary flex-fill py-2" for="pay_online">
                                        <i class="fab fa-cc-amazon-pay me-1"></i>Pay Online
                                    </label>
                                </div>
                            </div>

                            <!-- CSRF Field -->
                            <input type="hidden" id="storeCsrf" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">

                            <button type="button" class="btn btn-primary w-100 py-3 fw-bold" onclick="placeStoreOrder()">
                                <i class="fas fa-check-double me-2"></i> CONFIRM & ORDER
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Razorpay Checkout Integration -->
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>

    <!-- Core Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="<?php echo BASE_URL; ?>/assets/js/main.js"></script>

    <!-- Storefront Client Logic Script -->
    <script>
    let storefrontMenu = [];
    let storefrontTables = [];
    let basket = [];
    let taxPercentage = 5.00;
    let selectedCategory = 'all';

    $(document).ready(function () {
        loadStorefront();

        // Search action
        document.getElementById("storeSearch").addEventListener("input", filterStoreMenu);
    });

    function loadStorefront() {
        showSpinner();
        fetch('process.php?action=storefront_data', {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(data => {
            hideSpinner();
            if (data.success) {
                storefrontMenu = data.data.menu;
                storefrontTables = data.data.tables;
                taxPercentage = parseFloat(data.data.gst_percentage);

                document.getElementById("storeTaxPercent").textContent = taxPercentage;

                renderStoreMenu(storefrontMenu);
                renderTablesDropdown(storefrontTables);
                toggleStoreOrderType();
            } else {
                Swal.fire('Error', data.message, 'error');
            }
        })
        .catch(() => {
            hideSpinner();
            Swal.fire('Error', 'Failed to load menu items catalog.', 'error');
        });
    }

    function renderStoreMenu(items) {
        const grid = document.getElementById("menuStoreGrid");
        grid.innerHTML = "";

        if (items.length === 0) {
            grid.innerHTML = `<div class="col-12 text-center py-5 text-secondary">
                <i class="fas fa-search fa-3x mb-3 text-muted"></i>
                <h5>No Items Available</h5>
            </div>`;
            return;
        }

        items.forEach(item => {
            const image = item.image_url ? `../${item.image_url}` : 'https://placehold.co/240x140?text=Coffee';
            const desc = item.description ? escapeHtml(item.description) : 'Delicious organic cafe fresh recipe.';
            
            grid.innerHTML += `
                <div class="col">
                    <div class="card menu-card h-100 shadow-sm">
                        <img src="${image}" class="menu-card-img" alt="${escapeHtml(item.name)}">
                        <div class="card-body d-flex flex-column justify-content-between p-3">
                            <div>
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <h6 class="fw-bold mb-0 text-dark" style="font-size: 0.95rem;">${escapeHtml(item.name)}</h6>
                                    <span class="badge bg-secondary small">${escapeHtml(item.category)}</span>
                                </div>
                                <p class="text-secondary small text-truncate-2 mb-3" style="font-size: 0.825rem; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; height: 36px;">${desc}</p>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-bold text-primary">₹ ${parseFloat(item.price).toFixed(2)}</span>
                                <button type="button" class="btn btn-sm btn-outline-primary px-3 rounded-pill" onclick="addToBasket(${item.id})">
                                    <i class="fas fa-plus me-1"></i>Add
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        });
    }

    function renderTablesDropdown(tables) {
        const sel = document.getElementById("orderTable");
        sel.innerHTML = '<option value="">Select Table</option>';
        tables.forEach(t => {
            sel.innerHTML += `<option value="${t.id}">Table ${escapeHtml(t.table_number)} (Seats ${t.capacity})</option>`;
        });
    }

    function toggleStoreOrderType() {
        let orderType = 'dine_in';
        const typeRadios = document.getElementsByName("order_type");
        for (let i = 0; i < typeRadios.length; i++) {
            if (typeRadios[i].checked) {
                orderType = typeRadios[i].value;
                break;
            }
        }
        const tableSelect = document.getElementById("orderTable");
        const tableContainer = document.getElementById("tableSelectContainer");
        if (orderType === 'takeaway') {
            tableSelect.value = "";
            tableSelect.disabled = true;
            if (tableContainer) tableContainer.style.display = "none";
        } else {
            tableSelect.disabled = false;
            if (tableContainer) tableContainer.style.display = "block";
        }
    }

    function filterByStoreCat(category) {
        selectedCategory = category;
        const btns = document.querySelectorAll("#storeCategories button");
        btns.forEach(btn => {
            if (btn.textContent.trim() === category || (category === 'all' && btn.textContent.trim() === 'All Options')) {
                btn.className = "btn btn-sm btn-primary active";
            } else {
                btn.className = "btn btn-sm btn-outline-primary";
            }
        });
        filterStoreMenu();
    }

    function filterStoreMenu() {
        const search = document.getElementById("storeSearch").value.toLowerCase();
        const filtered = storefrontMenu.filter(item => {
            const matchesSearch = item.name.toLowerCase().includes(search);
            const matchesCategory = selectedCategory === 'all' || item.category === selectedCategory;
            return matchesSearch && matchesCategory;
        });
        renderStoreMenu(filtered);
    }

    // BASKET ACTIONS
    function addToBasket(id) {
        const menuItem = storefrontMenu.find(item => item.id === id);
        if (!menuItem) return;

        const existing = basket.find(item => item.id === id);
        if (existing) {
            existing.quantity += 1;
        } else {
            basket.push({
                id: menuItem.id,
                name: menuItem.name,
                price: parseFloat(menuItem.price),
                quantity: 1,
                notes: ''
            });
        }
        renderBasket();
    }

    function updateBasketQty(id, change) {
        const item = basket.find(item => item.id === id);
        if (!item) return;

        item.quantity += change;
        if (item.quantity <= 0) {
            basket = basket.filter(i => i.id !== id);
        }
        renderBasket();
    }

    function updateBasketNotes(id, val) {
        const item = basket.find(item => item.id === id);
        if (item) item.notes = val;
    }

    function renderBasket() {
        const list = document.getElementById("basketList");
        const count = document.getElementById("basketCount");
        list.innerHTML = "";
        count.textContent = basket.reduce((acc, item) => acc + item.quantity, 0);

        if (basket.length === 0) {
            list.innerHTML = `<div class="text-center py-4 text-secondary">
                <i class="fas fa-shopping-basket fa-2x mb-2 text-muted"></i>
                <p class="small">Basket is empty.</p>
            </div>`;
            calculateBasketTotals();
            return;
        }

        basket.forEach(item => {
            list.innerHTML += `
                <div class="cart-item">
                    <div style="flex: 1; min-width: 0;" class="pe-2">
                        <div class="fw-bold text-truncate small" style="color: var(--text-primary); font-size: 0.85rem;">${escapeHtml(item.name)}</div>
                        <span class="text-secondary small" style="font-size: 0.75rem;">₹ ${item.price.toFixed(2)}</span>
                        <input type="text" class="form-control form-control-sm mt-1 py-1 px-2" style="font-size: 0.7rem; height: 26px;" placeholder="Ice / sugar instructions..." value="${escapeHtml(item.notes)}" onchange="updateBasketNotes(${item.id}, this.value)">
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <button class="btn btn-sm btn-link p-0 text-secondary fw-bold text-decoration-none" onclick="updateBasketQty(${item.id}, -1)">-</button>
                        <span class="small fw-bold px-1" style="color: var(--text-primary);">${item.quantity}</span>
                        <button class="btn btn-sm btn-link p-0 text-secondary fw-bold text-decoration-none" onclick="updateBasketQty(${item.id}, 1)">+</button>
                    </div>
                    <div class="fw-bold ps-3 small" style="min-width: 70px; text-align: right; color: var(--primary-color);">
                        ₹ ${(item.price * item.quantity).toFixed(2)}
                    </div>
                </div>
            `;
        });

        calculateBasketTotals();
    }

    function calculateBasketTotals() {
        let subtotal = 0;
        basket.forEach(i => subtotal += i.price * i.quantity);
        let tax = subtotal * (taxPercentage / 100);
        let grand = subtotal + tax;

        document.getElementById("basketSubtotal").textContent = '₹ ' + subtotal.toFixed(2);
        document.getElementById("basketTax").textContent = '₹ ' + tax.toFixed(2);
        document.getElementById("basketGrandTotal").textContent = '₹ ' + grand.toFixed(2);
    }

    // ORDER SUBMISSION
    function placeStoreOrder() {
        if (basket.length === 0) {
            Swal.fire('Empty Basket', 'Please choose menu items to order.', 'warning');
            return;
        }

        let orderType = 'dine_in';
        const typeRadios = document.getElementsByName("order_type");
        for (let i = 0; i < typeRadios.length; i++) {
            if (typeRadios[i].checked) {
                orderType = typeRadios[i].value;
                break;
            }
        }

        const tableId = document.getElementById("orderTable").value;
        const csrfToken = document.getElementById("storeCsrf").value;

        if (orderType === 'dine_in' && !tableId) {
            Swal.fire('Table Required', 'Please select a dining table for Dine-in orders.', 'warning');
            return;
        }
        
        let paymentMethod = 'cash';
        const pays = document.getElementsByName("payment_method");
        for (let i = 0; i < pays.length; i++) {
            if (pays[i].checked) {
                paymentMethod = pays[i].value;
                break;
            }
        }

        const formData = new FormData();
        formData.append('table_id', tableId);
        formData.append('order_type', orderType);
        formData.append('payment_method', paymentMethod);
        formData.append('cart', JSON.stringify(basket));
        formData.append('csrf_token', csrfToken);

        showSpinner();
        fetch('process.php?action=create_order', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(data => {
            hideSpinner();
            if (data.success) {
                basket = [];
                renderBasket();
                
                if (paymentMethod === 'cash') {
                    Swal.fire({
                        title: 'Order Placed!',
                        text: data.message,
                        icon: 'success',
                        confirmButtonText: 'Track Order'
                    }).then(() => {
                        window.location.href = 'orders.php';
                    });
                } else {
                    initiateRazorpayPayment(data.data);
                }
            } else {
                Swal.fire('Error', data.message, 'error');
            }
        })
        .catch(() => {
            hideSpinner();
            Swal.fire('Error', 'An error occurred during check out.', 'error');
        });
    }

    function initiateRazorpayPayment(orderData) {
        showSpinner();
        fetch(`../razorpay/create_order.php?order_id=${orderData.order_id}`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(data => {
            hideSpinner();
            if (data.success) {
                const options = {
                    key: data.data.razorpay_key,
                    amount: data.data.amount,
                    currency: "INR",
                    name: data.data.cafe_name,
                    description: `Order Self-Payment - ${orderData.order_number}`,
                    order_id: data.data.razorpay_order_id,
                    handler: function (response) {
                        verifyRazorpayPayment(response, orderData.order_id);
                    },
                    prefill: {
                        name: data.data.customer_name || "",
                        email: data.data.customer_email || "",
                        contact: data.data.customer_phone || ""
                    },
                    theme: { color: "#6366f1" },
                    modal: {
                        ondismiss: function () {
                            Swal.fire('Payment Pending', 'Checkout was closed. Settle payment at counter or try online on My Orders tracking page.', 'warning')
                            .then(() => {
                                window.location.href = 'orders.php';
                            });
                        }
                    }
                };
                const rzp = new Razorpay(options);
                rzp.open();
            } else {
                Swal.fire('Razorpay Unavailable', data.message + '. Settle payment at the counter.', 'warning')
                .then(() => {
                    window.location.href = 'orders.php';
                });
            }
        });
    }

    function verifyRazorpayPayment(response, orderId) {
        showSpinner();
        const formData = new FormData();
        formData.append('order_id', orderId);
        formData.append('razorpay_payment_id', response.razorpay_payment_id);
        formData.append('razorpay_order_id', response.razorpay_order_id);
        formData.append('razorpay_signature', response.razorpay_signature);
        formData.append('csrf_token', document.getElementById("storeCsrf").value);

        fetch('../razorpay/verify.php', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(data => {
            hideSpinner();
            if (data.success) {
                Swal.fire({
                    title: 'Payment Successful!',
                    text: data.message,
                    icon: 'success',
                    confirmButtonText: 'Track Order'
                }).then(() => {
                    window.location.href = 'orders.php';
                });
            } else {
                Swal.fire('Verification Failed', data.message, 'error')
                .then(() => {
                    window.location.href = 'orders.php';
                });
            }
        });
    }

    function escapeHtml(text) {
        if (!text) return '';
        return text.toString()
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }
    </script>
</body>
</html>
