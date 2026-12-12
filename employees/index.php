<?php
/**
 * Employee Management UI View (Admin only)
 */

require_once dirname(__DIR__) . '/includes/config/config.php';
require_once dirname(__DIR__) . '/includes/helpers/utils.php';
require_once dirname(__DIR__) . '/includes/auth/Auth.php';
require_once dirname(__DIR__) . '/includes/middleware/AuthMiddleware.php';

$authMiddleware = new AuthMiddleware();
$authMiddleware->requireAdmin(); // STRICT REDIRECT TO 403 IF NOT ADMIN

$pageTitle = "Employee Management";
include dirname(__DIR__) . '/includes/layouts/header.php';
?>

<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-0 text-dark">Staff Directory</h4>
            <p class="text-secondary small">Manage cafe employees, set salaries, and create system login profiles.</p>
        </div>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#employeeModal" onclick="resetForm()">
            <i class="fas fa-plus me-2"></i> Register Employee
        </button>
    </div>

    <!-- Search Toolbar -->
    <div class="card mb-4 shadow-sm">
        <div class="card-body py-3">
            <div class="row g-3 align-items-center">
                <div class="col-md-5">
                    <div class="input-group">
                        <span class="input-group-text bg-transparent border-end-0"><i class="fas fa-search text-muted"></i></span>
                        <input type="text" id="empSearch" class="form-control border-start-0" placeholder="Search staff name, email, or role...">
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Employees Directory Table -->
    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="employeeTable">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Role</th>
                            <th>Salary</th>
                            <th>Contact</th>
                            <th>Joining Date</th>
                            <th>Linked Login</th>
                            <th>Status</th>
                            <th style="width: 130px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="employeeList">
                        <!-- Loaded dynamically -->
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add/Edit Employee Modal -->
<div class="modal fade" id="employeeModal" tabindex="-1" aria-labelledby="employeeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form id="employeeForm" class="needs-validation" novalidate>
                <div class="modal-header bg-primary text-white border-0 py-3">
                    <h5 class="modal-title" id="employeeModalLabel">Register Employee</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <input type="hidden" id="empId" name="id" value="0">
                    <?php echo csrf_field(); ?>

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label for="name" class="form-label">Full Name</label>
                            <input type="text" class="form-control" id="name" name="name" required placeholder="Alice Green">
                            <div class="invalid-feedback">Please enter the employee's name.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="role" class="form-label">Role</label>
                            <input type="text" class="form-control" id="role" name="role" required placeholder="e.g. Barista / Manager">
                            <div class="invalid-feedback">Please specify employee role.</div>
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label for="salary" class="form-label">Salary (Monthly INR)</label>
                            <input type="number" step="0.01" min="0" class="form-control" id="salary" name="salary" required placeholder="0.00">
                            <div class="invalid-feedback">Please enter a valid salary.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="joining_date" class="form-label">Joining Date</label>
                            <input type="date" class="form-control" id="joining_date" name="joining_date" required value="<?php echo date('Y-m-d'); ?>">
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label for="phone" class="form-label">Phone Number</label>
                            <input type="tel" class="form-control" id="phone" name="phone" required pattern="[6-9][0-9]{9}" placeholder="e.g. 9876543210">
                            <div class="invalid-feedback">Please enter a valid 10-digit mobile number.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label">Email Address</label>
                            <input type="email" class="form-control" id="email" name="email" required placeholder="e.g. staff@cafe.com">
                            <div class="invalid-feedback">Please enter a valid email address.</div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="status" class="form-label">Employment Status</label>
                        <select class="form-select" id="status" name="status">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>

                    <!-- Option to create user login credentials (only visible during registration) -->
                    <div id="loginCredentialsSection">
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" id="createAccount" name="create_account" onchange="toggleCredentialsBlock()">
                            <label class="form-check-label" for="createAccount"><strong>Enable Cafe Login Account</strong></label>
                        </div>

                        <div id="credentialsBlock" class="p-3 bg-light border rounded mb-3 d-none">
                            <div class="mb-3">
                                <label for="username" class="form-label">Username</label>
                                <input type="text" class="form-control bg-white" id="username" name="username" placeholder="Username (no spaces)">
                            </div>
                            <div class="mb-3">
                                <label for="password" class="form-label">Password</label>
                                <input type="password" class="form-control bg-white" id="password" name="password" placeholder="Password">
                            </div>
                            <div>
                                <label for="user_role" class="form-label">System Role Type</label>
                                <select class="form-select bg-white" id="user_role" name="user_role">
                                    <option value="staff" selected>Staff User</option>
                                    <option value="admin">Administrator User</option>
                                </select>
                            </div>
                        </div>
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

<script>
document.addEventListener("DOMContentLoaded", function () {
    loadEmployees();

    // Attach Search query
    document.getElementById("empSearch").addEventListener("input", filterEmployees);

    // Submit Employee Form
    const empForm = document.getElementById("employeeForm");
    empForm.addEventListener("submit", function (e) {
        e.preventDefault();
        if (!empForm.checkValidity()) {
            empForm.classList.add("was-validated");
            return;
        }

        const formData = new FormData(empForm);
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
                $('#employeeModal').modal('hide');
                loadEmployees();
            } else {
                Swal.fire('Error', data.message, 'error');
            }
        })
        .catch(() => {
            hideSpinner();
            Swal.fire('Error', 'Submission failed.', 'error');
        });
    });
});

let employeesList = [];

function loadEmployees() {
    showSpinner();
    fetch('process.php?action=list', {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(res => res.json())
    .then(data => {
        hideSpinner();
        if (data.success) {
            employeesList = data.data;
            renderEmployees(employeesList);
        } else {
            Swal.fire('Error', data.message, 'error');
        }
    })
    .catch(() => {
        hideSpinner();
        Swal.fire('Error', 'Failed to retrieve directory.', 'error');
    });
}

function renderEmployees(items) {
    const list = document.getElementById("employeeList");
    list.innerHTML = "";

    if (items.length === 0) {
        list.innerHTML = `<tr><td colspan="8" class="text-center py-5 text-secondary">
            <i class="fas fa-user-tie fa-3x mb-3 text-muted"></i>
            <h5>No Staff Registered</h5>
        </td></tr>`;
        return;
    }

    items.forEach(e => {
        const loginAccount = e.linked_username 
            ? `<span class="badge bg-secondary font-monospace">${escapeHtml(e.linked_username)}</span>` 
            : '<span class="text-muted small">None</span>';
        const salaryFormatted = '₹ ' + parseFloat(e.salary).toFixed(2);
        const statusBadge = e.status === 'active' 
            ? '<span class="badge bg-success">Active</span>' 
            : '<span class="badge bg-danger">Inactive</span>';

        list.innerHTML += `
            <tr>
                <td class="fw-bold">${escapeHtml(e.name)}</td>
                <td>${escapeHtml(e.role)}</td>
                <td class="fw-bold text-primary">${salaryFormatted}</td>
                <td>
                    <div class="small">${escapeHtml(e.phone)}</div>
                    <div class="small text-secondary">${escapeHtml(e.email)}</div>
                </td>
                <td>${e.joining_date}</td>
                <td>${loginAccount}</td>
                <td>${statusBadge}</td>
                <td>
                    <button class="btn btn-sm btn-outline-primary me-1" onclick="editEmployee(${e.id})" title="Edit Details">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-danger" onclick="deleteEmployee(${e.id})" title="Delete Profile">
                        <i class="fas fa-trash-alt"></i>
                    </button>
                </td>
            </tr>
        `;
    });
}

function filterEmployees() {
    const query = document.getElementById("empSearch").value.toLowerCase();
    const filtered = employeesList.filter(e => {
        return e.name.toLowerCase().includes(query) || e.email.toLowerCase().includes(query) || e.role.toLowerCase().includes(query);
    });
    renderEmployees(filtered);
}

function toggleCredentialsBlock() {
    const check = document.getElementById("createAccount");
    const block = document.getElementById("credentialsBlock");
    const uInput = document.getElementById("username");
    const pInput = document.getElementById("password");

    if (check.checked) {
        block.classList.remove("d-none");
        uInput.required = true;
        pInput.required = true;
    } else {
        block.classList.add("d-none");
        uInput.required = false;
        pInput.required = false;
    }
}

function resetForm() {
    const form = document.getElementById("employeeForm");
    form.reset();
    form.classList.remove("was-validated");
    document.getElementById("empId").value = "0";
    document.getElementById("employeeModalLabel").textContent = "Register Employee";
    document.getElementById("saveBtn").textContent = "Register";
    
    // Reset login account settings
    document.getElementById("loginCredentialsSection").classList.remove("d-none");
    document.getElementById("createAccount").checked = false;
    document.getElementById("credentialsBlock").classList.add("d-none");
    document.getElementById("username").required = false;
    document.getElementById("password").required = false;
}

function editEmployee(id) {
    showSpinner();
    fetch(`process.php?action=get&id=${id}`, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(res => res.json())
    .then(data => {
        hideSpinner();
        if (data.success) {
            resetForm();
            const e = data.data;
            document.getElementById("empId").value = e.id;
            document.getElementById("name").value = e.name;
            document.getElementById("role").value = e.role;
            document.getElementById("salary").value = e.salary;
            document.getElementById("joining_date").value = e.joining_date;
            document.getElementById("phone").value = e.phone;
            document.getElementById("email").value = e.email;
            document.getElementById("status").value = e.status;
            
            // Hide login account controls since accounts can't be registered from employee edit modal directly for security reasons (only display status sync)
            document.getElementById("loginCredentialsSection").classList.add("d-none");
            
            document.getElementById("employeeModalLabel").textContent = "Edit Employee Profile";
            document.getElementById("saveBtn").textContent = "Update Employee";
            
            $('#employeeModal').modal('show');
        } else {
            Swal.fire('Error', data.message, 'error');
        }
    })
    .catch(() => {
        hideSpinner();
        Swal.fire('Error', 'Could not retrieve employee details.', 'error');
    });
}

function deleteEmployee(id) {
    Swal.fire({
        title: 'Delete Employee?',
        text: "This deletes their directory details and their associated login account! This action cannot be undone.",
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
                    loadEmployees();
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            })
            .catch(() => {
                hideSpinner();
                Swal.fire('Error', 'Failed to delete employee profile.', 'error');
            });
        }
    });
}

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
