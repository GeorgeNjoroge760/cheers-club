<?php
$pageTitle = 'Products';
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');
require_once __DIR__ . '/../includes/functions.php';
$pdo = getDB();
$categories = $pdo->query("SELECT DISTINCT category FROM products ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cheers Club - <?php echo $pageTitle; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="wrapper">
        <?php include __DIR__ . '/../includes/sidebar.php'; ?>
        <div class="main-content">
            <div class="topbar">
                <div class="d-flex align-items-center gap-3">
                    <button class="mobile-toggle" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
                    <div class="topbar-left">
                        <h4>Products</h4>
                        <p>Manage your drink and product inventory</p>
                    </div>
                </div>
                <div class="topbar-right">
                    <button class="btn btn-primary-custom" onclick="openProductModal()"><i class="fas fa-plus me-2"></i>Add Product</button>
                </div>
            </div>

            <div class="filter-bar">
                <div class="search-box" style="flex: 1; max-width: 300px;">
                    <i class="fas fa-search"></i>
                    <input type="text" class="form-control" id="searchInput" placeholder="Search products..." onkeyup="loadProducts()">
                </div>
                <select class="form-select" id="categoryFilter" onchange="loadProducts()" style="width: auto;">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo htmlspecialchars($cat); ?>"><?php echo htmlspecialchars($cat); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="card">
                <div class="card-body">
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Image</th>
                                    <th>Name</th>
                                    <th>Category</th>
                                    <th>Price</th>
                                    <th>Stock</th>
                                    <th>Min Stock</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="productsBody">
                                <tr><td colspan="8" class="text-center">Loading...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Product Modal -->
    <div class="modal fade" id="productModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="productModalTitle">Add Product</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="productForm">
                        <input type="hidden" id="productId" value="0">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">Product Name</label>
                                    <input type="text" class="form-control" id="productName" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">Category</label>
                                    <input type="text" class="form-control" id="productCategory" list="categoryList" required>
                                    <datalist id="categoryList">
                                        <?php foreach ($categories as $cat): ?>
                                            <option value="<?php echo htmlspecialchars($cat); ?>">
                                        <?php endforeach; ?>
                                        <option value="Beer"><option value="Whisky"><option value="Vodka">
                                        <option value="Gin"><option value="Soft Drink"><option value="Energy Drink">
                                        <option value="Spirit"><option value="Liqueur"><option value="Wine">
                                        <option value="Cocktail"><option value="Shot"><option value="Food">
                                    </datalist>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label class="form-label">Price (KES)</label>
                                    <input type="number" step="0.01" class="form-control" id="productPrice" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label class="form-label">Stock Quantity</label>
                                    <input type="number" class="form-control" id="productStock" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label class="form-label">Minimum Stock Alert</label>
                                    <input type="number" class="form-control" id="productMinStock" value="10">
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="form-group">
                                    <label class="form-label">Description</label>
                                    <textarea class="form-control" id="productDescription" rows="3"></textarea>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="form-group">
                                    <label class="form-label">Product Image</label>
                                    <input type="file" class="form-control" id="productImage" accept="image/*">
                                    <small class="text-muted">Leave empty to keep current image</small>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-gold" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary-custom" onclick="saveProduct()">Save Product</button>
                </div>
            </div>
        </div>
    </div>

    <div id="toastContainer" class="toast-container"></div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
    <script>
        let productModal = null;

        document.addEventListener('DOMContentLoaded', function() {
            productModal = new bootstrap.Modal(document.getElementById('productModal'));
            loadProducts();
        });

        async function loadProducts() {
            const search = document.getElementById('searchInput').value;
            const category = document.getElementById('categoryFilter').value;
            let url = '../api/products.php?action=list';
            if (search) url += `&search=${encodeURIComponent(search)}`;
            if (category) url += `&category=${encodeURIComponent(category)}`;

            const data = await apiFetch(url);
            const tbody = document.getElementById('productsBody');

            if (!data || data.length === 0) {
                tbody.innerHTML = '<tr><td colspan="8" class="text-center">No products found</td></tr>';
                return;
            }

            tbody.innerHTML = data.map(p => `
                <tr>
                    <td>
                        <div style="width: 40px; height: 40px; border-radius: 6px; overflow: hidden; background: var(--bg-input); display: flex; align-items: center; justify-content: center;">
                            ${p.image && p.image !== 'default.png' 
                                ? `<img src="../uploads/products/${p.image}" style="width: 100%; height: 100%; object-fit: cover;">`
                                : '<i class="fas fa-wine-bottle" style="color: var(--text-muted);"></i>'
                            }
                        </div>
                    </td>
                    <td><strong>${p.name}</strong></td>
                    <td><span class="status-badge status-claimed">${p.category}</span></td>
                    <td>KES ${parseFloat(p.price).toLocaleString('en-KE', {minimumFractionDigits: 2})}</td>
                    <td>
                        <span class="${parseInt(p.stock_quantity) <= parseInt(p.minimum_stock) ? 'text-danger' : 'text-success'} fw-bold">
                            ${p.stock_quantity}
                        </span>
                    </td>
                    <td>${p.minimum_stock}</td>
                    <td>
                        ${parseInt(p.stock_quantity) <= parseInt(p.minimum_stock) 
                            ? '<span class="status-badge status-pending">Low Stock</span>'
                            : '<span class="status-badge status-delivered">In Stock</span>'
                        }
                    </td>
                    <td>
                        <div class="d-flex gap-1">
                            <button class="btn-action btn-gold btn-sm" onclick="editProduct(${p.id})" title="Edit"><i class="fas fa-edit"></i></button>
                            <button class="btn-action btn-outline-gold btn-sm" onclick="manageStock(${p.id})" title="Stock"><i class="fas fa-box"></i></button>
                            <button class="btn-action btn-danger-custom btn-sm" onclick="deleteProduct(${p.id})" title="Delete"><i class="fas fa-trash"></i></button>
                        </div>
                    </td>
                </tr>
            `).join('');
        }

        function openProductModal() {
            document.getElementById('productModalTitle').textContent = 'Add Product';
            document.getElementById('productId').value = '0';
            document.getElementById('productForm').reset();
            productModal.show();
        }

        async function editProduct(id) {
            const data = await apiFetch(`../api/products.php?action=get&id=${id}`);
            if (!data) return;

            document.getElementById('productModalTitle').textContent = 'Edit Product';
            document.getElementById('productId').value = data.id;
            document.getElementById('productName').value = data.name;
            document.getElementById('productCategory').value = data.category;
            document.getElementById('productPrice').value = data.price;
            document.getElementById('productStock').value = data.stock_quantity;
            document.getElementById('productMinStock').value = data.minimum_stock;
            document.getElementById('productDescription').value = data.description || '';
            productModal.show();
        }

        async function saveProduct() {
            const id = document.getElementById('productId').value;
            const data = {
                name: document.getElementById('productName').value,
                category: document.getElementById('productCategory').value,
                price: document.getElementById('productPrice').value,
                stock_quantity: document.getElementById('productStock').value,
                minimum_stock: document.getElementById('productMinStock').value,
                description: document.getElementById('productDescription').value
            };

            let result;
            if (id === '0') {
                result = await apiFetch('../api/products.php?action=create', data);
            } else {
                data.id = id;
                result = await apiFetch('../api/products.php?action=update', data);
            }

            if (result.success) {
                // Upload image if provided
                const fileInput = document.getElementById('productImage');
                if (fileInput.files.length > 0) {
                    const formData = new FormData();
                    const productId = id === '0' ? result.id : id;
                    formData.append('id', productId);
                    formData.append('image', fileInput.files[0]);
                    await fetch('../api/products.php?action=upload_image', { method: 'POST', body: formData });
                }

                showToast('Success', id === '0' ? 'Product created' : 'Product updated', 'success');
                productModal.hide();
                loadProducts();
            } else {
                showToast('Error', result.message, 'error');
            }
        }

        async function manageStock(id) {
            const qty = prompt('Enter quantity to add (positive) or remove (negative):');
            if (qty === null) return;

            const qtyNum = parseInt(qty);
            if (isNaN(qtyNum) || qtyNum === 0) return;

            const changeType = qtyNum > 0 ? 'incoming' : 'outgoing';
            const result = await apiFetch('../api/products.php?action=update_stock', {
                id: id,
                quantity: Math.abs(qtyNum),
                change_type: changeType,
                notes: 'Manual adjustment'
            });

            if (result.success) {
                showToast('Success', 'Stock updated', 'success');
                loadProducts();
            } else {
                showToast('Error', result.message, 'error');
            }
        }

        async function deleteProduct(id) {
            if (!await confirmAction('Are you sure you want to delete this product?')) return;
            const result = await apiFetch('../api/products.php?action=delete', { id });
            if (result.success) {
                showToast('Success', 'Product deleted', 'success');
                loadProducts();
            }
        }
    </script>
</body>
</html>
