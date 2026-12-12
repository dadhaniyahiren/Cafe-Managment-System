<?php
/**
 * Customer Management UI View
 */

require_once dirname(__DIR__) . '/includes/config/config.php';
require_once dirname(__DIR__) . '/includes/helpers/utils.php';
require_once dirname(__DIR__) . '/includes/auth/Auth.php';
require_once dirname(__DIR__) . '/includes/middleware/AuthMiddleware.php';

$authMiddleware = new AuthMiddleware();
$authMiddleware->requireLogin();

$auth = new Auth();
$isAdmin = $auth->isAdmin();
$pageTitle = "Customer Management";

include dirname(__DIR__) . '/includes/layouts/header.php';
?>

<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-0 text-dark">Customer Directory</h4>
            <p class="text-secondary small">Maintain customer loyalty details, addresses, and dining records.</p>
        </div>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#customerModal" onclick="resetForm()">
            <i class="fas fa-plus me-2"></i> Register Customer
        </button>
    </div>

    <!-- Search Toolbar -->
    <div class="card mb-4 shadow-sm">
        <div class="card-body py-3">
            <div class="row g-3 align-items-center">
                <div class="col-md-5">
                    <div class="input-group">
                        <span class="input-group-text bg-transparent border-end-0"><i class="fas fa-search text-muted"></i></span>
                        <input type="text" id="custSearch" class="form-control border-start-0" placeholder="Search customer name or phone...">
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Customers Grid/Table -->
    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="customerTable">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Phone</th>
                            <th>Email</th>
                            <th>Address</th>
                            <th>Member Since</th>
                            <th style="width: 160px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="customerList">
                        <!-- Populated by AJAX -->
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add/Edit Customer Modal -->
<div class="modal fade" id="customerModal" tabindex="-1" aria-labelledby="customerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form id="customerForm" class="needs-validation" novalidate>
                <div class="modal-header bg-primary text-white border-0 py-3">
                    <h5 class="modal-title" id="customerModalLabel">Register Customer</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <input type="hidden" id="custId" name="id" value="0">
                    <?php echo csrf_field(); ?>

                    <div class="mb-3">
                        <label for="name" class="form-label">Full Name</label>
                        <input type="text" class="form-control" id="name" name="name" required placeholder="e.g. John Doe">
                        <div class="invalid-feedback">Please enter the customer's name.</div>
                    </div>

                    <div class="mb-3">
                        <label for="phone" class="form-label">Phone Number</label>
                        <input type="tel" class="form-control" id="phone" name="phone" required pattern="[6-9][0-9]{9}" placeholder="e.g. 9876543210">
                        <div class="invalid-feedback">Please enter a valid 10-digit phone number.</div>
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label">Email Address</label>
                        <input type="email" class="form-control" id="email" name="email" placeholder="e.g. john@example.com">
                        <div class="invalid-feedback">Please enter a valid email address.</div>
                    </div>

                    <div class="mb-3">
                        <label for="address" class="form-label">Address</label>
                        <textarea class="form-control" id="address" name="address" rows="2" placeholder="Customer address..."></textarea>
                    </div>

                    <div class="mb-3">
                        <label for="member_since" class="form-label">Registration Date</label>
                        <input type="date" class="form-control" id="member_since" name="member_since" value="<?php echo date('Y-m-d'); ?>">
                    </div>
                </div>
                <div class="modal-footer border-0 p-4 pt-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="saveBtn">Register</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Customer History Modal -->
<div class="modal fade" id="historyModal" tabindex="-1" aria-labelledby="historyModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-secondary text-white border-0 py-3">
                <h5 class="modal-title" id="historyModalLabel" style="color: var(--text-primary);">Dining Metrics</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="text-center mb-4">
                    <div class="avatar bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 60px; height: 60px; font-size: 1.5rem; font-weight: 600;">
                        <span id="histInitial">C</span>
                    </div>
                    <h5 id="histName" class="mb-0">Customer Name</h5>
                    <p id="histPhone" class="text-secondary small">Phone Number</p>
                </div>

                <div class="row text-center g-3">
                    <div class="col-6">
                        <div class="p-3 border rounded" style="background-color: var(--bg-primary); border-color: var(--border-color);">
                            <h6 class="text-muted small mb-1">Total Orders</h6>
                            <span id="histOrders" class="fs-4 fw-bold text-primary">0</span>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 border rounded" style="background-color: var(--bg-primary); border-color: var(--border-color);">
                            <h6 class="text-muted small mb-1">Total Spent</h6>
                            <span id="histSpent" class="fs-4 fw-bold text-success">₹ 0.00</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-primary w-100" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function () {
    loadCustomers();

    // Attach Search Filter
    document.getElementById("custSearch").addEventListener("input", filterCustomers);

    // Submit Customer Form
    const customerForm = document.getElementById("customerForm");
    customerForm.addEventListener("submit", function (e) {
        e.preventDefault();
        if (!customerForm.checkValidity()) {
            customerForm.classList.add("was-validated");
            return;
        }

        const formData = new FormData(customerForm);
        showSpinner();
        
        fetch('process.php?action=save', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(data => {
            hideSpinner();
            if (data.success) {
                Swal.fire('Success', data.message, 'success');
                $('#customerModal').modal('hide');
                loadCustomers();
            } else {
                Swal.fire('Error', data.message, 'error');
            }
        })
        .catch(() => {
            hideSpinner();
            Swal.fire('Error', 'An error occurred during submission.', 'error');
        });
    });
});

let customersList = [];

function loadCustomers() {
    showSpinner();
    fetch('process.php?action=list', {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(res => res.json())
    .then(data => {
        hideSpinner();
        if (data.success) {
            customersList = data.data;
            renderCustomers(customersList);
        } else {
            Swal.fire('Error', data.message, 'error');
        }
    })
    .catch(() => {
        hideSpinner();
        Swal.fire('Error', 'Could not retrieve customers.', 'error');
    });
}

function renderCustomers(items) {
    const list = document.getElementById("customerList");
    list.innerHTML = "";

    if (items.length === 0) {
        list.innerHTML = `<tr><td colspan="6" class="text-center py-5 text-secondary">
            <i class="fas fa-users fa-3x mb-3 text-muted"></i>
            <h5>No Customers Found</h5>
            <p>Try searching for another name or phone number.</p>
        </td></tr>`;
        return;
    }

    items.forEach(c => {
        const address = c.address ? escapeHtml(c.address) : '<span class="text-muted">N/A</span>';
        const email = c.email ? escapeHtml(c.email) : '<span class="text-muted">N/A</span>';
        
        let deleteBtn = '';
        <?php if ($isAdmin): ?>
        deleteBtn = `
            <button class="btn btn-sm btn-outline-danger" onclick="deleteCustomer(${c.id})" title="Delete Profile">
                <i class="fas fa-trash-alt"></i>
            </button>
        `;
        <?php endif; ?>

        list.innerHTML += `
            <tr>
                <td class="fw-bold">${escapeHtml(c.name)}</td>
                <td>${escapeHtml(c.phone)}</td>
                <td>${email}</td>
                <td class="text-truncate" style="max-width: 200px;">${address}</td>
                <td>${c.member_since}</td>
                <td>
                    <button class="btn btn-sm btn-outline-info me-1" onclick="viewHistory(${c.id})" title="Dining Analytics">
                        <i class="fas fa-history"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-primary me-1" onclick="editCustomer(${c.id})" title="Edit Details">
                        <i class="fas fa-edit"></i>
                    </button>
                    ${deleteBtn}
                </td>
            </tr>
        `;
    });
}

function filterCustomers() {
    const query = document.getElementById("custSearch").value.toLowerCase();
    const filtered = customersList.filter(c => {
        return c.name.toLowerCase().includes(query) || c.phone.includes(query);
    });
    renderCustomers(filtered);
}

function resetForm() {
    const form = document.getElementById("customerForm");
    form.reset();
    form.classList.remove("was-validated");
    document.getElementById("custId").value = "0";
    document.getElementById("customerModalLabel").textContent = "Register Customer";
    document.getElementById("saveBtn").textContent = "Register";
}

function editCustomer(id) {
    showSpinner();
    fetch(`process.php?action=get&id=${id}`, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(res => res.json())
    .then(data => {
        hideSpinner();
        if (data.success) {
            resetForm();
            const c = data.data;
            document.getElementById("custId").value = c.id;
            document.getElementById("name").value = c.name;
            document.getElementById("phone").value = c.phone;
            document.getElementById("email").value = c.email || '';
            document.getElementById("address").value = c.address || '';
            document.getElementById("member_since").value = c.member_since;
            
            document.getElementById("customerModalLabel").textContent = "Edit Customer Details";
            document.getElementById("saveBtn").textContent = "Update Info";
            
            $('#customerModal').modal('show');
        } else {
            Swal.fire('Error', data.message, 'error');
        }
    })
    .catch(() => {
        hideSpinner();
        Swal.fire('Error', 'Could not load details.', 'error');
    });
}

function viewHistory(id) {
    showSpinner();
    fetch(`process.php?action=get&id=${id}`, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(res => res.json())
    .then(data => {
        hideSpinner();
        if (data.success) {
            const c = data.data;
            document.getElementById("histName").textContent = c.name;
            document.getElementById("histPhone").textContent = c.phone;
            document.getElementById("histInitial").textContent = c.name.charAt(0).toUpperCase();
            document.getElementById("histOrders").textContent = c.total_orders;
            document.getElementById("histSpent").textContent = '₹ ' + parseFloat(c.total_spent).toFixed(2);
            
            $('#historyModal').modal('show');
        } else {
            Swal.fire('Error', data.message, 'error');
        }
    })
    .catch(() => {
        hideSpinner();
        Swal.fire('Error', 'Could not load historical details.', 'error');
    });
}

<?php if ($isAdmin): ?>
function deleteCustomer(id) {
    Swal.fire({
        title: 'Are you sure?',
        text: "You want to delete this customer profile. This action cannot be undone!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Yes, delete!'
    }).then((result) => {
        if (result.isConfirmed) {
            showSpinner();
            const formData = new FormData();
            formData.append('id', id);
            formData.append('csrf_token', getCsrfToken());

            fetch('process.php?action=delete', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(res => res.json())
            .then(data => {
                hideSpinner();
                if (data.success) {
                    Swal.fire('Deleted!', data.message, 'success');
                    loadCustomers();
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            })
            .catch(() => {
                hideSpinner();
                Swal.fire('Error', 'An error occurred during deletion.', 'error');
            });
        }
    });
}
<?php endif; ?>

function escapeHtml(text) {
    return text
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}
</script>

<?php include dirname(__DIR__) . '/includes/layouts/footer.php'; ?>
