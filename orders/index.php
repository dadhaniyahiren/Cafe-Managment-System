<?php
/**
 * Orders History Listing View
 */

require_once dirname(__DIR__) . '/includes/config/config.php';
require_once dirname(__DIR__) . '/includes/helpers/utils.php';
require_once dirname(__DIR__) . '/includes/auth/Auth.php';
require_once dirname(__DIR__) . '/includes/middleware/AuthMiddleware.php';

$authMiddleware = new AuthMiddleware();
$authMiddleware->requireLogin();

$pageTitle = "Orders Catalog";

include dirname(__DIR__) . '/includes/layouts/header.php';
?>

<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-0 text-dark">Order History Logs</h4>
            <p class="text-secondary small">Filter transactions, update kitchen progress, and print invoices.</p>
        </div>
        <a href="create.php" class="btn btn-primary">
            <i class="fas fa-plus me-2"></i> New Order (POS)
        </a>
    </div>

    <!-- Active Orders Table List -->
    <div class="card shadow-sm">
        <div class="card-body p-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="ordersTable" style="width: 100%;">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Date & Time</th>
                            <th>Customer</th>
                            <th>Table</th>
                            <th>Grand Total</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="ordersList">
                        <!-- Loaded dynamically via AJAX DataTable -->
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
let dataTableInstance;

document.addEventListener("DOMContentLoaded", function () {
    loadOrdersList();
});

function loadOrdersList() {
    showSpinner();
    fetch('process.php?action=list', {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(res => res.json())
    .then(data => {
        hideSpinner();
        if (data.success) {
            populateOrdersTable(data.data);
        } else {
            Swal.fire('Error', data.message, 'error');
        }
    })
    .catch(() => {
        hideSpinner();
        Swal.fire('Error', 'Failed to retrieve orders historical logs.', 'error');
    });
}

function populateOrdersTable(orders) {
    if ($.fn.DataTable.isDataTable('#ordersTable')) {
        $('#ordersTable').DataTable().destroy();
    }

    const tbody = document.getElementById("ordersList");
    tbody.innerHTML = "";

    orders.forEach(o => {
        const datetime = o.created_at;
        const customer = o.customer_name ? escapeHtml(o.customer_name) : '<span class="text-secondary">Walk-in</span>';
        const tableNum = o.order_type === 'takeaway' 
            ? '<span class="badge bg-secondary"><i class="fas fa-shopping-bag me-1"></i>Takeaway</span>' 
            : `<span class="badge bg-info text-dark"><i class="fas fa-chair me-1"></i>Dine-in (${o.table_number ? escapeHtml(o.table_number) : 'N/A'})</span>`;
        const total = '₹ ' + parseFloat(o.grand_total).toFixed(2);
        
        let statusBadge = '';
        let statusClass = '';
        if (o.status === 'completed') statusClass = 'bg-success';
        else if (o.status === 'pending') statusClass = 'bg-warning text-dark';
        else if (o.status === 'preparing') statusClass = 'bg-info text-dark';
        else if (o.status === 'served') statusClass = 'bg-primary';
        else if (o.status === 'cancelled') statusClass = 'bg-danger';

        statusBadge = `<span class="badge ${statusClass} text-capitalize">${o.status}</span>`;

        // Select actions depending on status
        let updateSelect = '';
        if (o.status !== 'completed' && o.status !== 'cancelled') {
            updateSelect = `
                <select class="form-select form-select-sm d-inline-block w-auto me-1" onchange="updateStatus(${o.id}, this.value)" style="height: 30px; font-size: 0.85rem; padding: 2px 8px;">
                    <option value="" disabled selected>Update</option>
                    <option value="pending" ${o.status === 'pending' ? 'disabled' : ''}>Pending</option>
                    <option value="preparing" ${o.status === 'preparing' ? 'disabled' : ''}>Preparing</option>
                    <option value="served" ${o.status === 'served' ? 'disabled' : ''}>Served</option>
                    <option value="completed">Completed</option>
                    <option value="cancelled" class="text-danger">Cancelled</option>
                </select>
            `;
        }

        const actions = `
            <div class="d-flex align-items-center">
                ${updateSelect}
                <a href="../billing/invoice.php?id=${o.id}" class="btn btn-sm btn-outline-primary" title="View Invoice" style="height: 30px; line-height: 18px;">
                    <i class="fas fa-file-invoice"></i> Bill
                </a>
            </div>
        `;

        tbody.innerHTML += `
            <tr>
                <td class="fw-bold">${escapeHtml(o.order_number)}</td>
                <td class="small text-secondary">${datetime}</td>
                <td>${customer}</td>
                <td>${tableNum}</td>
                <td class="fw-bold text-primary">${total}</td>
                <td>${statusBadge}</td>
                <td>${actions}</td>
            </tr>
        `;
    });

    // Initialize DataTable for paging, searching, ordering
    dataTableInstance = $('#ordersTable').DataTable({
        order: [[1, 'desc']], // sort by date descending
        language: {
            searchPlaceholder: "Search orders...",
            search: ""
        },
        pageLength: 10,
        lengthChange: false
    });
}

function updateStatus(id, newStatus) {
    showSpinner();
    const formData = new FormData();
    formData.append('id', id);
    formData.append('status', newStatus);

    fetch('process.php?action=update_status', {
        method: 'POST',
        body: formData,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(res => res.json())
    .then(data => {
        hideSpinner();
        if (data.success) {
            Swal.fire({
                title: 'Updated!',
                text: data.message,
                icon: 'success',
                timer: 1500,
                showConfirmButton: false
            });
            loadOrdersList();
        } else {
            Swal.fire('Error', data.message, 'error');
        }
    })
    .catch(() => {
        hideSpinner();
        Swal.fire('Error', 'Could not update order status.', 'error');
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
