<?php
require_once __DIR__ . '/../include/server.php';

$admin = require_admin_session($conn);

$bids = [];
$prod_res = mysqli_query($conn, 'SELECT id, deadline FROM products');
if ($prod_res) {
    while ($p = mysqli_fetch_assoc($prod_res)) {
        $highest = get_highest_bid_for_product($conn, $p['id']);
        if ($highest) {
            $highest['deadline'] = $p['deadline'];
            $bids[] = $highest;
        }
    }
}
usort($bids, function ($a, $b) {
    return (int)$b['id'] - (int)$a['id'];
});

$admin_ppic = !empty($admin['ppic']) ? 'passport/' . $admin['ppic'] : '../images/faces/face28.png';
$asset_prefix = '../';
$active_nav = 'bidding';
$admin_avatar = $admin_ppic;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>Bidding Records — AuctionHub</title>
  <?php include __DIR__ . '/../include/head-2026.php'; ?>
  <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
  <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.bootstrap5.min.css">
</head>
<body class="ui-2026">

  <?php include __DIR__ . '/../include/admin-nav.php'; ?>

  <main class="page-shell">
    <div class="page-header reveal-panel">
      <div>
        <p class="page-kicker">Administration / Auctions</p>
        <h1 class="page-title">Auction List</h1>
        <p class="page-subtitle">Leading bids per lot, bidder details, and live closing countdowns.</p>
      </div>
    </div>

    <div class="surface-card reveal-panel">
      <div class="table-responsive">
        <table id="productTable" class="table-2026 table table-hover">
          <thead>
            <tr>
              <th>No</th>
              <th>Product</th>
              <th>Open Price</th>
              <th>Hammer Price</th>
              <th>Fullname</th>
              <th>Email</th>
              <th>Time</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($bids as $idx => $row): ?>
              <tr class="bid-row">
                <td class="font-mono-num"><?= $idx + 1 ?></td>
                <td class="fw-semibold"><?= e($row['product_name']) ?></td>
                <td class="font-mono-num">₦<?= e(format_whole($row['current_price'])) ?></td>
                <td class="font-mono-num fw-bold" style="color: var(--accent);">₦<?= e(format_whole($row['bid_price'])) ?></td>
                <td><?= e($row['fullname']) ?></td>
                <td class="text-muted"><?= e($row['email']) ?></td>
                <td class="countdown font-mono-num" data-deadline="<?= e(date('c', strtotime($row['deadline']))) ?>" data-expired-label="CLOSED">--</td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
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
      $('#productTable').DataTable({
        dom: 'Blfrtip',
        pageLength: 5,
        lengthMenu: [5,10,25,50],
        ordering: true,
        searching: true,
        buttons: [
          {extend:'excelHtml5', text:'Export Excel', className:'btn-secondary-2026 btn-sm'},
          {extend:'pdfHtml5', text:'Export PDF', className:'btn-secondary-2026 btn-sm', orientation:'landscape', pageSize:'A4'}
        ]
      });
    });
  </script>
</body>
</html>
