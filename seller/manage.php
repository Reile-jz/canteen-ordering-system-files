<?php
require_once '../includes/dbh.php';
/** @var mysqli $conn */

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'seller') {
    $_SESSION['error'] = "Seller access only.";
    header("Location: " . BASE_URL . "index.php");
    exit;
}

$shop_id = (int)$_SESSION['shop_id'];
$page_title = "Manage Menu & Stock - " . $_SESSION['shop_name'];
include '../includes/navbar.php';

$stmt = mysqli_prepare($conn, "SELECT * FROM shop_items WHERE shop_id = ? ORDER BY category ASC, item_name ASC");
mysqli_stmt_bind_param($stmt, "i", $shop_id);
mysqli_stmt_execute($stmt);
$itemsRes = mysqli_stmt_get_result($stmt);
?>

<!-- white text for readability over the photo background -->
<h1 style="margin-bottom:6px; color: #fff; text-shadow: 0 2px 8px rgba(0,0,0,0.45);"><?= htmlspecialchars($_SESSION['shop_name']) ?> - Manage Menu & Stock</h1>
<p style="color: rgba(255,255,255,0.92); text-shadow: 0 1px 6px rgba(0,0,0,0.45); margin-bottom:20px;">Isang page na lang para sa pagdagdag ng dish, availability toggle, at stock count.</p>

<!-- Add New Dish -->
<div class="card" style="margin-bottom:24px;">
    <h3 style="margin-bottom:14px;">+ Add New Dish</h3>
    <!-- enctype added so seller can upload a dish image when adding a dish -->
    <form action="<?= BASE_URL ?>actions/seller_process.php" method="POST" enctype="multipart/form-data" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap:12px; align-items:end;">
        <input type="hidden" name="action" value="add_item">
        <div class="form-group" style="margin:0;">
            <label>Dish Name</label>
            <input type="text" name="item_name" class="form-control" required>
        </div>
        <div class="form-group" style="margin:0;">
            <label>Category</label>
            <input type="text" name="category" class="form-control" placeholder="e.g. Lunch Meals" required>
        </div>
        <div class="form-group" style="margin:0;">
            <label>Description</label>
            <input type="text" name="description" class="form-control" placeholder="Optional">
        </div>
        <div class="form-group" style="margin:0;">
            <label>Price (₱)</label>
            <input type="number" step="0.01" min="1" name="price" class="form-control" required>
        </div>
        <div class="form-group" style="margin:0;">
            <label>Stock</label>
            <input type="number" min="0" name="stock" value="20" class="form-control" required>
        </div>
        <!-- optional dish photo upload -->
        <div class="form-group" style="margin:0;">
            <label>Dish Image</label>
            <input type="file" name="image" accept="image/*" class="form-control">
        </div>
        <button type="submit" class="btn btn-primary">Add Dish</button>
    </form>
</div>

<!-- Combined Menu & Stock Table -->
<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Dish</th>
                <th>Price</th>
                <th>Stock</th>
                <th>Available Today</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($item = mysqli_fetch_assoc($itemsRes)): ?>
                <tr>
                    <td>
                        <!-- show dish thumbnail if uploaded, alongside dish details -->
                        <div style="display:flex; align-items:center; gap:10px;">
                            <?php if (!empty($item['image']) && file_exists(__DIR__ . '/../uploads/dishes/' . $item['image'])): ?>
                                <img src="<?= BASE_URL ?>uploads/dishes/<?= htmlspecialchars($item['image']) ?>" alt="" style="width:48px; height:48px; object-fit:cover; border-radius:8px; flex:none; border:1px solid var(--border);">
                            <?php endif; ?>
                            <div>
                                <strong><?= htmlspecialchars($item['item_name']) ?></strong>
                                <span style="font-size:0.8rem; color:var(--accent);">(<?= htmlspecialchars($item['category']) ?>)</span><br>
                                <small style="color:var(--muted);"><?= htmlspecialchars($item['description'] ?? '') ?></small>
                            </div>
                        </div>
                    </td>
                    <td><strong>₱<?= number_format($item['price'], 2) ?></strong></td>
                    <td>
                        <form action="<?= BASE_URL ?>actions/seller_process.php" method="POST" style="display:flex; gap:6px; align-items:center;">
                            <input type="hidden" name="action" value="update_stock">
                            <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
                            <input type="number" name="stock" value="<?= $item['stock'] ?>" min="0" class="form-control" style="width:75px; padding:5px 8px;">
                            <button type="submit" class="btn btn-outline btn-sm">Save</button>
                        </form>
                    </td>
                    <td>
                        <form action="<?= BASE_URL ?>actions/seller_process.php" method="POST">
                            <input type="hidden" name="action" value="toggle_available">
                            <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
                            <button type="submit" class="btn btn-sm <?= $item['is_available'] ? 'btn-success' : 'btn-outline' ?>">
                                <?= $item['is_available'] ? 'On' : 'Off' ?>
                            </button>
                        </form>
                    </td>
                    <td>
                        <div style="display:flex; gap:6px;">
                            <?php /* JSON_HEX_APOS / JSON_HEX_QUOT keep apostrophes (e.g. "Chef's Special")
                                     from breaking this single-quoted onclick attribute, and
                                     htmlspecialchars keeps it a valid HTML attribute */ ?>
                            <button type="button" class="btn btn-outline btn-sm" onclick='openEditModal(<?= htmlspecialchars(json_encode($item, JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8') ?>)'>Edit</button>
                            <form action="<?= BASE_URL ?>actions/seller_process.php" method="POST" onsubmit="return confirm('Delete this dish?');">
                                <input type="hidden" name="action" value="delete_item">
                                <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<!-- Edit Modal -->
<div id="editModal" class="modal-backdrop">
    <div class="modal-box">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
            <h3>Edit Dish</h3>
            <button type="button" onclick="document.getElementById('editModal').classList.remove('active')" style="background:none; border:none; font-size:1.4rem; cursor:pointer;">&times;</button>
        </div>
        <!-- enctype added so seller can update a dish image when editing -->
        <form action="<?= BASE_URL ?>actions/seller_process.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="edit_item">
            <input type="hidden" name="item_id" id="edit_id">
            <div class="form-group"><label>Dish Name</label><input type="text" name="item_name" id="edit_name" class="form-control" required></div>
            <div class="form-group"><label>Category</label><input type="text" name="category" id="edit_cat" class="form-control" required></div>
            <div class="form-group"><label>Description</label><input type="text" name="description" id="edit_desc" class="form-control"></div>
            <div class="form-group"><label>Price (₱)</label><input type="number" step="0.01" min="1" name="price" id="edit_price" class="form-control" required></div>
            <!-- optional new image upload to replace the dish photo -->
            <div class="form-group"><label>Change Image (Optional)</label><input type="file" name="image" id="edit_image" accept="image/*" class="form-control"></div>
            <button type="submit" class="btn btn-primary" style="width:100%;">Save Changes</button>
        </form>
    </div>
</div>

<script>
function openEditModal(item) {
    document.getElementById('edit_id').value = item.id;
    document.getElementById('edit_name').value = item.item_name;
    document.getElementById('edit_cat').value = item.category;
    document.getElementById('edit_desc').value = item.description || '';
    document.getElementById('edit_price').value = item.price;
    document.getElementById('editModal').classList.add('active');
}
</script>

<?php include '../includes/footer.php'; ?>