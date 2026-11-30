<?php
require_once __DIR__ . '/../include/server.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_bid'])) {
    $product_id = (int)($_POST['product_id'] ?? $_GET['id'] ?? 0);
    $stmt = mysqli_prepare($conn, 'SELECT * FROM products WHERE id = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 'i', $product_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $product = $res ? mysqli_fetch_assoc($res) : null;
    mysqli_stmt_close($stmt);

    if (!$product) {
        header('Location: dashboard.php');
        exit;
    }

    $bid_price = (float)($_POST['bid_price'] ?? 0);
    $user = get_current_user_row($conn);
    $fullname = trim($_POST['fullname'] ?? ($user['fullname'] ?? 'Guest'));
    $email = trim($_POST['email'] ?? ($user['email'] ?? 'Not available'));
    $phone = trim($_POST['phone'] ?? ($user['phone'] ?? 'Not available'));

    $highest = get_highest_bid_for_product($conn, $product_id);
    $current_price = $highest ? (float)$highest['bid_price'] : (float)$product['price'];

    if (!is_finite($bid_price) || $bid_price <= $current_price) {
        header('Location: place_bid.php?id=' . $product_id . '&msg=bid_too_low&min=' . urlencode($current_price));
        exit;
    }

    $ins = mysqli_prepare(
        $conn,
        'INSERT INTO bids (product_id, product_name, current_price, bid_price, fullname, email, phone) VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    mysqli_stmt_bind_param($ins, 'isddsss', $product_id, $product['product'], $current_price, $bid_price, $fullname, $email, $phone);
    mysqli_stmt_execute($ins);
    mysqli_stmt_close($ins);

    header('Location: dashboard.php?msg=bid_success&bid=' . urlencode($bid_price));
    exit;
}

$product_id = (int)($_GET['id'] ?? 0);
if (!$product_id) {
    header('Location: dashboard.php');
    exit;
}

$stmt = mysqli_prepare($conn, 'SELECT * FROM products WHERE id = ? LIMIT 1');
mysqli_stmt_bind_param($stmt, 'i', $product_id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$product = $res ? mysqli_fetch_assoc($res) : null;
mysqli_stmt_close($stmt);

if (!$product) {
    header('Location: dashboard.php');
    exit;
}

$user = get_current_user_row($conn);
$highest = get_highest_bid_for_product($conn, $product_id);
$highest_bid = $highest ? (float)$highest['bid_price'] : (float)$product['price'];

$fullname = $user ? $user['fullname'] : 'Guest';
$email = $user ? $user['email'] : 'Not available';
$phone = $user ? $user['phone'] : 'Not available';
$msg = $_GET['msg'] ?? null;
$min_bid = $_GET['min'] ?? null;
$deadline_iso = date('c', strtotime($product['deadline']));

$asset_prefix = '../';
$active_nav = 'bidding';
$display_name = $user ? $user['fullname'] : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>Place Bid — <?= e($product['product']) ?></title>
  <?php include __DIR__ . '/../include/head-2026.php'; ?>
</head>
<body class="ui-2026">
<?php if ($msg === 'bid_too_low'): ?>
  <script>
    iziToast.warning({
      title: 'Invalid Bid',
      message: 'Your bid must be higher than the current price of ₦<?= e(format_money($min_bid)) ?>.',
      position: 'topRight'
    });
  </script>
<?php elseif ($msg === 'error'): ?>
  <script>
    iziToast.error({
      title: 'Error',
      message: 'Error recording your bid. Please try again.',
      position: 'topRight'
    });
  </script>
<?php endif; ?>

  <?php include __DIR__ . '/../include/user-nav.php'; ?>

  <main class="page-shell">
    <div class="mb-4 reveal-panel">
      <a href="dashboard.php" class="btn-secondary-2026">
        <i class="mdi mdi-arrow-left" aria-hidden="true"></i>
        <span>Back to Live Auctions</span>
      </a>
    </div>

    <section class="bid-detail-card reveal-panel">
      <div class="bid-gallery">
        <img
          src="../backend/products/<?= e($product['image']) ?>"
          alt="<?= e($product['product']) ?>"
          referrerpolicy="no-referrer"
          onerror="this.parentElement.classList.add('is-fallback'); this.style.display='none';"
        />
        <div class="media-fallback" aria-hidden="true">
          <i class="mdi mdi-image-outline" style="font-size: 2.5rem;" aria-hidden="true"></i>
          <span><?= e($product['product']) ?></span>
        </div>
      </div>

      <div class="bid-module">
        <div>
          <p class="page-kicker">Lot #<?= (int)$product['id'] ?> &middot; Live Bidding</p>
          <h1 class="h2 fw-bold mb-2"><?= e($product['product']) ?></h1>
          <?php if (!empty($product['description'])): ?>
            <p class="text-muted mb-0" style="font-size: 0.95rem;"><?= e($product['description']) ?></p>
          <?php endif; ?>
        </div>

        <div class="bid-stat-strip">
          <div>
            <div class="bid-stat-label">Opening Price</div>
            <div class="bid-stat-value">₦<?= e(format_money($product['price'])) ?></div>
          </div>
          <div>
            <div class="bid-stat-label">Current Highest Bid</div>
            <div class="bid-stat-value" style="color: var(--accent);">₦<?= e(format_money($highest_bid)) ?></div>
          </div>
        </div>

        <div class="d-flex align-items-center justify-content-between" style="font-size: 0.875rem;">
          <span class="text-muted">Time Remaining</span>
          <span class="countdown font-mono-num fw-semibold" data-deadline="<?= e($deadline_iso) ?>">--</span>
        </div>

        <form method="post" action="place_bid.php" class="d-flex flex-column gap-3 mt-1">
          <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
          <input type="hidden" name="product_name" value="<?= e($product['product']) ?>">
          <input type="hidden" name="fullname" value="<?= e($fullname) ?>">
          <input type="hidden" name="email" value="<?= e($email) ?>">
          <input type="hidden" name="phone" value="<?= e($phone) ?>">

          <div>
            <div class="d-flex align-items-center justify-content-between mb-2">
              <label for="bidPriceInput" class="form-label-2026 mb-0">Your Bid Amount (₦)</label>
              <span class="text-muted" style="font-size: 0.78rem;">Min: ₦<?= e(format_money($highest_bid + 1)) ?></span>
            </div>
            <input
              type="number"
              id="bidPriceInput"
              name="bid_price"
              placeholder="Enter amount above ₦<?= e(format_money($highest_bid)) ?>"
              class="form-control-2026 font-mono-num"
              step="0.01"
              min="<?= e(number_format($highest_bid + 0.01, 2, '.', '')) ?>"
              required
            >
          </div>

          <div class="quick-bid-row" aria-label="Quick bid increments">
            <button type="button" class="quick-bid-btn" data-add="10">+₦10</button>
            <button type="button" class="quick-bid-btn" data-add="50">+₦50</button>
            <button type="button" class="quick-bid-btn" data-add="100">+₦100</button>
            <button type="button" class="quick-bid-btn" data-add="250">+₦250</button>
          </div>

          <button type="submit" class="btn-primary-2026 w-100 mt-1" name="place_bid">
            <span>Submit Bid</span>
            <i class="mdi mdi-gavel btn-arrow" aria-hidden="true"></i>
          </button>
        </form>
      </div>
    </section>
  </main>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    (function () {
      var basePrice = Number('<?= e($highest_bid) ?>');
      var input = document.getElementById('bidPriceInput');
      document.querySelectorAll('.quick-bid-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
          var add = Number(btn.dataset.add || 0);
          var nextVal = (basePrice + add).toFixed(2);
          input.value = nextVal;
          input.focus();
        });
      });
    })();
  </script>
</body>
</html>
