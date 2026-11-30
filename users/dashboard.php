<?php
require_once __DIR__ . '/../include/server.php';

$user = get_current_user_row($conn);
$msg = $_GET['msg'] ?? null;
$bid_amount = $_GET['bid'] ?? null;

$sql = "SELECT p.*, c.name AS category_name
        FROM products p
        LEFT JOIN categories c ON c.id = p.category_id
        WHERE p.deadline > NOW()
        ORDER BY p.id DESC";
$res = mysqli_query($conn, $sql);
$products = [];
$categories_map = [];

if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $highest = get_highest_bid_for_product($conn, $row['id']);
        $row['display_price'] = $highest ? $highest['bid_price'] : $row['price'];
        $cat = $row['category_name'] ?: 'Uncategorized';
        $row['category_name'] = $cat;
        $categories_map[$cat] = true;
        $products[] = $row;
    }
}
$category_list = array_keys($categories_map);

$asset_prefix = '../';
$active_nav = 'bidding';
$display_name = $user ? $user['fullname'] : null;
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <title>Live Auctions — AuctionHub</title>
    <?php include __DIR__ . '/../include/head-2026.php'; ?>
  </head>
  <body class="ui-2026">
    <?php if ($msg === 'bid_success'): ?>
      <script>
        iziToast.success({
          title: 'Bid Recorded',
          message: 'Your bid of $<?= e($bid_amount) ?> has been recorded successfully!',
          position: 'topRight'
        });
      </script>
    <?php endif; ?>

    <?php include __DIR__ . '/../include/user-nav.php'; ?>

    <main class="page-shell">
      <div class="page-header reveal-panel">
        <div>
          <p class="page-kicker">Marketplace &middot; Active Listings</p>
          <h1 class="page-title">
            <?= $user ? 'Welcome back, ' . e($user['fullname']) : 'Active Auctions' ?>
          </h1>
          <p class="page-subtitle">Browse open listings, monitor remaining time, and place competitive offers.</p>
        </div>
        <a href="products.php" class="btn-secondary-2026">
          <i class="mdi mdi-trophy-outline" aria-hidden="true"></i>
          <span>View My Leading Bids</span>
        </a>
      </div>

      <div class="catalog-toolbar reveal-panel">
        <div class="filter-segments" role="tablist" aria-label="Filter auctions by category">
          <button type="button" class="filter-tab is-active" data-category="all">All (<?= count($products) ?>)</button>
          <?php foreach ($category_list as $cat): ?>
            <button type="button" class="filter-tab" data-category="<?= e(strtolower($cat)) ?>"><?= e($cat) ?></button>
          <?php endforeach; ?>
        </div>

        <div class="search-field-wrap">
          <i class="mdi mdi-magnify" aria-hidden="true"></i>
          <input type="search" id="auctionSearch" class="search-field" placeholder="Search items or categories..." aria-label="Search auctions" />
        </div>
      </div>

      <?php if (count($products) > 0): ?>
        <div class="auction-grid" id="auctionGrid">
          <?php foreach ($products as $idx => $row): ?>
            <?php
              $deadline_iso = date('c', strtotime($row['deadline']));
              $search_blob = strtolower($row['product'] . ' ' . $row['category_name'] . ' ' . ($row['description'] ?? ''));
            ?>
            <article
              class="auction-card reveal-stagger"
              style="--stagger: <?= (int)$idx ?>;"
              data-category="<?= e(strtolower($row['category_name'])) ?>"
              data-search="<?= e($search_blob) ?>"
            >
              <div class="auction-card-media">
                <img
                  src="../backend/products/<?= e($row['image']) ?>"
                  alt="<?= e($row['product']) ?>"
                  referrerpolicy="no-referrer"
                  onerror="this.parentElement.classList.add('is-fallback'); this.style.display='none';"
                />
                <div class="media-fallback" aria-hidden="true">
                  <i class="mdi mdi-image-outline" style="font-size: 2rem;" aria-hidden="true"></i>
                  <span><?= e($row['product']) ?></span>
                </div>
              </div>

              <div class="auction-card-body">
                <div class="auction-meta-line">
                  <span><?= e($row['category_name']) ?></span>
                  <span aria-hidden="true">&middot;</span>
                  <span>Open Lot #<?= (int)$row['id'] ?></span>
                </div>

                <div>
                  <h2 class="auction-title"><?= e($row['product']) ?></h2>
                  <?php if (!empty($row['description'])): ?>
                    <p class="auction-desc mt-1"><?= e($row['description']) ?></p>
                  <?php endif; ?>
                </div>

                <div class="auction-pricing-row">
                  <div>
                    <span class="price-label">Current Price</span>
                    <span class="price-value">₦<?= e(format_money($row['display_price'])) ?></span>
                  </div>
                  <div>
                    <span class="price-label text-end">Time Left</span>
                    <span class="countdown countdown-readout" data-deadline="<?= e($deadline_iso) ?>">--</span>
                  </div>
                </div>

                <a href="place_bid.php?id=<?= (int)$row['id'] ?>" class="btn-primary-2026 w-100">
                  <span>Place Bid</span>
                  <i class="mdi mdi-arrow-right btn-arrow" aria-hidden="true"></i>
                </a>
              </div>
            </article>
          <?php endforeach; ?>
        </div>

        <div id="emptyFilterState" class="empty-state-panel mt-4" style="display: none;">
          <h3 class="h5 fw-semibold mb-2">No matching auctions</h3>
          <p class="text-muted mb-3">Try clearing your search term or selecting another category.</p>
          <button type="button" class="btn-secondary-2026" id="resetFiltersBtn">Reset Filters</button>
        </div>
      <?php else: ?>
        <div class="empty-state-panel reveal-panel">
          <img src="../images/no-data.webp" width="220" alt="No active auctions" class="mb-3" style="opacity: 0.85;" />
          <h2 class="h5 fw-semibold mb-2">No products available at the moment</h2>
          <p class="text-muted mb-0">Check back soon for new auction listings.</p>
        </div>
      <?php endif; ?>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
      (function () {
        var activeCategory = 'all';
        var searchInput = document.getElementById('auctionSearch');
        var filterTabs = document.querySelectorAll('.filter-tab');
        var cards = document.querySelectorAll('#auctionGrid .auction-card');
        var emptyState = document.getElementById('emptyFilterState');
        var resetBtn = document.getElementById('resetFiltersBtn');

        function applyFilters() {
          if (!cards.length) return;
          var q = (searchInput ? searchInput.value : '').trim().toLowerCase();
          var visibleCount = 0;

          cards.forEach(function (card) {
            var cat = card.dataset.category || '';
            var text = card.dataset.search || '';
            var matchCat = activeCategory === 'all' || cat === activeCategory;
            var matchSearch = !q || text.indexOf(q) !== -1;
            var show = matchCat && matchSearch;
            card.style.display = show ? 'flex' : 'none';
            if (show) visibleCount++;
          });

          if (emptyState) {
            emptyState.style.display = visibleCount === 0 ? 'block' : 'none';
          }
        }

        filterTabs.forEach(function (tab) {
          tab.addEventListener('click', function () {
            filterTabs.forEach(function (t) { t.classList.remove('is-active'); });
            tab.classList.add('is-active');
            activeCategory = tab.dataset.category || 'all';
            applyFilters();
            if (typeof window.animateAuctionGridFilter === 'function') {
              window.animateAuctionGridFilter();
            }
          });
        });

        if (searchInput) {
          searchInput.addEventListener('input', applyFilters);
        }

        if (resetBtn) {
          resetBtn.addEventListener('click', function () {
            activeCategory = 'all';
            if (searchInput) searchInput.value = '';
            filterTabs.forEach(function (t, i) { t.classList.toggle('is-active', i === 0); });
            applyFilters();
            if (typeof window.animateAuctionGridFilter === 'function') {
              window.animateAuctionGridFilter();
            }
          });
        }
      })();
    </script>
  </body>
</html>
