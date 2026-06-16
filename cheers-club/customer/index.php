<?php
require_once __DIR__ . '/../config/database.php';
$pdo = getDB();

$category = $_GET['category'] ?? '';

$sql = "SELECT * FROM products WHERE stock_quantity > 0";
if ($category) {
    $sql .= " AND category = ?";
}
$sql .= " ORDER BY category, name";

$stmt = $pdo->prepare($sql);
if ($category) {
    $stmt->execute([$category]);
} else {
    $stmt->execute();
}
$products = $stmt->fetchAll();

$categories = $pdo->query("SELECT DISTINCT category FROM products WHERE stock_quantity > 0 ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cheers Club - Customer Ordering</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    <style>
        .customer-navbar {
            background: var(--bg-card);
            border-bottom: 1px solid var(--border-color);
            padding: 12px 20px;
            position: sticky;
            top: 0;
            z-index: 100;
        }
        .customer-navbar .brand {
            font-size: 24px;
            font-weight: 700;
            color: var(--primary);
            text-decoration: none;
        }
        .customer-navbar .cart-btn {
            position: relative;
            background: var(--bg-input);
            border: 1px solid var(--border-color);
            padding: 8px 16px;
            border-radius: var(--radius-sm);
            color: var(--text-primary);
            cursor: pointer;
            transition: var(--transition);
        }
        .customer-navbar .cart-btn:hover { border-color: var(--primary); }
        .customer-navbar .cart-btn .count {
            position: absolute;
            top: -6px;
            right: -6px;
            background: var(--accent);
            color: white;
            font-size: 10px;
            padding: 2px 6px;
            border-radius: 50%;
            min-width: 18px;
            text-align: center;
        }
        .category-pills {
            display: flex;
            gap: 8px;
            overflow-x: auto;
            padding: 10px 0;
            margin-bottom: 20px;
        }
        .category-pills .pill {
            padding: 6px 18px;
            border-radius: 20px;
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            color: var(--text-secondary);
            font-size: 13px;
            cursor: pointer;
            white-space: nowrap;
            transition: var(--transition);
            text-decoration: none;
        }
        .category-pills .pill:hover, .category-pills .pill.active {
            background: var(--primary);
            color: var(--bg-dark);
            border-color: var(--primary);
        }
        .customer-footer {
            background: var(--bg-card);
            border-top: 1px solid var(--border-color);
            padding: 15px;
            text-align: center;
            color: var(--text-muted);
            font-size: 13px;
        }
        .product-image-container {
            width: 100%;
            height: 180px;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--bg-input);
        }
        .product-image-container img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .product-image-container .no-image {
            font-size: 48px;
            color: var(--text-muted);
        }
        .add-to-cart-btn {
            background: var(--primary);
            color: var(--bg-dark);
            border: none;
            padding: 8px 16px;
            border-radius: var(--radius-sm);
            font-weight: 600;
            font-size: 13px;
            cursor: pointer;
            transition: var(--transition);
        }
        .add-to-cart-btn:hover { transform: translateY(-1px); box-shadow: 0 4px 15px rgba(200, 169, 126, 0.3); }
        .add-to-cart-btn:disabled { opacity: 0.5; cursor: not-allowed; }
        .customer-name-input {
            background: var(--bg-input);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-sm);
            padding: 10px 14px;
            color: var(--text-primary);
            width: 100%;
            font-size: 14px;
        }
        .customer-name-input:focus { border-color: var(--primary); outline: none; }
        .stock-indicator {
            font-size: 11px;
            padding: 2px 8px;
            border-radius: 10px;
        }
        .stock-low { background: rgba(233, 69, 96, 0.15); color: var(--accent); }
        .stock-medium { background: rgba(247, 127, 0, 0.15); color: var(--accent-orange); }
        .stock-high { background: rgba(78, 204, 163, 0.15); color: var(--accent-green); }
    </style>
</head>
<body>
    <nav class="customer-navbar">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center">
                <a href="index.php" class="brand">
                    <i class="fas fa-glass-cheers me-2"></i>Cheers Club
                </a>
                <div class="d-flex align-items-center gap-3">
                    <a href="index.php" style="color: var(--text-secondary); text-decoration: none; font-size: 14px;">
                        <i class="fas fa-utensils me-1"></i>Menu
                    </a>
                    <button class="cart-btn" onclick="toggleCart()">
                        <i class="fas fa-shopping-cart"></i>
                        <span class="count" id="cartCount">0</span>
                    </button>
                </div>
            </div>
        </div>
    </nav>

    <div class="container-fluid py-3">
        <div class="category-pills">
            <a href="index.php" class="pill <?php echo !$category ? 'active' : ''; ?>">All</a>
            <?php foreach ($categories as $cat): ?>
                <a href="?category=<?php echo urlencode($cat); ?>" class="pill <?php echo $category === $cat ? 'active' : ''; ?>"><?php echo htmlspecialchars($cat); ?></a>
            <?php endforeach; ?>
        </div>

        <?php if (empty($products)): ?>
            <div class="empty-state">
                <i class="fas fa-wine-bottle"></i>
                <h5>No Products Available</h5>
                <p>Check back later for our drink menu.</p>
            </div>
        <?php else: ?>
            <div class="products-grid">
                <?php foreach ($products as $product): ?>
                    <div class="product-card fade-in">
                        <div class="product-image-container">
                            <?php
                            $imgPath = '../uploads/products/' . $product['image'];
                            if ($product['image'] && file_exists($imgPath) && $product['image'] !== 'default.png'): ?>
                                <img src="<?php echo BASE_URL; ?>uploads/products/<?php echo $product['image']; ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                            <?php else: ?>
                                <div class="no-image">
                                    <i class="fas fa-wine-bottle"></i>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="product-info">
                            <div class="product-name"><?php echo htmlspecialchars($product['name']); ?></div>
                            <div class="product-category"><?php echo htmlspecialchars($product['category']); ?></div>
                            <div class="product-description"><?php echo htmlspecialchars($product['description'] ?? ''); ?></div>
                            <div class="d-flex justify-content-between align-items-center mt-2">
                                <div class="product-price"><?php echo formatCurrency($product['price']); ?></div>
                                <?php
                                $stockClass = 'stock-high';
                                $stockText = 'In Stock';
                                if ($product['stock_quantity'] <= $product['minimum_stock']) {
                                    $stockClass = 'stock-low';
                                    $stockText = 'Low Stock';
                                } elseif ($product['stock_quantity'] <= $product['minimum_stock'] * 2) {
                                    $stockClass = 'stock-medium';
                                    $stockText = 'Limited';
                                }
                                ?>
                                <span class="stock-indicator <?php echo $stockClass; ?>"><?php echo $stockText; ?></span>
                            </div>
                        </div>
                        <div class="product-actions">
                            <small class="text-muted"><?php echo $product['stock_quantity']; ?> available</small>
                            <button class="add-to-cart-btn" onclick="addToCart(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars(addslashes($product['name'])); ?>', <?php echo $product['price']; ?>, '<?php echo htmlspecialchars(addslashes($product['category'])); ?>')">
                                <i class="fas fa-plus me-1"></i>Add
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Cart Sidebar -->
    <div class="cart-overlay" id="cartOverlay" onclick="toggleCart()"></div>
    <div class="cart-sidebar" id="cartSidebar">
        <div class="cart-header">
            <h5><i class="fas fa-shopping-cart me-2"></i>Your Order</h5>
            <button class="cart-close" onclick="toggleCart()">&times;</button>
        </div>

        <div class="p-3 border-bottom" style="border-color: var(--border-color) !important;">
            <input type="text" class="customer-name-input" id="customerName" placeholder="Enter your name *" required>
        </div>

        <div class="cart-items" id="cartItems">
            <div class="empty-state">
                <i class="fas fa-shopping-cart" style="font-size: 40px;"></i>
                <h6>Cart is empty</h6>
                <p>Add some drinks to get started!</p>
            </div>
        </div>

        <div class="cart-footer">
            <div class="cart-total">
                <span>Total</span>
                <span class="amount" id="cartTotal">KES 0.00</span>
            </div>
            <button class="btn btn-primary-custom w-100 btn-lg-custom" onclick="submitOrder()" id="submitOrderBtn" disabled>
                <i class="fas fa-check-circle me-2"></i>Place Order
            </button>
        </div>
    </div>

    <!-- Order Success Modal -->
    <div class="modal fade" id="orderSuccessModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-check-circle text-success me-2"></i>Order Placed!</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center py-4">
                    <i class="fas fa-check-circle" style="font-size: 64px; color: var(--accent-green); margin-bottom: 15px;"></i>
                    <h4>Thank You!</h4>
                    <p>Your order has been placed successfully.</p>
                    <p><strong>Order Number:</strong> <span id="orderNumberDisplay" style="color: var(--primary);"></span></p>
                    <p class="text-muted mb-0">A waiter will be assigned to your order shortly.</p>
                </div>
                <div class="modal-footer justify-content-center">
                    <button type="button" class="btn btn-primary-custom" data-bs-dismiss="modal" onclick="resetOrder()">
                        <i class="fas fa-plus me-2"></i>New Order
                    </button>
                </div>
            </div>
        </div>
    </div>

    <footer class="customer-footer">
        &copy; <?php echo date('Y'); ?> Cheers Club. All rights reserved.
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?php echo BASE_URL; ?>assets/js/main.js"></script>
    <script>
        // Cart state
        let cart = [];

        function toggleCart() {
            document.getElementById('cartSidebar').classList.toggle('open');
            document.getElementById('cartOverlay').classList.toggle('show');
        }

        function addToCart(id, name, price, category) {
            const existing = cart.find(item => item.id === id);
            if (existing) {
                existing.quantity++;
            } else {
                cart.push({ id, name, price, category, quantity: 1 });
            }
            updateCartUI();
            showToast('Added to Cart', `${name} added to your order`, 'success');
        }

        function removeFromCart(id) {
            cart = cart.filter(item => item.id !== id);
            updateCartUI();
        }

        function changeQuantity(id, delta) {
            const item = cart.find(i => i.id === id);
            if (item) {
                item.quantity += delta;
                if (item.quantity <= 0) {
                    removeFromCart(id);
                }
            }
            updateCartUI();
        }

        function updateCartUI() {
            const container = document.getElementById('cartItems');
            const totalEl = document.getElementById('cartTotal');
            const countEl = document.getElementById('cartCount');
            const submitBtn = document.getElementById('submitOrderBtn');

            let total = 0;
            let count = 0;

            if (cart.length === 0) {
                container.innerHTML = `
                    <div class="empty-state">
                        <i class="fas fa-shopping-cart" style="font-size: 40px;"></i>
                        <h6>Cart is empty</h6>
                        <p>Add some drinks to get started!</p>
                    </div>
                `;
                totalEl.textContent = 'KES 0.00';
                countEl.textContent = '0';
                submitBtn.disabled = true;
                return;
            }

            let html = '';
            cart.forEach(item => {
                total += item.price * item.quantity;
                count += item.quantity;
                html += `
                    <div class="cart-item">
                        <div class="cart-item-info">
                            <div class="cart-item-name">${item.name}</div>
                            <div class="cart-item-price">${formatCurrency(item.price)}</div>
                        </div>
                        <div class="cart-item-qty">
                            <button onclick="changeQuantity(${item.id}, -1)">-</button>
                            <span>${item.quantity}</span>
                            <button onclick="changeQuantity(${item.id}, 1)">+</button>
                        </div>
                        <div style="min-width: 70px; text-align: right; font-weight: 600;">
                            ${formatCurrency(item.price * item.quantity)}
                        </div>
                        <button class="cart-item-remove" onclick="removeFromCart(${item.id})">&times;</button>
                    </div>
                `;
            });

            container.innerHTML = html;
            totalEl.textContent = formatCurrency(total);
            countEl.textContent = count;

            const name = document.getElementById('customerName').value.trim();
            submitBtn.disabled = !name || cart.length === 0;
        }

        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('customerName').addEventListener('input', function() {
                const submitBtn = document.getElementById('submitOrderBtn');
                submitBtn.disabled = !this.value.trim() || cart.length === 0;
            });
        });

        async function submitOrder() {
            const customerName = document.getElementById('customerName').value.trim();
            if (!customerName || cart.length === 0) return;

            const submitBtn = document.getElementById('submitOrderBtn');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Placing Order...';

            const items = cart.map(item => ({
                product_id: item.id,
                quantity: item.quantity
            }));

            const result = await apiFetch('<?php echo BASE_URL; ?>api/orders.php?action=create', {
                customer_name: customerName,
                items: items
            });

            if (result.success) {
                document.getElementById('orderNumberDisplay').textContent = result.order_number;
                const modal = new bootstrap.Modal(document.getElementById('orderSuccessModal'));
                modal.show();
                cart = [];
                updateCartUI();
                toggleCart();
            } else {
                showToast('Error', result.message || 'Failed to place order', 'error');
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fas fa-check-circle me-2"></i>Place Order';
            }
        }

        function resetOrder() {
            document.getElementById('customerName').value = '';
            const submitBtn = document.getElementById('submitOrderBtn');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-check-circle me-2"></i>Place Order';
        }

        function formatCurrency(amount) {
            return 'KES ' + parseFloat(amount).toLocaleString('en-KE', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }
    </script>
</body>
</html>
