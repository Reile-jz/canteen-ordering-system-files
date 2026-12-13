<?php
require_once '../includes/dbh.php';
/** @var mysqli $conn */

// Guard: only logged-in admins can access the Admin Dashboard
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    $_SESSION['error'] = "Admin access only.";
    header("Location: " . BASE_URL . "index.php");
    exit;
}

$active_tab = (($_GET['tab'] ?? 'sellers') === 'buyers') ? 'buyers' : 'sellers';
$page_title = "Admin Dashboard - QCU C.O.S.T.";
$extra_css = ['css/admin-dashboard.css']; // red table heads, matching the buyer/seller tables
include '../includes/navbar.php';

// Fetch sellers with their linked shop info
$sellersRes = mysqli_query($conn, "
    SELECT u.id, u.full_name, u.email, u.created_at, s.id AS shop_id, s.shop_name, s.is_open
    FROM users u
    LEFT JOIN shops s ON s.owner_id = u.id
    WHERE u.role = 'seller'
    ORDER BY u.id ASC
");

// Fetch buyers
$buyersRes = mysqli_query($conn, "
    SELECT id, full_name, email, created_at
    FROM users
    WHERE role = 'buyer'
    ORDER BY id ASC
");
?>

<!-- White page heading matching Seller & Buyer pages over costbgg.jpg -->
<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:20px;">
    <div>
        <h1 style="color: #fff; text-shadow: 0 2px 8px rgba(0,0,0,0.45);">Admin Dashboard</h1>
        <p style="color: rgba(255,255,255,0.92); text-shadow: 0 1px 6px rgba(0,0,0,0.45); font-size:0.9rem;">Manage seller stalls and buyer accounts across QCU C.O.S.T.</p>
    </div>

    <!-- 2 Tabs: Sellers & Buyers -->
    <div style="display:flex; gap:8px;">
        <a href="?tab=sellers" class="btn btn-sm <?= $active_tab === 'sellers' ? 'btn-primary' : 'btn-outline' ?>">Sellers</a>
        <a href="?tab=buyers" class="btn btn-sm <?= $active_tab === 'buyers' ? 'btn-primary' : 'btn-outline' ?>">Buyers</a>
    </div>
</div>

<?php if ($active_tab === 'sellers'): ?>
    <!-- TAB 1: SELLERS -->
    <div class="card" style="margin-bottom:24px;">
        <h3 style="margin-bottom:14px;">+ Add Seller Account &amp; Stall</h3>
        <form action="<?= BASE_URL ?>actions/admin_process.php" method="POST" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap:12px; align-items:end;">
            <input type="hidden" name="action" value="add_seller">
            <input type="hidden" name="tab" value="sellers">
            <div class="form-group" style="margin:0;">
                <label>Owner Name</label>
                <input type="text" name="full_name" class="form-control" placeholder="e.g. Canteen 3 Owner" required>
            </div>
            <div class="form-group" style="margin:0;">
                <label>Email</label>
                <input type="email" name="email" class="form-control" placeholder="canteen3@qcu.edu.ph" required>
            </div>
            <div class="form-group" style="margin:0;">
                <label>Password</label>
                <input type="password" name="password" class="form-control" minlength="6" required>
            </div>
            <div class="form-group" style="margin:0;">
                <label>Shop Name</label>
                <input type="text" name="shop_name" class="form-control" placeholder="e.g. Canteen 3" required>
            </div>
            <div class="form-group" style="margin:0;">
                <label>Shop Description</label>
                <input type="text" name="description" class="form-control" placeholder="Optional">
            </div>
            <button type="submit" class="btn btn-primary">Add Seller</button>
        </form>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Owner Name</th>
                    <th>Email</th>
                    <th>Stall</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($sellersRes) === 0): ?>
                    <tr><td colspan="6" style="text-align:center; color:var(--muted);">No seller accounts yet.</td></tr>
                <?php else: ?>
                    <?php while ($s = mysqli_fetch_assoc($sellersRes)): ?>
                        <tr>
                            <td>#<?= (int)$s['id'] ?></td>
                            <td><strong><?= htmlspecialchars($s['full_name']) ?></strong></td>
                            <td><?= htmlspecialchars($s['email']) ?></td>
                            <td><?= htmlspecialchars($s['shop_name'] ?? '—') ?></td>
                            <td>
                                <?php if ($s['shop_id']): ?>
                                    <span class="badge <?= $s['is_open'] ? 'badge-open' : 'badge-closed' ?>">
                                        <?= $s['is_open'] ? 'Open' : 'Closed' ?>
                                    </span>
                                <?php else: ?>
                                    <span class="badge badge-unpaid">No Stall</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php /* addslashes escapes apostrophes for the single-quoted JS string,
                                         htmlspecialchars keeps the attribute itself valid HTML */ ?>
                                <form action="<?= BASE_URL ?>actions/admin_process.php" method="POST" onsubmit="return confirm('Remove seller <?= htmlspecialchars(addslashes($s['full_name']), ENT_QUOTES, 'UTF-8') ?> and their stall?');">
                                    <input type="hidden" name="action" value="remove_seller">
                                    <input type="hidden" name="tab" value="sellers">
                                    <input type="hidden" name="user_id" value="<?= (int)$s['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Remove</button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
<?php else: ?>
    <!-- TAB 2: BUYERS -->
    <div class="card" style="margin-bottom:24px;">
        <h3 style="margin-bottom:14px;">+ Add Buyer Account</h3>
        <form action="<?= BASE_URL ?>actions/admin_process.php" method="POST" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap:12px; align-items:end;">
            <input type="hidden" name="action" value="add_buyer">
            <input type="hidden" name="tab" value="buyers">
            <div class="form-group" style="margin:0;">
                <label>Full Name</label>
                <input type="text" name="full_name" class="form-control" placeholder="e.g. Maria Santos" required>
            </div>
            <div class="form-group" style="margin:0;">
                <label>Email</label>
                <input type="email" name="email" class="form-control" placeholder="maria@qcu.edu.ph" required>
            </div>
            <div class="form-group" style="margin:0;">
                <label>Password</label>
                <input type="password" name="password" class="form-control" minlength="6" required>
            </div>
            <button type="submit" class="btn btn-primary">Add Buyer</button>
        </form>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>Joined</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($buyersRes) === 0): ?>
                    <tr><td colspan="5" style="text-align:center; color:var(--muted);">No buyer accounts yet.</td></tr>
                <?php else: ?>
                    <?php while ($b = mysqli_fetch_assoc($buyersRes)): ?>
                        <tr>
                            <td>#<?= (int)$b['id'] ?></td>
                            <td><strong><?= htmlspecialchars($b['full_name']) ?></strong></td>
                            <td><?= htmlspecialchars($b['email']) ?></td>
                            <td><?= date('M d, Y', strtotime($b['created_at'])) ?></td>
                            <td>
                                <?php /* addslashes escapes apostrophes for the single-quoted JS string,
                                         htmlspecialchars keeps the attribute itself valid HTML */ ?>
                                <form action="<?= BASE_URL ?>actions/admin_process.php" method="POST" onsubmit="return confirm('Remove buyer <?= htmlspecialchars(addslashes($b['full_name']), ENT_QUOTES, 'UTF-8') ?>?');">
                                    <input type="hidden" name="action" value="remove_buyer">
                                    <input type="hidden" name="tab" value="buyers">
                                    <input type="hidden" name="user_id" value="<?= (int)$b['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Remove</button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
