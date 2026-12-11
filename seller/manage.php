<?php
require_once '../includes/dbh.php';
/** @var mysqli $conn */

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'seller') {
    $_SESSION['error'] = "Seller access only.";
    header("Location: " . BASE_URL . "index.php");
    exit;
}

$shop_id = (int)$_SESSION['shop_id'];
$page_title = "Menu - " . $_SESSION['shop_name'];
$extra_css = ['css/seller-menu.css']; // table + modal styles ported from the Menu mockup
include '../includes/navbar.php';

$stmt = mysqli_prepare($conn, "SELECT * FROM shop_items WHERE shop_id = ? ORDER BY category ASC, item_name ASC");
mysqli_stmt_bind_param($stmt, "i", $shop_id);
mysqli_stmt_execute($stmt);
$itemsRes = mysqli_stmt_get_result($stmt);

// Existing categories of this stall, used as suggestions in the Category field
// (free text + datalist, so real names like "Pancit Canton" or "All ₱25" are kept)
$catStmt = mysqli_prepare($conn, "SELECT DISTINCT category FROM shop_items WHERE shop_id = ? ORDER BY category ASC");
mysqli_stmt_bind_param($catStmt, "i", $shop_id);
mysqli_stmt_execute($catStmt);
$catRes = mysqli_stmt_get_result($catStmt);
$categories = [];
while ($catRow = mysqli_fetch_assoc($catRes)) {
    $categories[] = $catRow['category'];
}
?>

<!-- white text for readability over the photo background -->
<h1 style="margin-bottom:6px; color: #fff; text-shadow: 0 2px 8px rgba(0,0,0,0.45);"><?= htmlspecialchars($_SESSION['shop_name']) ?> - Menu</h1>
<p style="color: rgba(255,255,255,0.92); text-shadow: 0 1px 6px rgba(0,0,0,0.45); margin-bottom:20px;">Dito mo idinadagdag yung mga dish, inaayos ang presyo, at binabago ang stock.</p>

<!-- Menu panel (layout ported from the Menu mockup: Image / Name / Category / Price / Stock / Actions) -->
<section class="seller-menu-panel" id="products">

    <div class="topline">
        <h1>Menu</h1>
    </div>

    <div class="tools">
        <p>Product listings</p>

        <!-- Search stays client-side: it only hides rows, never touches the database -->
        <input class="search" id="searchInput" type="search" placeholder="Search products..." aria-label="Search products">

        <!-- "+ Add" opens the same modal used by Edit, like the mockup -->
        <button class="add-btn" id="addBtn" type="button" onclick="openMenuModal('add')">+ Add</button>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Image</th>
                    <th>Name</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Available</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody id="productRows">
                <?php while ($item = mysqli_fetch_assoc($itemsRes)): ?>
                    <?php
                    /* out-of-stock rows are highlighted, exactly like the mockup */
                    $is_sold_out = (!$item['is_available'] || $item['stock'] <= 0);
                    ?>
                    <tr class="<?= $is_sold_out ? 'out-of-stock' : '' ?>">
                        <td>
                            <!-- show the seller's uploaded photo; otherwise a simple placeholder -->
                            <?php if (!empty($item['image']) && file_exists(__DIR__ . '/../uploads/dishes/' . $item['image'])): ?>
                                <img class="product-img" src="<?= BASE_URL ?>uploads/dishes/<?= htmlspecialchars($item['image']) ?>" alt="">
                            <?php else: ?>
                                <div class="product-img" aria-hidden="true">🍽</div>
                            <?php endif; ?>
                        </td>

                        <td class="product-name">
                            <?= htmlspecialchars($item['item_name']) ?>
                            <?php if (!empty($item['description'])): ?>
                                <br><small style="color:var(--muted); font-weight:normal;"><?= htmlspecialchars($item['description']) ?></small>
                            <?php endif; ?>
                        </td>

                        <td><?= htmlspecialchars($item['category']) ?></td>

                        <td><strong>₱<?= number_format($item['price'], 2) ?></strong></td>

                        <td>
                            <!-- stock is still saved through the existing update_stock action -->
                            <form action="<?= BASE_URL ?>actions/seller_process.php" method="POST" style="display:flex; gap:6px; align-items:center;">
                                <input type="hidden" name="action" value="update_stock">
                                <input type="hidden" name="item_id" value="<?= (int)$item['id'] ?>">
                                <input type="number" name="stock" value="<?= (int)$item['stock'] ?>" min="0" class="form-control" style="width:75px; padding:5px 8px;">
                                <button type="submit" class="action-btn">Save</button>
                            </form>
                        </td>

                        <td>
                            <!-- availability toggle kept from the main system -->
                            <form action="<?= BASE_URL ?>actions/seller_process.php" method="POST">
                                <input type="hidden" name="action" value="toggle_available">
                                <input type="hidden" name="item_id" value="<?= (int)$item['id'] ?>">
                                <button type="submit" class="action-btn <?= $item['is_available'] ? '' : 'delete-btn' ?>">
                                    <?= $item['is_available'] ? 'On' : 'Off' ?>
                                </button>
                            </form>
                        </td>

                        <td>
                            <div class="actions">
                                <?php /* JSON_HEX_APOS / JSON_HEX_QUOT keep apostrophes (e.g. "Chef's Special")
                                         from breaking this single-quoted onclick attribute, and
                                         htmlspecialchars keeps it a valid HTML attribute */ ?>
                                <button type="button" class="action-btn" onclick='openMenuModal("edit", <?= htmlspecialchars(json_encode($item, JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8') ?>)'>Edit</button>
                                <form action="<?= BASE_URL ?>actions/seller_process.php" method="POST" onsubmit="return confirm('Delete this dish?');">
                                    <input type="hidden" name="action" value="delete_item">
                                    <input type="hidden" name="item_id" value="<?= (int)$item['id'] ?>">
                                    <button type="submit" class="action-btn delete-btn">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <!-- shown by the search script when nothing matches -->
    <div class="empty" id="emptyState" style="display:none;">No products found.</div>

    <div class="footer">
        <span id="productCount"></span>
        <span>QCU C.O.S.T</span>
        <span>Seller · Menu</span>
    </div>

</section>

<!-- Add / Edit modal (one form, the hidden action decides add_item vs edit_item) -->
<div class="modal-backdrop" id="menuModal" role="dialog" aria-modal="true" aria-labelledby="menuModalTitle">
    <div class="modal">
        <div class="modal-head">
            <h2 id="menuModalTitle">Add Product</h2>
            <button class="close" type="button" onclick="closeMenuModal()" aria-label="Close">&times;</button>
        </div>

        <!-- enctype kept so the seller can upload / replace the dish photo -->
        <form id="productForm" action="<?= BASE_URL ?>actions/seller_process.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" id="productAction" value="add_item">
            <input type="hidden" name="item_id" id="productId" value="">

            <label for="productName">Product Name</label>
            <input id="productName" name="item_name" required maxlength="80" placeholder="Enter product name">

            <div class="form-grid">
                <div>
                    <label for="productCategory">Category</label>
                    <!-- free text + suggestions from the stall's existing categories -->
                    <input id="productCategory" name="category" list="categoryOptions" required placeholder="e.g. Breakfast">
                    <datalist id="categoryOptions">
                        <?php foreach ($categories as $catName): ?>
                            <option value="<?= htmlspecialchars($catName) ?>"></option>
                        <?php endforeach; ?>
                    </datalist>
                </div>

                <div>
                    <label for="productPrice">Price (₱)</label>
                    <input id="productPrice" name="price" type="number" min="1" step="0.01" required placeholder="149.00">
                </div>
            </div>

            <label for="productStock">Stock</label>
            <input id="productStock" name="stock" type="number" min="0" step="1" required placeholder="Enter stock quantity">

            <label for="productImage">Dish Image (optional)</label>
            <input id="productImage" name="image" type="file" accept="image/*">

            <label for="productDescription">Description (optional)</label>
            <textarea id="productDescription" name="description" placeholder="Write a short product description..."></textarea>

            <div class="modal-actions">
                <button class="cancel" type="button" onclick="closeMenuModal()">Cancel</button>
                <button class="save-btn" type="submit">Save Product</button>
            </div>
        </form>
    </div>
</div>

<script>
// Opens the shared modal: mode "add" clears the form, mode "edit" fills it from the row data
function openMenuModal(mode, item) {
    const form = document.getElementById('productForm');

    if (mode === 'edit' && item) {
        document.getElementById('menuModalTitle').textContent = 'Edit Product';
        document.getElementById('productAction').value = 'edit_item';
        document.getElementById('productId').value = item.id;
        document.getElementById('productName').value = item.item_name;
        document.getElementById('productCategory').value = item.category;
        document.getElementById('productPrice').value = item.price;
        document.getElementById('productStock').value = item.stock;
        document.getElementById('productDescription').value = item.description || '';
    } else {
        document.getElementById('menuModalTitle').textContent = 'Add Product';
        document.getElementById('productAction').value = 'add_item';
        document.getElementById('productId').value = '';
        form.reset();
    }

    document.getElementById('menuModal').classList.add('show');
}

function closeMenuModal() {
    document.getElementById('menuModal').classList.remove('show');
}

// Search box: hides rows that do not contain the typed text (purely client-side, like the mockup)
const productSearch = document.getElementById('searchInput');
const productRows = document.getElementById('productRows');
const emptyState = document.getElementById('emptyState');

function filterProducts() {
    const searchText = productSearch.value.toLowerCase().trim();
    let visible = 0;

    productRows.querySelectorAll('tr').forEach(function (row) {
        const match = row.textContent.toLowerCase().includes(searchText);
        row.style.display = match ? '' : 'none';
        if (match) visible++;
    });

    emptyState.style.display = visible === 0 ? 'block' : 'none';
    updateProductCount(visible);
}

function updateProductCount(count) {
    const label = document.getElementById('productCount');
    if (!label) return;
    const total = count === undefined ? productRows.querySelectorAll('tr').length : count;
    label.textContent = total + ' product' + (total === 1 ? '' : 's');
}

productSearch.addEventListener('input', filterProducts);
updateProductCount();

// close the modal when clicking the dark backdrop (not when clicking inside the form)
document.getElementById('menuModal').addEventListener('click', function (e) {
    if (e.target === this) closeMenuModal();
});
</script>

<?php include '../includes/footer.php'; ?>
