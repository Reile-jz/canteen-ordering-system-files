<?php
require_once '../includes/dbh.php';
/** @var mysqli $conn */

// Dito chine-check kung seller yung naka-login; kung hindi, ibabalik sa Home.
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'seller') {
    $_SESSION['error'] = "Seller access only.";
    header("Location: " . BASE_URL . "index.php");
    exit;
}

$shop_id = (int)$_SESSION['shop_id'];
$page_title = "Inquiries - " . ($_SESSION['shop_name'] ?? 'Seller');
include '../includes/navbar.php';

// Kinukuha lahat ng inquiries na para lang sa stall ng seller na 'to, pinakabago sa taas.
$stmt = mysqli_prepare($conn, "SELECT * FROM inquiries WHERE shop_id = ? ORDER BY created_at DESC");
mysqli_stmt_bind_param($stmt, "i", $shop_id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

// Hinahati yung results sa dalawang listahan: pending (Inquiries) at processed.
$pending = [];
$processed = [];
while ($row = mysqli_fetch_assoc($res)) {
    if ($row['status'] === 'processed') {
        $processed[] = $row;
    } else {
        $pending[] = $row;
    }
}
?>

<h1 style="margin-bottom:6px; color:var(--text);"><?= htmlspecialchars($_SESSION['shop_name']) ?> - Inquiries</h1>
<p style="color:var(--muted); margin-bottom:22px;">Dito pumapasok lahat nung messages nung customers.</p>

<div id="inquiriesContainer">
    <!-- SECTION 1: PENDING INQUIRIES -->
<h2 style="margin-bottom:12px; color:var(--text);">Inquiries (<?= count($pending) ?>)</h2>
    <?php if (empty($pending)): ?>
        <div class="card" style="text-align:center; padding:28px; margin-bottom:28px;">
            <p style="color:var(--muted);">No new inquiries right now.</p>
        </div>
    <?php else: ?>
        <div style="display:flex; flex-direction:column; gap:14px; margin-bottom:32px;">
            <?php foreach ($pending as $inq): ?>
                <div class="card" style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:14px;">
                    <div style="flex:1; min-width:240px;">
                        <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap; margin-bottom:4px;">
                            <strong><?= htmlspecialchars($inq['sender_name']) ?></strong>
                            <span style="color:var(--muted); font-size:0.85rem;">(<?= htmlspecialchars($inq['sender_email']) ?>)</span>
                        </div>
                        <p style="font-size:0.8rem; color:var(--muted); margin-bottom:10px;">
                            Sent: <?= date('M d, Y h:i A', strtotime($inq['created_at'])) ?>
                        </p>
                        <p style="background:var(--surface); padding:12px; border-radius:8px; border:1px solid var(--border); font-size:0.94rem;">
                            <?= nl2br(htmlspecialchars($inq['message'])) ?>
                        </p>
                    </div>

                    <!-- Check button na maglilipat nito sa Processed section -->
                    <form action="<?= BASE_URL ?>actions/seller_process.php" method="POST">
                        <input type="hidden" name="action" value="mark_inquiry_processed">
                        <input type="hidden" name="inquiry_id" value="<?= (int)$inq['id'] ?>">
                        <button type="submit" class="btn btn-success btn-sm" title="Mark as Processed">
                            <i class="fa-solid fa-check"></i> Mark as Read
                        </button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- SECTION 2: PROCESSED INQUIRIES -->
<h2 style="margin-bottom:12px; color:var(--text);">Processed (<?= count($processed) ?>)</h2>
    <?php if (empty($processed)): ?>
        <div class="card" style="text-align:center; padding:28px;">
            <p style="color:var(--muted);">No processed inquiries yet.</p>
        </div>
    <?php else: ?>
        <div style="display:flex; flex-direction:column; gap:12px;">
            <?php foreach ($processed as $inq): ?>
                <div class="card" style="opacity:0.8;">
                    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:6px;">
                        <div>
                            <strong><?= htmlspecialchars($inq['sender_name']) ?></strong>
                            <span style="color:var(--muted); font-size:0.85rem;">(<?= htmlspecialchars($inq['sender_email']) ?>)</span>
                        </div>
                        <span class="badge badge-completed">Processed &bull; <?= date('M d, Y h:i A', strtotime($inq['created_at'])) ?></span>
                    </div>
                    <p style="font-size:0.92rem; color:var(--text);">
                        <?= nl2br(htmlspecialchars($inq['message'])) ?>
                    </p>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<script>
// Nagche-check every 2 seconds kung may bagong inquiry na pinadala yung buyer para lumabas agad nang walang refresh.
setInterval(() => {
    if (document.hidden) return;
    fetch(window.location.href)
        .then(res => res.text())
        .then(html => {
            const doc = new DOMParser().parseFromString(html, 'text/html');
            const fresh = doc.getElementById('inquiriesContainer');
            const current = document.getElementById('inquiriesContainer');
            if (fresh && current && current.innerHTML !== fresh.innerHTML) {
                current.innerHTML = fresh.innerHTML;
            }
        });
}, 2000);
</script>

<?php include '../includes/footer.php'; ?>