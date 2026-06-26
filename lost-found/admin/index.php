<?php
session_start();
// Simple role check
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}
// Simple admin panel — protect with HTTP auth in production
require_once '../config.php';
require_once '../db.php';

$pdo = getDB();

// Handle actions
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($_POST['action'] === 'resolve') {
        $pdo->prepare("UPDATE items SET status='resolved' WHERE id=?")->execute([$_POST['item_id']]);
        $msg = 'Item marked as resolved.';
    } elseif ($_POST['action'] === 'delete') {
        $pdo->prepare("DELETE FROM items WHERE id=?")->execute([$_POST['item_id']]);
        $msg = 'Item deleted.';
    } elseif ($_POST['action'] === 'approve_claim') {
        $pdo->prepare("UPDATE claims SET status='approved' WHERE id=?")->execute([$_POST['claim_id']]);
        $pdo->prepare("UPDATE items SET status='resolved' WHERE id=(SELECT item_id FROM claims WHERE id=?)")->execute([$_POST['claim_id']]);
        $msg = 'Claim approved and item resolved.';
    }
}

$items = $pdo->query("SELECT * FROM items ORDER BY created_at DESC")->fetchAll();
$claims = $pdo->query("
    SELECT c.*, i.name as item_name, i.type as item_type 
    FROM claims c 
    JOIN items i ON c.item_id = i.id 
    ORDER BY c.created_at DESC
")->fetchAll();
$stats = getStats();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>FindIt Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500&display=swap" rel="stylesheet">
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: 'DM Sans', sans-serif; background: #f5f2ed; color: #1a1612; font-size: 14px; }
  .header { background: #1a1612; color: white; padding: 16px 28px; display: flex; align-items: center; gap: 16px; }
  .header h1 { font-family: 'Syne', sans-serif; font-size: 20px; }
  .header a { color: #f5f2ed; text-decoration: none; font-size: 13px; opacity: 0.7; }
  .header a:hover { opacity: 1; }
  .stats-bar { display: flex; gap: 1px; background: #e0d9d0; }
  .stat { flex: 1; background: white; padding: 20px 24px; text-align: center; }
  .stat-num { font-family: 'Syne', sans-serif; font-size: 32px; font-weight: 800; }
  .stat-lbl { font-size: 12px; color: #9e9287; text-transform: uppercase; letter-spacing: 0.5px; margin-top: 4px; }
  .main { max-width: 1200px; margin: 0 auto; padding: 28px; }
  .section { background: white; border-radius: 12px; border: 1.5px solid #e0d9d0; margin-bottom: 28px; overflow: hidden; }
  .section-header { padding: 18px 24px; border-bottom: 1.5px solid #e0d9d0; display: flex; align-items: center; gap: 10px; }
  .section-header h2 { font-family: 'Syne', sans-serif; font-size: 17px; font-weight: 700; }
  table { width: 100%; border-collapse: collapse; }
  th { text-align: left; padding: 10px 16px; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; color: #9e9287; border-bottom: 1.5px solid #f0ebe4; background: #faf8f5; }
  td { padding: 12px 16px; border-bottom: 1px solid #f0ebe4; vertical-align: top; }
  tr:last-child td { border-bottom: none; }
  tr:hover td { background: #faf8f5; }
  .badge { display: inline-block; padding: 2px 10px; border-radius: 100px; font-size: 11px; font-weight: 600; text-transform: uppercase; }
  .badge.lost { background: #fee2e2; color: #e84545; }
  .badge.found { background: #d1fae5; color: #1a7a4a; }
  .badge.active { background: #fef3c7; color: #d97706; }
  .badge.resolved { background: #d1fae5; color: #1a7a4a; }
  .badge.pending { background: #fef3c7; color: #d97706; }
  .badge.approved { background: #d1fae5; color: #1a7a4a; }
  form.inline { display: inline; }
  .btn { padding: 6px 14px; border: none; border-radius: 6px; cursor: pointer; font-size: 12px; font-weight: 600; }
  .btn-resolve { background: #d1fae5; color: #1a7a4a; }
  .btn-delete { background: #fee2e2; color: #e84545; }
  .btn-approve { background: #1a7a4a; color: white; }
  .msg { margin: 0 28px 20px; padding: 12px 18px; background: #d1fae5; color: #1a5e38; border-radius: 8px; font-weight: 500; }
  .trunc { max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
</style>
</head>
<body>
<div class="header">
    <h1>◎ FindIt Admin</h1>
    <a href="../">← Back to Site</a>
</div>
<div class="stats-bar">
    <div class="stat"><div class="stat-num"><?= $stats['total_lost'] ?></div><div class="stat-lbl">Lost Reports</div></div>
    <div class="stat"><div class="stat-num"><?= $stats['total_found'] ?></div><div class="stat-lbl">Found Reports</div></div>
    <div class="stat"><div class="stat-num"><?= $stats['reunited'] ?></div><div class="stat-lbl">Reunited</div></div>
    <div class="stat"><div class="stat-num"><?= count($claims) ?></div><div class="stat-lbl">Total Claims</div></div>
</div>
<div class="main">
<?php if ($msg): ?><div class="msg">✓ <?= htmlspecialchars($msg) ?></div><?php endif; ?>

<!-- CLAIMS -->
<div class="section">
    <div class="section-header"><h2>⚑ Pending Claims (<?= count(array_filter($claims, fn($c) => $c['status'] === 'pending')) ?>)</h2></div>
    <table>
        <thead><tr><th>Item</th><th>Claimant</th><th>Email</th><th>Phone</th><th>Description</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($claims as $c): ?>
        <tr>
            <td><span class="badge <?= $c['item_type'] ?>"><?= $c['item_type'] ?></span><br><?= htmlspecialchars($c['item_name']) ?></td>
            <td><?= htmlspecialchars($c['claimant_name']) ?></td>
            <td><?= htmlspecialchars($c['claimant_email']) ?></td>
            <td><?= htmlspecialchars($c['claimant_phone']) ?></td>
            <td class="trunc" title="<?= htmlspecialchars($c['claim_description']) ?>"><?= htmlspecialchars($c['claim_description']) ?></td>
            <td><span class="badge <?= $c['status'] ?>"><?= $c['status'] ?></span></td>
            <td>
                <?php if ($c['status'] === 'pending'): ?>
                <form class="inline" method="POST">
                    <input type="hidden" name="action" value="approve_claim">
                    <input type="hidden" name="claim_id" value="<?= $c['id'] ?>">
                    <button class="btn btn-approve">Approve</button>
                </form>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- ITEMS -->
<div class="section">
    <div class="section-header"><h2>◫ All Items (<?= count($items) ?>)</h2></div>
    <table>
        <thead><tr><th>ID</th><th>Type</th><th>Name</th><th>Category</th><th>Location</th><th>Contact</th><th>Status</th><th>Date</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($items as $item): ?>
        <tr>
            <td>#<?= $item['id'] ?></td>
            <td><span class="badge <?= $item['type'] ?>"><?= $item['type'] ?></span></td>
            <td><?= htmlspecialchars($item['name']) ?></td>
            <td><?= CATEGORIES[$item['category']] ?? $item['category'] ?></td>
            <td class="trunc"><?= htmlspecialchars($item['location']) ?></td>
            <td><?= htmlspecialchars($item['contact_name']) ?><br><small><?= htmlspecialchars($item['contact_email']) ?></small></td>
            <td><span class="badge <?= $item['status'] ?>"><?= $item['status'] ?></span></td>
            <td><?= date('M j', strtotime($item['created_at'])) ?></td>
            <td>
                <?php if ($item['status'] === 'active'): ?>
                <form class="inline" method="POST">
                    <input type="hidden" name="action" value="resolve">
                    <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
                    <button class="btn btn-resolve">Resolve</button>
                </form>
                <?php endif; ?>
                <form class="inline" method="POST" onsubmit="return confirm('Delete this item?')">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
                    <button class="btn btn-delete">Delete</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
</div>
</body>
</html>
