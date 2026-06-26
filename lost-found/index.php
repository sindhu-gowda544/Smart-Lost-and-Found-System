<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
require_once 'config.php';
require_once 'db.php';

$message = '';
$activeTab = $_GET['tab'] ?? 'browse';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'report') {
            $result = reportItem($_POST, $_FILES);
            $message = $result['message'];
            $messageType = $result['success'] ? 'success' : 'error';
            if ($result['success']) $activeTab = 'browse';
        } elseif ($_POST['action'] === 'claim') {
            $result = claimItem($_POST);
            $message = $result['message'];
            $messageType = $result['success'] ? 'success' : 'error';
        } elseif ($_POST['action'] === 'search') {
            $activeTab = 'browse';
        }
    }
}

// Fetch items
$searchQuery = $_GET['q'] ?? $_POST['search_query'] ?? '';
$filterType = $_GET['type'] ?? 'all';
$filterCategory = $_GET['category'] ?? 'all';
$items = getItems($searchQuery, $filterType, $filterCategory);
$stats = getStats();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FindIt — Smart Lost & Found</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:ital,wght@0,300;0,400;0,500;1,300&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="noise"></div>

<!-- HEADER -->
<header class="header">
    <div class="header-inner">
        <div class="logo">
            <span class="logo-icon">◎</span>
            <span class="logo-text">FindIt</span>
        </div>
        <nav class="header-stats">
            <div class="stat-pill">
                <span class="stat-num"><?= $stats['total_lost'] ?></span>
                <span class="stat-label">Lost</span>
            </div>
            <div class="stat-pill found">
                <span class="stat-num"><?= $stats['total_found'] ?></span>
                <span class="stat-label">Found</span>
            </div>
            <div class="stat-pill reunited">
                <span class="stat-num"><?= $stats['reunited'] ?></span>
                <span class="stat-label">Reunited</span>
            </div>
            <div class="user-pill">
                <span class="user-avatar"><?= strtoupper(substr($_SESSION['user_name'], 0, 1)) ?></span>
                <span class="user-name"><?= htmlspecialchars($_SESSION['user_name']) ?></span>
                <?php if ($_SESSION['user_role'] === 'admin'): ?>
                <a href="admin/" class="user-link">Admin</a>
                <?php endif; ?>
                <a href="logout.php" class="user-link logout">Sign Out</a>
            </div>
        </nav>
    </div>
</header>

<!-- HERO -->
<section class="hero">
    <div class="hero-bg">
        <div class="orb orb1"></div>
        <div class="orb orb2"></div>
        <div class="orb orb3"></div>
    </div>
    <div class="hero-content">
        <div class="hero-badge">Smart Lost & Found System</div>
        <h1 class="hero-title">Lost something?<br><em>Let's find it.</em></h1>
        <p class="hero-sub">Report lost or found items, search our database, and get reunited with what matters.</p>
        <form class="hero-search" method="GET" action="">
            <input type="hidden" name="tab" value="browse">
            <div class="search-wrap">
                <span class="search-icon">⌕</span>
                <input type="text" name="q" placeholder="Search by item name, description, location..." 
                       value="<?= htmlspecialchars($searchQuery) ?>" class="search-input">
                <button type="submit" class="search-btn">Search</button>
            </div>
        </form>
    </div>
</section>

<!-- NOTIFICATION -->
<?php if ($message): ?>
<div class="notification <?= $messageType ?>">
    <span class="notif-icon"><?= $messageType === 'success' ? '✓' : '✕' ?></span>
    <?= htmlspecialchars($message) ?>
    <button class="notif-close" onclick="this.parentElement.remove()">×</button>
</div>
<?php endif; ?>

<!-- MAIN -->
<main class="main">
    <!-- TABS -->
    <div class="tabs">
        <a href="?tab=browse<?= $searchQuery ? '&q='.urlencode($searchQuery) : '' ?>" 
           class="tab <?= $activeTab === 'browse' ? 'active' : '' ?>">
            <span class="tab-icon">◫</span> Browse Items
        </a>
        <a href="?tab=report_lost" class="tab <?= $activeTab === 'report_lost' ? 'active' : '' ?>">
            <span class="tab-icon">⚑</span> I Lost Something
        </a>
        <a href="?tab=report_found" class="tab <?= $activeTab === 'report_found' ? 'active' : '' ?>">
            <span class="tab-icon">✦</span> I Found Something
        </a>
    </div>

    <!-- BROWSE TAB -->
    <?php if ($activeTab === 'browse'): ?>
    <div class="tab-content">
        <!-- Filters -->
        <div class="filters">
            <div class="filter-group">
                <label class="filter-label">Type</label>
                <div class="filter-pills">
                    <?php foreach (['all' => 'All', 'lost' => 'Lost', 'found' => 'Found'] as $val => $label): ?>
                    <a href="?tab=browse&type=<?= $val ?>&category=<?= $filterCategory ?>&q=<?= urlencode($searchQuery) ?>" 
                       class="filter-pill <?= $filterType === $val ? 'active' : '' ?>"><?= $label ?></a>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="filter-group">
                <label class="filter-label">Category</label>
                <div class="filter-pills">
                    <?php foreach (CATEGORIES as $val => $label): ?>
                    <a href="?tab=browse&type=<?= $filterType ?>&category=<?= $val ?>&q=<?= urlencode($searchQuery) ?>" 
                       class="filter-pill <?= $filterCategory === $val ? 'active' : '' ?>"><?= $label ?></a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Results -->
        <div class="results-header">
            <span class="results-count"><?= count($items) ?> item<?= count($items) !== 1 ? 's' : '' ?> found</span>
            <?php if ($searchQuery): ?>
            <span class="results-query">for "<strong><?= htmlspecialchars($searchQuery) ?></strong>"</span>
            <?php endif; ?>
        </div>

        <?php if (empty($items)): ?>
        <div class="empty-state">
            <div class="empty-icon">◎</div>
            <h3>Nothing here yet</h3>
            <p>Be the first to report a lost or found item.</p>
        </div>
        <?php else: ?>
        <div class="items-grid">
            <?php foreach ($items as $item): ?>
            <div class="item-card <?= $item['type'] ?>" data-id="<?= $item['id'] ?>">
                <div class="item-badge <?= $item['type'] ?>"><?= strtoupper($item['type']) ?></div>
                <div class="item-category"><?= CATEGORIES[$item['category']] ?? $item['category'] ?></div>
                
                <?php if ($item['image_path'] && file_exists($item['image_path'])): ?>
                <div class="item-image">
                    <img src="<?= htmlspecialchars($item['image_path']) ?>" alt="Item image">
                </div>
                <?php else: ?>
                <div class="item-image placeholder">
                    <span class="placeholder-icon"><?= getCategoryIcon($item['category']) ?></span>
                </div>
                <?php endif; ?>

                <div class="item-body">
                    <h3 class="item-title"><?= htmlspecialchars($item['name']) ?></h3>
                    <p class="item-desc"><?= htmlspecialchars(substr($item['description'], 0, 100)) ?><?= strlen($item['description']) > 100 ? '...' : '' ?></p>
                    <div class="item-meta">
                        <span class="meta-location">📍 <?= htmlspecialchars($item['location']) ?></span>
                        <span class="meta-date">🕐 <?= timeAgo($item['created_at']) ?></span>
                    </div>
                    <?php if ($item['status'] === 'active'): ?>
                    <button class="claim-btn" onclick="openClaimModal(<?= $item['id'] ?>, '<?= htmlspecialchars(addslashes($item['name'])) ?>', '<?= $item['type'] ?>')">
                        <?= $item['type'] === 'lost' ? 'I Found This!' : 'This is Mine!' ?>
                    </button>
                    <?php else: ?>
                    <div class="resolved-badge">✓ Resolved</div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- REPORT LOST TAB -->
    <?php elseif ($activeTab === 'report_lost'): ?>
    <div class="tab-content">
        <div class="form-container">
            <div class="form-header">
                <div class="form-icon lost">⚑</div>
                <div>
                    <h2>Report a Lost Item</h2>
                    <p>Fill out as many details as possible to increase chances of recovery.</p>
                </div>
            </div>
            <?php include 'partials/item_form.php'; ?>
        </div>
    </div>

    <!-- REPORT FOUND TAB -->
    <?php elseif ($activeTab === 'report_found'): ?>
    <div class="tab-content">
        <div class="form-container">
            <div class="form-header">
                <div class="form-icon found">✦</div>
                <div>
                    <h2>Report a Found Item</h2>
                    <p>Help someone get their belongings back. Be a hero today!</p>
                </div>
            </div>
            <?php include 'partials/item_form.php'; ?>
        </div>
    </div>
    <?php endif; ?>
</main>

<!-- CLAIM MODAL -->
<div class="modal-overlay" id="claimModal">
    <div class="modal">
        <button class="modal-close" onclick="closeClaimModal()">×</button>
        <h2 class="modal-title">Make a Claim</h2>
        <p class="modal-subtitle" id="claimSubtitle"></p>
        <form method="POST" class="claim-form">
            <input type="hidden" name="action" value="claim">
            <input type="hidden" name="item_id" id="claimItemId">
            <div class="form-group">
                <label>Your Name</label>
                <input type="text" name="claimant_name" required placeholder="Full name">
            </div>
            <div class="form-group">
                <label>Contact Email</label>
                <input type="email" name="claimant_email" required placeholder="your@email.com">
            </div>
            <div class="form-group">
                <label>Phone Number</label>
                <input type="tel" name="claimant_phone" placeholder="+1 234 567 8900">
            </div>
            <div class="form-group">
                <label>Proof of Ownership / Description</label>
                <textarea name="claim_description" rows="4" required 
                          placeholder="Describe unique identifiers, proof of ownership, or how/when you found this item..."></textarea>
            </div>
            <button type="submit" class="submit-btn">Submit Claim</button>
        </form>
    </div>
</div>

<footer class="footer">
    <p>FindIt — Smart Lost & Found System &nbsp;·&nbsp; Built with care &nbsp;·&nbsp; <?= date('Y') ?></p>
</footer>

<script src="app.js"></script>
</body>
</html>
