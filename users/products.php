<?php
require_once __DIR__ . '/../include/server.php';

$user = get_current_user_row($conn);
if (!$user) {
    header('Location: ../login.php?msg=auth_required&next=' . urlencode('users/products.php'));
    exit;
}

$bids = [];
$prod_res = mysqli_query($conn, 'SELECT id, product FROM products ORDER BY id DESC');
if ($prod_res) {
    while ($p = mysqli_fetch_assoc($prod_res)) {
        $highest = get_highest_bid_for_product($conn, $p['id']);
        if ($highest && strcasecmp($highest['email'], $user['email']) === 0) {
            $bids[] = [
                'id' => $p['id'],
                'product' => $p['product'],
                'current_price' => $highest['bid_price'],
            ];
        }
    }
}

$asset_prefix = '../';
$active_nav = 'products';
$display_name = $user['fullname'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>My Winning Bids — AuctionHub</title>
  <?php include __DIR__ . '/../include/head-2026.php'; ?>
  <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
  <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.bootstrap5.min.css">
</head>
<body class="ui-2026">

  <?php include __DIR__ . '/../include/user-nav.php'; ?>

  <main class="page-shell">
    <div class="page-header reveal-panel">
      <div>
        <p class="page-kicker">Bidder Portfolio &middot; Leading Offers</p>
        <h1 class="page-title">My Winning Bids</h1>
        <p class="page-subtitle">Items where your offer is currently the highest recorded bid.</p>
      </div>
      <a href="dashboard.php" class="btn-primary-2026">
        <span>Browse Auctions</span>
        <i class="mdi mdi-arrow-right btn-arrow" aria-hidden="true"></i>
      </a>
    </div>

    <div class="surface-card reveal-panel">
      <?php if (count($bids) > 0): ?>
        <div class="table-responsive">
          <table id="productTable" class="table-2026 table table-hover">
            <thead>
              <tr>
                <th>S/No</th>
                <th>Product</th>
                <th>Your Leading Bid</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($bids as $idx => $row): ?>
                <tr>
                  <td class="font-mono-num"><?= $idx + 1 ?></td>
                  <td class="fw-semibold"><?= e($row['product']) ?></td>
                  <td class="font-mono-num fw-bold" style="color: var(--success);">₦<?= e(format_money($row['current_price'])) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <div class="empty-state-panel" style="border: none; padding: 36px 16px;">
          <h2 class="h5 fw-semibold mb-2">You have no leading bids yet</h2>
          <p class="text-muted mb-3">Explore active auctions and place a bid to see your leading items here.</p>
          <a href="dashboard.php" class="btn-primary-2026">Explore Live Auctions</a>
        </div>
      <?php endif; ?>
    </div>
  </main>

  <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
  <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
  <script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
  <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.bootstrap5.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
  <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>

  <script>
    $(document).ready(function() {
      if ($('#productTable').length) {
        $('#productTable').DataTable({
          dom: 'Blfrtip',
          pageLength: 5,
          lengthMenu: [5, 10, 25, 50],
          ordering: true,
          searching: true,
          buttons: [
            { extend: 'excelHtml5', text: 'Export Excel', className: 'btn-secondary-2026 btn-sm' },
            { extend: 'pdfHtml5', text: 'Export PDF', className: 'btn-secondary-2026 btn-sm', orientation: 'landscape', pageSize: 'A4' }
          ]
        });
      }
    });
  </script>
</body>
</html>
