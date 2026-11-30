<?php
require_once __DIR__ . '/../include/server.php';

$admin = require_admin_session($conn);

$top_bid_res = mysqli_query($conn, 'SELECT bid_price, created_at FROM bids ORDER BY bid_price DESC LIMIT 1');
$top_bid = $top_bid_res ? mysqli_fetch_assoc($top_bid_res) : null;
$highest_bid = $top_bid ? '$' . format_whole($top_bid['bid_price']) : '0';
$bid_date = $top_bid ? format_month_year($top_bid['created_at']) : '';

$users_cnt_row = mysqli_fetch_assoc(mysqli_query($conn, 'SELECT COUNT(*) AS cnt FROM users'));
$cats_cnt_row = mysqli_fetch_assoc(mysqli_query($conn, 'SELECT COUNT(*) AS cnt FROM categories'));
$prods_cnt_row = mysqli_fetch_assoc(mysqli_query($conn, 'SELECT COUNT(*) AS cnt FROM products'));

$total_users = (int)($users_cnt_row['cnt'] ?? 0);
$total_categories = (int)($cats_cnt_row['cnt'] ?? 0);
$total_products = (int)($prods_cnt_row['cnt'] ?? 0);

$admin_ppic = !empty($admin['ppic']) ? 'passport/' . $admin['ppic'] : '../images/faces/face28.png';
$asset_prefix = '../';
$active_nav = 'dashboard';
$admin_avatar = $admin_ppic;
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <title>Admin Dashboard — AuctionHub</title>
    <?php include __DIR__ . '/../include/head-2026.php'; ?>
  </head>
  <body class="ui-2026">

    <?php include __DIR__ . '/../include/admin-nav.php'; ?>

    <main class="page-shell">
      <div class="page-header reveal-panel">
        <div>
          <p class="page-kicker">Administration / Overview</p>
          <h1 class="page-title">Welcome back, <?= e($admin['username']) ?></h1>
          <p class="page-subtitle">Monitor active auctions, catalog totals, and bidder activity at a glance.</p>
        </div>
        <div class="d-flex gap-2">
          <button type="button" class="btn-secondary-2026" onclick="window.print()">
            <i class="mdi mdi-printer" aria-hidden="true"></i>
            <span>Print Summary</span>
          </button>
          <a href="products.php" class="btn-primary-2026">
            <i class="mdi mdi-plus" aria-hidden="true"></i>
            <span>Add Product</span>
          </a>
        </div>
      </div>

      <section class="kpi-grid" aria-label="Key metrics">
        <div class="kpi-card is-featured reveal-stagger" style="--stagger: 0;">
          <p class="kpi-label">Highest Bid Amount</p>
          <p class="kpi-value" data-countup><?= e($highest_bid) ?></p>
          <p class="kpi-foot"><?= $bid_date ? 'Recorded ' . e($bid_date) : 'No bids placed yet' ?></p>
        </div>

        <div class="kpi-card reveal-stagger" style="--stagger: 1;">
          <p class="kpi-label">Registered Users</p>
          <p class="kpi-value" data-countup><?= $total_users ?></p>
          <p class="kpi-foot">Verified bidder accounts</p>
        </div>

        <div class="kpi-card reveal-stagger" style="--stagger: 2;">
          <p class="kpi-label">Categories</p>
          <p class="kpi-value" data-countup><?= $total_categories ?></p>
          <p class="kpi-foot">Active catalog groups</p>
        </div>

        <div class="kpi-card reveal-stagger" style="--stagger: 3;">
          <p class="kpi-label">Products</p>
          <p class="kpi-value" data-countup><?= $total_products ?></p>
          <p class="kpi-foot">Listed auction lots</p>
        </div>
      </section>

      <section class="row g-4">
        <div class="col-lg-8">
          <div class="surface-card h-100 reveal-stagger" style="--stagger: 4;">
            <h2 class="h5 fw-bold mb-1">Workspace Shortcuts</h2>
            <p class="text-muted mb-4" style="font-size: 0.9rem;">Jump directly to management modules.</p>

            <div class="row g-3">
              <div class="col-sm-6">
                <a href="categories.php" class="btn-secondary-2026 w-100 justify-content-between py-3">
                  <span><i class="mdi mdi-view-list me-2" aria-hidden="true"></i>Manage Categories</span>
                  <i class="mdi mdi-arrow-right" aria-hidden="true"></i>
                </a>
              </div>
              <div class="col-sm-6">
                <a href="products.php" class="btn-secondary-2026 w-100 justify-content-between py-3">
                  <span><i class="mdi mdi-cube-outline me-2" aria-hidden="true"></i>Manage Products</span>
                  <i class="mdi mdi-arrow-right" aria-hidden="true"></i>
                </a>
              </div>
              <div class="col-sm-6">
                <a href="bidding.php" class="btn-secondary-2026 w-100 justify-content-between py-3">
                  <span><i class="mdi mdi-gavel me-2" aria-hidden="true"></i>View Auction Records</span>
                  <i class="mdi mdi-arrow-right" aria-hidden="true"></i>
                </a>
              </div>
              <div class="col-sm-6">
                <a href="users.php" class="btn-secondary-2026 w-100 justify-content-between py-3">
                  <span><i class="mdi mdi-account-group me-2" aria-hidden="true"></i>Registered Users</span>
                  <i class="mdi mdi-arrow-right" aria-hidden="true"></i>
                </a>
              </div>
            </div>
          </div>
        </div>

        <div class="col-lg-4">
          <div class="surface-card h-100 d-flex flex-column justify-content-between reveal-stagger" style="--stagger: 5;">
            <div class="d-flex align-items-center gap-3 mb-3">
              <img src="<?= e($admin_ppic) ?>" alt="<?= e($admin['username']) ?>" style="width: 56px; height: 56px; border-radius: 50%; object-fit: cover; border: 1px solid var(--border-hairline);" onerror="this.src='../images/faces/face28.png'" />
              <div>
                <h2 class="h6 fw-bold mb-0"><?= e($admin['username']) ?></h2>
                <p class="text-muted mb-0" style="font-size: 0.85rem;"><?= e($admin['email']) ?></p>
              </div>
            </div>
            <p class="text-muted mb-4" style="font-size: 0.88rem;">
              Keep auction listings current and update your administrator credentials anytime.
            </p>
            <a href="profile.php" class="btn-secondary-2026 w-100">Edit Admin Profile</a>
          </div>
        </div>
      </section>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  </body>
</html>
