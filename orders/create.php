<?php
/**
 * POS (Point of Sale) Screen
 */

require_once dirname(__DIR__) . '/includes/config/config.php';
require_once dirname(__DIR__) . '/includes/helpers/utils.php';
require_once dirname(__DIR__) . '/includes/auth/Auth.php';
require_once dirname(__DIR__) . '/includes/middleware/AuthMiddleware.php';

$authMiddleware = new AuthMiddleware();
$authMiddleware->requireLogin();

$pageTitle = "POS Screen";
$extraJs = ['order.js'];

include dirname(__DIR__) . '/includes/layouts/header.php';
?>

<div class="container-fluid px-0">
    <!-- POS Container Grid -->
    <div class="row g-4">
        <!-- Menu grid column -->
        <div class="col-lg-7 col-xl-8">
            <div class="card shadow-sm h-100 mb-0">
                <div class="card-header bg-transparent d-flex flex-wrap align-items-center justify-content-between gap-3 border-bottom-0 py-3">
                    <div class="d-flex align-items-center gap-2">
                        <h5 class="mb-0 text-dark">Menu Catalog</h5>
                        <span class="badge bg-primary rounded-pill" id="menuCount">0</span>
                    </div>
                    
                    <!-- Search & Filter Category bar -->
                    <div class="d-flex align-items-center gap-2 w-100 w-sm-auto">
                        <div class="input-group">
                            <span class="input-group-text bg-transparent border-end-0"><i class="fas fa-search text-muted"></i></span>
                            <input type="text" id="posSearch" class="form-control border-start-0" placeholder="Search menu...">
                        </div>
                    </div>
                </div>

                <!-- Categories quick buttons -->
                <div class="px-4 pb-2">
                    <div class="d-flex gap-2 overflow-x-auto pb-2 scrollbar-none" id="categoriesBar">
                        <button type="button" class="btn btn-sm btn-primary active" onclick="filterByCategory('all')">All</button>
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="filterByCategory('Beverages')">Beverages</button>
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="filterByCategory('Desserts')">Desserts</button>
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="filterByCategory('Snacks')">Snacks</button>
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="filterByCategory('Main Course')">Main Course</button>
                    </div>
                </div>

                <!-- Food Grid -->
                <div class="card-body pt-2">
                    <div class="pos-menu-grid" id="posMenuGrid">
                        <!-- Loaded dynamically -->
                    </div>
                </div>
            </div>
        </div>

        <!-- Checkout / Cart side panel -->
        <div class="col-lg-5 col-xl-4">
            <div class="card shadow-sm h-100 mb-0">
                <div class="card-header bg-light py-3 border-bottom-0">
                    <h5 class="mb-0 text-dark d-flex align-items-center justify-content-between">
                        <span>Cart Details</span>
                        <button class="btn btn-sm btn-outline-danger" onclick="clearCart()"><i class="fas fa-trash me-1"></i>Clear</button>
                    </h5>
                </div>
                
                <div class="card-body d-flex flex-column" style="height: calc(100vh - 190px);">
                    <!-- Order Option Selection -->
                    <div class="mb-3">
                        <label class="form-label mb-2 d-block small fw-bold">Order Option</label>
                        <div class="d-flex gap-2">
                            <input type="radio" class="btn-check" name="order_type" id="order_dine_in" value="dine_in" checked autocomplete="off" onchange="toggleOrderType()">
                            <label class="btn btn-sm btn-outline-primary flex-fill py-2" for="order_dine_in">
                                <i class="fas fa-chair me-2"></i>Dine-in (At Table)
                            </label>

                            <input type="radio" class="btn-check" name="order_type" id="order_takeaway" value="takeaway" autocomplete="off" onchange="toggleOrderType()">
                            <label class="btn btn-sm btn-outline-primary flex-fill py-2" for="order_takeaway">
                                <i class="fas fa-shopping-bag me-2"></i>Takeaway (For Home)
                            </label>
                        </div>
                    </div>

                    <!-- Customer and Table selection -->
                    <div class="row g-2 mb-3">
                        <div class="col-7">
                            <label for="posCustomer" class="form-label mb-1">Customer</label>
                            <div class="input-group">
                                <select id="posCustomer" class="form-select select2-simple">
                                    <option value="">Walk-in Customer</option>
                                    <!-- Loaded dynamic -->
                                </select>
                                <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#quickCustomerModal" title="Quick Register Customer">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </div>
                        </div>
                        <div class="col-5">
                            <label for="posTable" class="form-label mb-1">Table</label>
                            <select id="posTable" class="form-select">
                                <option value="">Select Table</option>
                                <!-- Loaded dynamic -->
                            </select>
                        </div>
                    </div>

                    <!-- Cart Item scroll -->
                    <div class="cart-items-list flex-grow-1" id="cartList">
                        <div class="text-center py-5 text-secondary">
                            <i class="fas fa-shopping-basket fa-3x mb-3 text-muted"></i>
                            <p>Cart is empty. Click menu items to add.</p>
                        </div>
                    </div>

                    <!-- Checkout calculations & totals -->
                    <div class="pt-3 border-top">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-secondary">Subtotal</span>
                            <span class="fw-bold" id="cartSubtotal">₹ 0.00</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2 align-items-center">
                            <span class="text-secondary">Discount (INR)</span>
                            <input type="number" id="cartDiscount" class="form-control text-end py-1" style="width: 100px; height: 30px;" value="0.00" min="0" step="0.01" oninput="calculateTotals()">
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-secondary">GST (<span id="taxRatePercent">5</span>%)</span>
                            <span class="fw-bold" id="cartTax">₹ 0.00</span>
                        </div>
                        <hr class="my-2">
                        <div class="d-flex justify-content-between mb-3">
                            <span class="fw-bold fs-5">Grand Total</span>
                            <span class="fw-bold fs-5 text-primary" id="cartGrandTotal">₹ 0.00</span>
                        </div>

                        <!-- Payment Method selection -->
                        <div class="mb-3">
                            <label class="form-label d-block mb-2">Payment Method</label>
                            <div class="d-flex gap-2">
                                <input type="radio" class="btn-check" name="payment_method" id="pay_cash" value="cash" checked autocomplete="off">
                                <label class="btn btn-outline-secondary flex-fill py-2" for="pay_cash">
                                    <i class="fas fa-money-bill-wave me-2"></i>Cash
                                </label>

                                <input type="radio" class="btn-check" name="payment_method" id="pay_card" value="card" autocomplete="off">
                                <label class="btn btn-outline-secondary flex-fill py-2" for="pay_card">
                                    <i class="fas fa-credit-card me-2"></i>Card
                                </label>

                                <input type="radio" class="btn-check" name="payment_method" id="pay_razorpay" value="razorpay" autocomplete="off">
                                <label class="btn btn-outline-secondary flex-fill py-2" for="pay_razorpay">
                                    <i class="fab fa-cc-amazon-pay me-2"></i>Razorpay
                                </label>
                            </div>
                        </div>

                        <!-- Hidden security controls -->
                        <form id="hiddenForm" class="d-none">
                            <?php echo csrf_field(); ?>
                        </form>

                        <button type="button" class="btn btn-primary w-100 py-3 fw-bold" onclick="placeOrder()">
                            <i class="fas fa-check-double me-2"></i> PLACE ORDER
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Quick Customer Registration Modal -->
<div class="modal fade" id="quickCustomerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow">
            <form id="quickCustomerForm" class="needs-validation" novalidate>
                <div class="modal-header bg-primary text-white border-0 py-3">
                    <h5 class="modal-title">Quick Register</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3">
                    <?php echo csrf_field(); ?>
                    <div class="mb-3">
                        <label for="qc_name" class="form-label mb-1">Name</label>
                        <input type="text" class="form-control" id="qc_name" name="name" required placeholder="Full Name">
                    </div>
                    <div class="mb-2">
                        <label for="qc_phone" class="form-label mb-1">Phone</label>
                        <input type="tel" class="form-control" id="qc_phone" name="phone" required pattern="[6-9][0-9]{9}" placeholder="Phone number">
                    </div>
                </div>
                <div class="modal-footer border-0 p-3 pt-0">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary">Register</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Razorpay Script Checkout integration -->
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>

<?php include dirname(__DIR__) . '/includes/layouts/footer.php'; ?>
