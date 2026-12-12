/**
 * POS Live calculations, Cart operations & Razorpay checkout handler
 */

let posMenu = [];
let posTables = [];
let posCustomers = [];
let cart = [];
let gstPercentage = 5.00;
let currentCategory = 'all';

$(document).ready(function () {
    initPOS();

    // Live search in menu
    document.getElementById("posSearch").addEventListener("input", filterPOSMenu);

    // Quick register customer form submission
    const qcForm = document.getElementById("quickCustomerForm");
    if (qcForm) {
        qcForm.addEventListener("submit", function (e) {
            e.preventDefault();
            if (!qcForm.checkValidity()) {
                qcForm.classList.add("was-validated");
                return;
            }

            const formData = new FormData(qcForm);
            showSpinner();

            fetch('../customers/process.php?action=save', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
                .then(res => res.json())
                .then(data => {
                    hideSpinner();
                    if (data.success) {
                        Swal.fire('Success', data.message, 'success');
                        $('#quickCustomerModal').modal('hide');
                        qcForm.reset();
                        qcForm.classList.remove("was-validated");

                        // Reload customer options
                        reloadCustomersList();
                    } else {
                        Swal.fire('Error', data.message, 'error');
                    }
                })
                .catch(() => {
                    hideSpinner();
                    Swal.fire('Error', 'Quick registration failed.', 'error');
                });
        });
    }
});

function initPOS() {
    showSpinner();
    fetch('process.php?action=pos_data', {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
        .then(res => res.json())
        .then(data => {
            hideSpinner();
            if (data.success) {
                posMenu = data.data.menu;
                posTables = data.data.tables;
                posCustomers = data.data.customers;
                gstPercentage = parseFloat(data.data.gst_percentage);

                document.getElementById("taxRatePercent").textContent = gstPercentage;

                renderPOSMenu(posMenu);
                renderTableDropdown(posTables);
                renderCustomerDropdown(posCustomers);
                toggleOrderType();
            } else {
                Swal.fire('Error', data.message, 'error');
            }
        })
        .catch(() => {
            hideSpinner();
            Swal.fire('Error', 'Could not fetch POS configuration details.', 'error');
        });
}

function reloadCustomersList() {
    fetch('process.php?action=pos_data', {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                posCustomers = data.data.customers;
                renderCustomerDropdown(posCustomers);

                // Select the last added customer
                if (posCustomers.length > 0) {
                    // Find highest ID
                    let lastCustomer = posCustomers.reduce((max, c) => c.id > max.id ? c : max, posCustomers[0]);
                    document.getElementById("posCustomer").value = lastCustomer.id;
                }
            }
        });
}

function renderPOSMenu(items) {
    const grid = document.getElementById("posMenuGrid");
    grid.innerHTML = "";
    document.getElementById("menuCount").textContent = items.length;

    if (items.length === 0) {
        grid.innerHTML = `<div class="col-12 text-center py-5 text-secondary">
            <i class="fas fa-search fa-3x mb-3 text-muted"></i>
            <h5>No matching items</h5>
        </div>`;
        return;
    }

    items.forEach(item => {
        const image = item.image_url ? `../${item.image_url}` : 'https://placehold.co/180x110?text=Coffee';

        grid.innerHTML += `
            <div class="pos-card shadow-sm" onclick="addToCart(${item.id})">
                <img src="${image}" class="pos-card-img" alt="${escapeHtml(item.name)}">
                <div class="pos-card-body">
                    <div class="pos-card-title">${escapeHtml(item.name)}</div>
                    <div class="pos-card-price">₹ ${parseFloat(item.price).toFixed(2)}</div>
                </div>
            </div>
        `;
    });
}

function renderTableDropdown(tables) {
    const sel = document.getElementById("posTable");
    sel.innerHTML = '<option value="">Select Table</option>';
    tables.forEach(t => {
        const statusText = t.status !== 'available' ? ` (${t.status})` : '';
        const disabled = t.status === 'occupied' ? 'disabled' : '';
        sel.innerHTML += `<option value="${t.id}" ${disabled}>${escapeHtml(t.table_number)}${statusText}</option>`;
    });
}

function toggleOrderType() {
    let orderType = 'dine_in';
    const typeRadios = document.getElementsByName("order_type");
    for (let i = 0; i < typeRadios.length; i++) {
        if (typeRadios[i].checked) {
            orderType = typeRadios[i].value;
            break;
        }
    }
    const tableSelect = document.getElementById("posTable");
    if (orderType === 'takeaway') {
        tableSelect.value = "";
        tableSelect.disabled = true;
    } else {
        tableSelect.disabled = false;
    }
}

function renderCustomerDropdown(customers) {
    const sel = document.getElementById("posCustomer");
    sel.innerHTML = '<option value="">Walk-in Customer</option>';
    customers.forEach(c => {
        sel.innerHTML += `<option value="${c.id}">${escapeHtml(c.name)} (${escapeHtml(c.phone)})</option>`;
    });
}

function filterByCategory(category) {
    currentCategory = category;

    // Toggle active classes on buttons
    const btns = document.querySelectorAll("#categoriesBar button");
    btns.forEach(btn => {
        if (btn.textContent.trim() === category || (category === 'all' && btn.textContent.trim() === 'All')) {
            btn.className = "btn btn-sm btn-primary active";
        } else {
            btn.className = "btn btn-sm btn-outline-primary";
        }
    });

    filterPOSMenu();
}

function filterPOSMenu() {
    const search = document.getElementById("posSearch").value.toLowerCase();

    const filtered = posMenu.filter(item => {
        const matchesSearch = item.name.toLowerCase().includes(search);
        const matchesCategory = currentCategory === 'all' || item.category === currentCategory;
        return matchesSearch && matchesCategory;
    });

    renderPOSMenu(filtered);
}

// CART OPERATIONS
function addToCart(id) {
    const menuItem = posMenu.find(item => item.id === id);
    if (!menuItem) return;

    const existingCartItem = cart.find(item => item.id === id);
    if (existingCartItem) {
        existingCartItem.quantity += 1;
    } else {
        cart.push({
            id: menuItem.id,
            name: menuItem.name,
            price: parseFloat(menuItem.price),
            quantity: 1,
            notes: ''
        });
    }

    renderCart();
}

function updateCartQty(id, change) {
    const cartItem = cart.find(item => item.id === id);
    if (!cartItem) return;

    cartItem.quantity += change;
    if (cartItem.quantity <= 0) {
        // remove item
        cart = cart.filter(item => item.id !== id);
    }

    renderCart();
}

function updateCartItemNotes(id, notes) {
    const cartItem = cart.find(item => item.id === id);
    if (cartItem) {
        cartItem.notes = notes;
    }
}

function clearCart() {
    cart = [];
    renderCart();
}

function renderCart() {
    const list = document.getElementById("cartList");
    list.innerHTML = "";

    if (cart.length === 0) {
        list.innerHTML = `<div class="text-center py-5 text-secondary">
            <i class="fas fa-shopping-basket fa-3x mb-3 text-muted"></i>
            <p>Cart is empty. Click menu items to add.</p>
        </div>`;
        calculateTotals();
        return;
    }

    cart.forEach(item => {
        list.innerHTML += `
            <div class="cart-item">
                <div style="flex: 1; min-width: 0;" class="pe-2">
                    <div class="fw-bold text-truncate" style="font-size: 0.9rem;">${escapeHtml(item.name)}</div>
                    <span class="text-secondary small">₹ ${item.price.toFixed(2)} each</span>
                    <input type="text" class="form-control form-control-sm mt-1 py-0 px-2" style="font-size: 0.75rem; height: 22px;" placeholder="Add notes (ice, sugar level)..." value="${escapeHtml(item.notes)}" onchange="updateCartItemNotes(${item.id}, this.value)">
                </div>
                <div class="d-flex align-items-center gap-1">
                    <button class="btn btn-sm btn-outline-secondary py-0 px-2 border-0" onclick="updateCartQty(${item.id}, -1)">-</button>
                    <span class="fw-bold px-1" style="font-size: 0.95rem; min-width: 20px; text-align: center;">${item.quantity}</span>
                    <button class="btn btn-sm btn-outline-secondary py-0 px-2 border-0" onclick="updateCartQty(${item.id}, 1)">+</button>
                </div>
                <div class="fw-bold text-primary ps-3" style="font-size: 0.95rem; min-width: 75px; text-align: right;">
                    ₹ ${(item.price * item.quantity).toFixed(2)}
                </div>
            </div>
        `;
    });

    calculateTotals();
}

function calculateTotals() {
    let subtotal = 0;
    cart.forEach(item => {
        subtotal += item.price * item.quantity;
    });

    let discount = parseFloat(document.getElementById("cartDiscount").value) || 0;
    if (discount < 0) {
        discount = 0;
        document.getElementById("cartDiscount").value = "0.00";
    }
    if (discount > subtotal) {
        discount = subtotal;
        document.getElementById("cartDiscount").value = subtotal.toFixed(2);
    }

    let taxableAmount = subtotal - discount;
    let gst = taxableAmount * (gstPercentage / 100);
    let grandTotal = taxableAmount + gst;

    document.getElementById("cartSubtotal").textContent = '₹ ' + subtotal.toFixed(2);
    document.getElementById("cartTax").textContent = '₹ ' + gst.toFixed(2);
    document.getElementById("cartGrandTotal").textContent = '₹ ' + grandTotal.toFixed(2);
}

// PLACE ORDER HANDLER
function placeOrder() {
    if (cart.length === 0) {
        Swal.fire('Empty Cart', 'Please add items to place an order.', 'warning');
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

    const customerId = document.getElementById("posCustomer").value;
    const tableId = document.getElementById("posTable").value;
    const discount = parseFloat(document.getElementById("cartDiscount").value) || 0;

    if (orderType === 'dine_in' && !tableId) {
        Swal.fire('Table Required', 'Please select a dining table for Dine-in orders.', 'warning');
        return;
    }

    // get checked payment method
    let paymentMethod = 'cash';
    const payRadios = document.getElementsByName("payment_method");
    for (let i = 0; i < payRadios.length; i++) {
        if (payRadios[i].checked) {
            paymentMethod = payRadios[i].value;
            break;
        }
    }

    const csrfToken = getCsrfToken();
    const formData = new FormData();
    formData.append('customer_id', customerId);
    formData.append('table_id', tableId);
    formData.append('order_type', orderType);
    formData.append('payment_method', paymentMethod);
    formData.append('discount_amount', discount);
    formData.append('cart', JSON.stringify(cart));
    formData.append('csrf_token', csrfToken);

    showSpinner();
    fetch('process.php?action=create', {
        method: 'POST',
        body: formData,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
        .then(res => res.json())
        .then(data => {
            hideSpinner();
            if (data.success) {
                if (paymentMethod !== 'razorpay') {
                    Swal.fire({
                        title: 'Success!',
                        text: data.message,
                        icon: 'success',
                        confirmButtonText: 'View Invoice'
                    }).then(() => {
                        window.location.href = `../billing/invoice.php?id=${data.data.order_id}`;
                    });
                } else {
                    // Trigger Razorpay Checkout flow
                    initiateRazorpayPayment(data.data);
                }
            } else {
                Swal.fire('Error', data.message, 'error');
            }
        })
        .catch(() => {
            hideSpinner();
            Swal.fire('Error', 'An error occurred while creating order.', 'error');
        });
}

// RAZORPAY INTEGRATION
function initiateRazorpayPayment(orderData) {
    showSpinner();
    // Step 1: Request keys and create a Razorpay Order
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
                    description: `Bill Payment - ${orderData.order_number}`,
                    order_id: data.data.razorpay_order_id,
                    handler: function (response) {
                        // Send signature and response to verify
                        verifyRazorpayPayment(response, orderData.order_id);
                    },
                    prefill: {
                        name: data.data.customer_name || "Walk-in Customer",
                        email: data.data.customer_email || "customer@example.com",
                        contact: data.data.customer_phone || ""
                    },
                    theme: {
                        color: "#6366f1"
                    },
                    modal: {
                        ondismiss: function () {
                            Swal.fire('Payment Cancelled', 'The payment checkout was cancelled. You can complete the payment in invoice dashboard.', 'warning')
                                .then(() => {
                                    window.location.href = `../billing/invoice.php?id=${orderData.order_id}`;
                                });
                        }
                    }
                };

                const rzp = new Razorpay(options);
                rzp.on('payment.failed', function (response) {
                    // Log failed payment asynchronously
                    saveFailedPayment(response, orderData.order_id);
                });
                rzp.open();
            } else {
                Swal.fire('Razorpay Config Missing', data.message + ' Storing order in pending state.', 'warning')
                    .then(() => {
                        window.location.href = `../billing/invoice.php?id=${orderData.order_id}`;
                    });
            }
        })
        .catch(() => {
            hideSpinner();
            Swal.fire('Error', 'Razorpay Order Initialization failed.', 'error');
        });
}

function verifyRazorpayPayment(response, orderId) {
    showSpinner();
    const formData = new FormData();
    formData.append('order_id', orderId);
    formData.append('razorpay_payment_id', response.razorpay_payment_id);
    formData.append('razorpay_order_id', response.razorpay_order_id);
    formData.append('razorpay_signature', response.razorpay_signature);
    formData.append('csrf_token', getCsrfToken());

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
                    confirmButtonText: 'View Invoice'
                }).then(() => {
                    window.location.href = `../billing/invoice.php?id=${orderId}`;
                });
            } else {
                Swal.fire('Verification Error', data.message, 'error')
                    .then(() => {
                        window.location.href = `../billing/invoice.php?id=${orderId}`;
                    });
            }
        })
        .catch(() => {
            hideSpinner();
            Swal.fire('Error', 'Signature Verification call failed.', 'error');
        });
}

function saveFailedPayment(response, orderId) {
    const formData = new FormData();
    formData.append('order_id', orderId);
    formData.append('error_description', response.error.description);
    formData.append('error_source', response.error.source);
    formData.append('error_step', response.error.step);
    formData.append('error_reason', response.error.reason);
    formData.append('error_payment_id', response.error.metadata.payment_id);

    fetch('../razorpay/verify.php?action=failed', {
        method: 'POST',
        body: formData,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    });
}

function escapeHtml(text) {
    if (text === null || text === undefined) return '';
    return text.toString()
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}
