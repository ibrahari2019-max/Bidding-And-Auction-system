<?php
require_once __DIR__ . '/../include/server.php';

$admin = require_admin_session($conn);

$users = [];
$res = mysqli_query($conn, 'SELECT id, fullname, email, username, phone FROM users ORDER BY id DESC');
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $users[] = $row;
    }
}

$admin_ppic = !empty($admin['ppic']) ? 'passport/' . $admin['ppic'] : '../images/faces/face28.png';
$asset_prefix = '../';
$active_nav = 'users';
$admin_avatar = $admin_ppic;
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <title>Users — AuctionHub</title>
    <?php include __DIR__ . '/../include/head-2026.php'; ?>
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.bootstrap5.min.css">
  </head>
  <body class="ui-2026">

    <?php include __DIR__ . '/../include/admin-nav.php'; ?>

    <main class="page-shell">
      <div class="page-header reveal-panel">
        <div>
          <p class="page-kicker">Administration / Directory</p>
          <h1 class="page-title">Users List</h1>
          <p class="page-subtitle">Registered bidder accounts and contact information.</p>
        </div>
      </div>

      <div class="surface-card reveal-panel">
        <div class="table-responsive">
          <table id="userTable" class="table-2026 table table-hover">
            <thead>
              <tr>
                <th>S/N</th>
                <th>Full Name</th>
                <th>Email</th>
                <th>Username</th>
                <th>Phone</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($users as $idx => $row): ?>
                <tr>
                  <td class="font-mono-num"><?= $idx + 1 ?></td>
                  <td class="fw-semibold"><?= e($row['fullname']) ?></td>
                  <td class="text-muted"><?= e($row['email']) ?></td>
                  <td class="font-mono-num"><?= e($row['username']) ?></td>
                  <td class="font-mono-num"><?= e($row['phone']) ?></td>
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
        $('#userTable').DataTable({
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
      });
    </script>
  </body>
</html>
