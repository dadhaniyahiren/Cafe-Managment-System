<?php
/**
 * Table grid layout view
 */

require_once dirname(__DIR__) . '/includes/config/config.php';
require_once dirname(__DIR__) . '/includes/helpers/utils.php';
require_once dirname(__DIR__) . '/includes/auth/Auth.php';
require_once dirname(__DIR__) . '/includes/middleware/AuthMiddleware.php';

$authMiddleware = new AuthMiddleware();
$authMiddleware->requireLogin();

$auth = new Auth();
$isAdmin = $auth->isAdmin();
$pageTitle = "Tables Arrangement";

include dirname(__DIR__) . '/includes/layouts/header.php';
?>

<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-0 text-dark">Floor Plan Arrangement</h4>
            <p class="text-secondary small">Track layout seats availability, reserve guest tables, and flag cleaning duties.</p>
        </div>
        <?php if ($isAdmin): ?>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#tableModal" onclick="resetForm()">
                <i class="fas fa-plus me-2"></i> Add Table
            </button>
        <?php endif; ?>
    </div>

    <!-- Status Tally Summary Cards -->
    <div class="row mb-4">
        <div class="col-xl-3 col-sm-6 mb-3 mb-xl-0">
            <div class="card bg-success text-white shadow-sm border-0">
                <div class="card-body py-3 d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="mb-1 text-uppercase small" style="opacity: 0.9;">Available</h6>
                        <span class="fs-4 fw-bold" id="availCount">0</span>
                    </div>
                    <i class="fas fa-check-circle fa-2x" style="opacity: 0.3;"></i>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6 mb-3 mb-xl-0">
            <div class="card bg-danger text-white shadow-sm border-0">
                <div class="card-body py-3 d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="mb-1 text-uppercase small" style="opacity: 0.9;">Occupied</h6>
                        <span class="fs-4 fw-bold" id="occupiedCount">0</span>
                    </div>
                    <i class="fas fa-hamburger fa-2x" style="opacity: 0.3;"></i>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6 mb-3 mb-xl-0">
            <div class="card bg-warning text-white shadow-sm border-0">
                <div class="card-body py-3 d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="mb-1 text-uppercase small" style="opacity: 0.9;">Reserved</h6>
                        <span class="fs-4 fw-bold" id="reservedCount">0</span>
                    </div>
                    <i class="fas fa-bookmark fa-2x" style="opacity: 0.3;"></i>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="card bg-info text-white shadow-sm border-0">
                <div class="card-body py-3 d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="mb-1 text-uppercase small" style="opacity: 0.9;">Cleaning</h6>
                        <span class="fs-4 fw-bold" id="cleaningCount">0</span>
                    </div>
                    <i class="fas fa-broom fa-2x" style="opacity: 0.3;"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Tables Grid Container -->
    <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-4" id="tablesContainer">
        <!-- Tables populated by AJAX -->
    </div>
</div>

<?php if ($isAdmin): ?>
<!-- Add/Edit Table Modal -->
<div class="modal fade" id="tableModal" tabindex="-1" aria-labelledby="tableModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow">
            <form id="tableForm" class="needs-validation" novalidate>
                <div class="modal-header bg-primary text-white border-0 py-3">
                    <h5 class="modal-title" id="tableModalLabel">Add Table</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <input type="hidden" id="tableId" name="id" value="0">
                    <?php echo csrf_field(); ?>

                    <div class="mb-3">
                        <label for="table_number" class="form-label">Table Number / Label</label>
                        <input type="text" class="form-control" id="table_number" name="table_number" required placeholder="e.g. T1">
                        <div class="invalid-feedback">Please enter a table number.</div>
                    </div>

                    <div class="mb-3">
                        <label for="capacity" class="form-label">Capacity (Seats)</label>
                        <input type="number" min="1" class="form-control" id="capacity" name="capacity" required value="2">
                        <div class="invalid-feedback">Seats must be at least 1.</div>
                    </div>

                    <div class="mb-3">
                        <label for="location" class="form-label">Location</label>
                        <select class="form-select" id="location" name="location" required>
                            <option value="Indoor" selected>Indoor</option>
                            <option value="Outdoor">Outdoor</option>
                            <option value="Rooftop">Rooftop</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="status" class="form-label">Initial Status</label>
                        <select class="form-select" id="status" name="status">
                            <option value="available">Available</option>
                            <option value="occupied">Occupied</option>
                            <option value="reserved">Reserved</option>
                            <option value="cleaning">Cleaning</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-0 p-4 pt-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="saveBtn">Save Table</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
document.addEventListener("DOMContentLoaded", function () {
    loadTables();

    <?php if ($isAdmin): ?>
    // Submit Table Form
    const tableForm = document.getElementById("tableForm");
    tableForm.addEventListener("submit", function (e) {
        e.preventDefault();
        if (!tableForm.checkValidity()) {
            tableForm.classList.add("was-validated");
            return;
        }

        const formData = new FormData(tableForm);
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
                $('#tableModal').modal('hide');
                loadTables();
            } else {
                Swal.fire('Error', data.message, 'error');
            }
        })
        .catch(() => {
            hideSpinner();
            Swal.fire('Error', 'An error occurred during submission.', 'error');
        });
    });
    <?php endif; ?>
});

function loadTables() {
    showSpinner();
    fetch('process.php?action=list', {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(res => res.json())
    .then(data => {
        hideSpinner();
        if (data.success) {
            renderTables(data.data);
            tallyStats(data.data);
        } else {
            Swal.fire('Error', data.message, 'error');
        }
    })
    .catch(() => {
        hideSpinner();
        Swal.fire('Error', 'Could not retrieve tables list.', 'error');
    });
}

function renderTables(tables) {
    const container = document.getElementById("tablesContainer");
    container.innerHTML = "";

    if (tables.length === 0) {
        container.innerHTML = `<div class="col-12 text-center py-5 text-secondary w-100">
            <i class="fas fa-chair fa-3x mb-3 text-muted"></i>
            <h5>No Tables Found</h5>
            <p>Tables must be added by administrators first.</p>
        </div>`;
        return;
    }

    tables.forEach(table => {
        let statusColor = 'available';
        if (table.status === 'occupied') statusColor = 'occupied';
        else if (table.status === 'reserved') statusColor = 'reserved';
        else if (table.status === 'cleaning') statusColor = 'cleaning';
        
        let adminActions = '';
        <?php if ($isAdmin): ?>
        adminActions = `
            <hr class="my-2">
            <div class="d-flex justify-content-between align-items-center">
                <button class="btn btn-sm text-primary py-0" onclick="editTable(${table.id})"><i class="fas fa-edit me-1"></i>Edit</button>
                <button class="btn btn-sm text-danger py-0" onclick="deleteTable(${table.id})"><i class="fas fa-trash-alt me-1"></i>Delete</button>
            </div>
        `;
        <?php endif; ?>

        container.innerHTML += `
            <div class="col">
                <div class="card table-card ${statusColor} h-100 mb-0 shadow-sm">
                    <div class="d-flex justify-content-between align-items-start">
                        <span class="badge bg-secondary text-capitalize mb-2">${escapeHtml(table.location)}</span>
                        <div class="dropdown">
                            <button class="btn btn-sm btn-link text-decoration-none dropdown-toggle p-0 text-secondary" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fas fa-ellipsis-v"></i>
                            </button>
                            <ul class="dropdown-menu border-0 shadow-sm">
                                <li><a class="dropdown-item" href="#" onclick="quickStatus(${table.id}, 'available')"><i class="fas fa-check-circle text-success me-2"></i>Available</a></li>
                                <li><a class="dropdown-item" href="#" onclick="quickStatus(${table.id}, 'occupied')"><i class="fas fa-hamburger text-danger me-2"></i>Occupied</a></li>
                                <li><a class="dropdown-item" href="#" onclick="quickStatus(${table.id}, 'reserved')"><i class="fas fa-bookmark text-warning me-2"></i>Reserved</a></li>
                                <li><a class="dropdown-item" href="#" onclick="quickStatus(${table.id}, 'cleaning')"><i class="fas fa-broom text-info me-2"></i>Cleaning</a></li>
                            </ul>
                        </div>
                    </div>
                    <div class="py-2">
                        <h4 class="fw-bold mb-1">${escapeHtml(table.table_number)}</h4>
                        <p class="text-secondary small mb-0"><i class="fas fa-users me-1"></i>Max Seats: ${table.capacity}</p>
                    </div>
                    <div class="mt-2">
                        <span class="badge bg-${statusColor === 'available' ? 'success' : (statusColor === 'occupied' ? 'danger' : (statusColor === 'reserved' ? 'warning' : 'info'))} text-capitalize">
                            ${table.status}
                        </span>
                    </div>
                    ${adminActions}
                </div>
            </div>
        `;
    });
}

function tallyStats(tables) {
    let avail = 0, occ = 0, res = 0, clean = 0;
    tables.forEach(t => {
        if (t.status === 'available') avail++;
        else if (t.status === 'occupied') occ++;
        else if (t.status === 'reserved') res++;
        else if (t.status === 'cleaning') clean++;
    });
    document.getElementById("availCount").textContent = avail;
    document.getElementById("occupiedCount").textContent = occ;
    document.getElementById("reservedCount").textContent = res;
    document.getElementById("cleaningCount").textContent = clean;
}

function quickStatus(id, status) {
    showSpinner();
    const formData = new FormData();
    formData.append('id', id);
    formData.append('status', status);

    fetch('process.php?action=update_status', {
        method: 'POST',
        body: formData,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(res => res.json())
    .then(data => {
        hideSpinner();
        if (data.success) {
            loadTables();
        } else {
            Swal.fire('Error', data.message, 'error');
        }
    })
    .catch(() => {
        hideSpinner();
        Swal.fire('Error', 'Failed to update table status.', 'error');
    });
}

<?php if ($isAdmin): ?>
function resetForm() {
    const form = document.getElementById("tableForm");
    form.reset();
    form.classList.remove("was-validated");
    document.getElementById("tableId").value = "0";
    document.getElementById("tableModalLabel").textContent = "Add Table";
    document.getElementById("saveBtn").textContent = "Save Table";
}

function editTable(id) {
    showSpinner();
    fetch(`process.php?action=get&id=${id}`, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(res => res.json())
    .then(data => {
        hideSpinner();
        if (data.success) {
            resetForm();
            const table = data.data;
            document.getElementById("tableId").value = table.id;
            document.getElementById("table_number").value = table.table_number;
            document.getElementById("capacity").value = table.capacity;
            document.getElementById("location").value = table.location;
            document.getElementById("status").value = table.status;
            
            document.getElementById("tableModalLabel").textContent = "Edit Table Layout";
            document.getElementById("saveBtn").textContent = "Update Table";
            
            $('#tableModal').modal('show');
        } else {
            Swal.fire('Error', data.message, 'error');
        }
    })
    .catch(() => {
        hideSpinner();
        Swal.fire('Error', 'Could not retrieve details.', 'error');
    });
}

function deleteTable(id) {
    Swal.fire({
        title: 'Are you sure?',
        text: "Delete this table from floor plan? Existing order records may block deletion.",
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
                    loadTables();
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
