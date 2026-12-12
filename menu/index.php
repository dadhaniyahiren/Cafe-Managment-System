<?php
/**
 * Menu Items management view
 */

require_once dirname(__DIR__) . '/includes/config/config.php';
require_once dirname(__DIR__) . '/includes/helpers/utils.php';
require_once dirname(__DIR__) . '/includes/auth/Auth.php';
require_once dirname(__DIR__) . '/includes/middleware/AuthMiddleware.php';

$authMiddleware = new AuthMiddleware();
$authMiddleware->requireLogin();

$auth = new Auth();
$isAdmin = $auth->isAdmin();
$pageTitle = "Menu Management";

include dirname(__DIR__) . '/includes/layouts/header.php';
?>

<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-0 text-dark">Menu Catalog</h4>
            <p class="text-secondary small">Browse, search, and manage food and drink items.</p>
        </div>
        <?php if ($isAdmin): ?>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#menuModal" onclick="resetForm()">
                <i class="fas fa-plus me-2"></i> Add Menu Item
            </button>
        <?php endif; ?>
    </div>

    <!-- Filters & Search Toolbar -->
    <div class="card mb-4 shadow-sm">
        <div class="card-body py-3">
            <div class="row g-3 align-items-center">
                <!-- Search input -->
                <div class="col-md-4">
                    <div class="input-group">
                        <span class="input-group-text bg-transparent border-end-0"><i class="fas fa-search text-muted"></i></span>
                        <input type="text" id="menuSearch" class="form-control border-start-0" placeholder="Search item name...">
                    </div>
                </div>
                <!-- Category filter dropdown -->
                <div class="col-md-3">
                    <select id="categoryFilter" class="form-select">
                        <option value="">All Categories</option>
                        <option value="Beverages">Beverages</option>
                        <option value="Desserts">Desserts</option>
                        <option value="Snacks">Snacks</option>
                        <option value="Main Course">Main Course</option>
                    </select>
                </div>
                <!-- Availability filter -->
                <div class="col-md-3">
                    <select id="availFilter" class="form-select">
                        <option value="">All Statuses</option>
                        <option value="1">Available</option>
                        <option value="0">Unavailable</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <!-- Menu Items Table Grid -->
    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="menuTable">
                    <thead>
                        <tr>
                            <th style="width: 80px;">Image</th>
                            <th>Name</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Description</th>
                            <th>Availability</th>
                            <?php if ($isAdmin): ?><th style="width: 120px;">Actions</th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody id="menuList">
                        <!-- Filled by AJAX -->
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php if ($isAdmin): ?>
<!-- Menu Manage Modal -->
<div class="modal fade" id="menuModal" tabindex="-1" aria-labelledby="menuModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form id="menuForm" class="needs-validation" novalidate enctype="multipart/form-data">
                <div class="modal-header bg-primary text-white border-0 py-3">
                    <h5 class="modal-title" id="menuModalLabel">Add Menu Item</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <input type="hidden" id="itemId" name="id" value="0">
                    <input type="hidden" id="existingImage" name="existing_image" value="">
                    <?php echo csrf_field(); ?>

                    <div class="mb-3">
                        <label for="name" class="form-label">Item Name</label>
                        <input type="text" class="form-control" id="name" name="name" required placeholder="e.g. Mocha Latte">
                        <div class="invalid-feedback">Please enter the item name.</div>
                    </div>

                    <div class="mb-3">
                        <label for="category" class="form-label">Category</label>
                        <select class="form-select" id="category" name="category" required>
                            <option value="" disabled selected>Select category</option>
                            <option value="Beverages">Beverages</option>
                            <option value="Desserts">Desserts</option>
                            <option value="Snacks">Snacks</option>
                            <option value="Main Course">Main Course</option>
                        </select>
                        <div class="invalid-feedback">Please select a category.</div>
                    </div>

                    <div class="mb-3">
                        <label for="price" class="form-label">Price (INR)</label>
                        <input type="number" step="0.01" min="1" class="form-control" id="price" name="price" required placeholder="0.00">
                        <div class="invalid-feedback">Please enter a valid price (> 0).</div>
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3" placeholder="Brief ingredients or description..."></textarea>
                    </div>

                    <div class="mb-3">
                        <label for="image" class="form-label">Item Image</label>
                        <input type="file" class="form-control" id="image" name="image" accept="image/*">
                        <div class="form-text text-muted">Max size 2MB. Format: JPG, PNG, WEBP.</div>
                        <div id="imagePreviewContainer" class="mt-2 d-none">
                            <img id="imagePreview" src="" alt="Preview" class="img-thumbnail" style="max-height: 100px;">
                        </div>
                    </div>

                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" id="isAvailable" name="is_available" checked>
                        <label class="form-check-label" for="isAvailable">Available for Ordering</label>
                    </div>
                </div>
                <div class="modal-footer border-0 p-4 pt-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-target="#menuModal" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="saveBtn">Save Item</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
document.addEventListener("DOMContentLoaded", function () {
    loadMenu();

    // Attach Search & Filters
    document.getElementById("menuSearch").addEventListener("input", filterMenu);
    document.getElementById("categoryFilter").addEventListener("change", filterMenu);
    document.getElementById("availFilter").addEventListener("change", filterMenu);

    <?php if ($isAdmin): ?>
    // Submit Form
    const menuForm = document.getElementById("menuForm");
    menuForm.addEventListener("submit", function (e) {
        e.preventDefault();
        if (!menuForm.checkValidity()) {
            menuForm.classList.add("was-validated");
            return;
        }

        const formData = new FormData(menuForm);
        showSpinner();
        
        fetch('process.php?action=save', {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(res => res.json())
        .then(data => {
            hideSpinner();
            if (data.success) {
                Swal.fire('Success', data.message, 'success');
                $('#menuModal').modal('hide');
                loadMenu();
            } else {
                Swal.fire('Error', data.message, 'error');
            }
        })
        .catch(err => {
            hideSpinner();
            Swal.fire('Error', 'An error occurred during submission.', 'error');
        });
    });
    <?php endif; ?>
});

let menuItems = [];

function loadMenu() {
    showSpinner();
    fetch('process.php?action=list', {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(res => res.json())
    .then(data => {
        hideSpinner();
        if (data.success) {
            menuItems = data.data;
            renderMenu(menuItems);
        } else {
            Swal.fire('Error', data.message, 'error');
        }
    })
    .catch(() => {
        hideSpinner();
        Swal.fire('Error', 'Could not load menu items.', 'error');
    });
}

function renderMenu(items) {
    const list = document.getElementById("menuList");
    list.innerHTML = "";

    if (items.length === 0) {
        list.innerHTML = `<tr><td colspan="<?php echo $isAdmin ? '7' : '6'; ?>" class="text-center py-5 text-secondary">
            <i class="fas fa-utensils fa-3x mb-3 text-muted"></i>
            <h5>No Menu Items Found</h5>
            <p>Try refining your search filters.</p>
        </td></tr>`;
        return;
    }

    items.forEach(item => {
        const image = item.image_url ? `../${item.image_url}` : 'https://placehold.co/100x100?text=Coffee';
        const availBadge = item.is_available 
            ? '<span class="badge bg-success">Available</span>' 
            : '<span class="badge bg-danger">Unavailable</span>';
            
        let actions = '';
        <?php if ($isAdmin): ?>
        actions = `
            <td>
                <button class="btn btn-sm btn-outline-primary me-1" onclick="editItem(${item.id})" title="Edit">
                    <i class="fas fa-edit"></i>
                </button>
                <button class="btn btn-sm btn-outline-danger" onclick="deleteItem(${item.id})" title="Delete">
                    <i class="fas fa-trash-alt"></i>
                </button>
            </td>
        `;
        <?php endif; ?>

        list.innerHTML += `
            <tr>
                <td><img src="${image}" class="img-thumbnail rounded" style="width: 50px; height: 50px; object-fit: cover;"></td>
                <td class="fw-bold">${escapeHtml(item.name)}</td>
                <td><span class="badge bg-secondary">${escapeHtml(item.category)}</td>
                <td class="fw-bold text-primary">₹ ${parseFloat(item.price).toFixed(2)}</td>
                <td class="text-secondary text-truncate" style="max-width: 250px;">${escapeHtml(item.description || '')}</td>
                <td>${availBadge}</td>
                ${actions}
            </tr>
        `;
    });
}

function filterMenu() {
    const search = document.getElementById("menuSearch").value.toLowerCase();
    const cat = document.getElementById("categoryFilter").value;
    const avail = document.getElementById("availFilter").value;

    const filtered = menuItems.filter(item => {
        const matchesSearch = item.name.toLowerCase().includes(search);
        const matchesCategory = cat === "" || item.category === cat;
        const matchesAvail = avail === "" || item.is_available.toString() === avail;
        return matchesSearch && matchesCategory && matchesAvail;
    });

    renderMenu(filtered);
}

<?php if ($isAdmin): ?>
function resetForm() {
    const form = document.getElementById("menuForm");
    form.reset();
    form.classList.remove("was-validated");
    document.getElementById("itemId").value = "0";
    document.getElementById("existingImage").value = "";
    document.getElementById("imagePreviewContainer").classList.add("d-none");
    document.getElementById("menuModalLabel").textContent = "Add Menu Item";
    document.getElementById("saveBtn").textContent = "Save Item";
}

function editItem(id) {
    showSpinner();
    fetch(`process.php?action=get&id=${id}`, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(res => res.json())
    .then(data => {
        hideSpinner();
        if (data.success) {
            resetForm();
            const item = data.data;
            document.getElementById("itemId").value = item.id;
            document.getElementById("name").value = item.name;
            document.getElementById("category").value = item.category;
            document.getElementById("price").value = item.price;
            document.getElementById("description").value = item.description || '';
            document.getElementById("isAvailable").checked = item.is_available == 1;
            
            if (item.image_url) {
                document.getElementById("existingImage").value = item.image_url;
                const preview = document.getElementById("imagePreview");
                preview.src = `../${item.image_url}`;
                document.getElementById("imagePreviewContainer").classList.remove("d-none");
            }
            
            document.getElementById("menuModalLabel").textContent = "Edit Menu Item";
            document.getElementById("saveBtn").textContent = "Update Item";
            
            $('#menuModal').modal('show');
        } else {
            Swal.fire('Error', data.message, 'error');
        }
    })
    .catch(() => {
        hideSpinner();
        Swal.fire('Error', 'Could not retrieve details.', 'error');
    });
}

function deleteItem(id) {
    Swal.fire({
        title: 'Are you sure?',
        text: "You want to delete this menu item. This action cannot be undone!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Yes, delete it!'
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
                    loadMenu();
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            })
            .catch(() => {
                hideSpinner();
                Swal.fire('Error', 'An error occurred while deleting.', 'error');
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
