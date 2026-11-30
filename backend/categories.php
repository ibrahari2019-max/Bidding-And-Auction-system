<?php
require_once __DIR__ . '/../include/server.php';

$admin = require_admin_session($conn);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_category'])) {
    $name = trim($_POST['name'] ?? '');
    if ($name === '') {
        header('Location: categories.php?msg=error');
        exit;
    }

    $check = mysqli_prepare($conn, 'SELECT id FROM categories WHERE LOWER(name) = LOWER(?) LIMIT 1');
    mysqli_stmt_bind_param($check, 's', $name);
    mysqli_stmt_execute($check);
    $check_res = mysqli_stmt_get_result($check);
    $exists = $check_res && mysqli_fetch_assoc($check_res);
    mysqli_stmt_close($check);

    if ($exists) {
        header('Location: categories.php?msg=exists');
        exit;
    }

    $ins = mysqli_prepare($conn, 'INSERT INTO categories (name) VALUES (?)');
    mysqli_stmt_bind_param($ins, 's', $name);
    $ok = mysqli_stmt_execute($ins);
    mysqli_stmt_close($ins);

    header('Location: categories.php?msg=' . ($ok ? 'success' : 'error'));
    exit;
}

$categories = [];
$cat_res = mysqli_query($conn, 'SELECT * FROM categories ORDER BY id ASC');
if ($cat_res) {
    while ($row = mysqli_fetch_assoc($cat_res)) {
        $categories[] = $row;
    }
}

$msg = $_GET['msg'] ?? null;
$admin_ppic = !empty($admin['ppic']) ? 'passport/' . $admin['ppic'] : '../images/faces/face28.png';
$asset_prefix = '../';
$active_nav = 'categories';
$admin_avatar = $admin_ppic;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>Categories — AuctionHub</title>
  <?php include __DIR__ . '/../include/head-2026.php'; ?>
  <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
  <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.bootstrap5.min.css">
</head>
<body class="ui-2026">

<?php if ($msg === 'success'): ?>
  <script>iziToast.success({title:'Success', message:'Category added successfully!', position:'topRight'});</script>
<?php elseif ($msg === 'exists'): ?>
  <script>iziToast.warning({title:'Warning', message:'Category already exists!', position:'topRight'});</script>
<?php elseif ($msg === 'error'): ?>
  <script>iziToast.error({title:'Error', message:'An error occurred!', position:'topRight'});</script>
<?php elseif ($msg === 'deleted'): ?>
  <script>iziToast.success({title:'Success', message:'Category deleted successfully!', position:'topRight'});</script>
<?php elseif ($msg === 'notfound'): ?>
  <script>iziToast.warning({title:'Warning', message:'Category not found!', position:'topRight'});</script>
<?php endif; ?>

  <?php include __DIR__ . '/../include/admin-nav.php'; ?>

  <main class="page-shell">
    <div class="page-header reveal-panel">
      <div>
        <p class="page-kicker">Administration / Catalog</p>
        <h1 class="page-title">Categories</h1>
        <p class="page-subtitle">Organize auction items into structured categories.</p>
      </div>
    </div>

    <div class="row g-4">
      <div class="col-lg-4">
        <div class="surface-card reveal-stagger" style="--stagger: 0;">
          <h2 class="h5 fw-bold mb-1">Register Category</h2>
          <p class="text-muted mb-4" style="font-size: 0.875rem;">Add a new category to the catalog.</p>
          <form id="categoryForm" method="post" action="categories.php">
            <div class="mb-3">
              <label for="categoryName" class="form-label-2026">Category Name</label>
              <input type="text" class="form-control-2026" id="categoryName" name="name" placeholder="e.g. Watches & Jewellery" required>
            </div>
            <div class="d-flex gap-2 justify-content-end">
              <button type="reset" class="btn-secondary-2026">Reset</button>
              <button type="submit" class="btn-primary-2026" name="add_category">Add Category</button>
            </div>
          </form>
        </div>
      </div>

      <div class="col-lg-8">
        <div class="surface-card reveal-stagger" style="--stagger: 1;">
          <h2 class="h5 fw-bold mb-3">Category List</h2>
          <div class="table-responsive">
            <table id="categoriesTable" class="table-2026 table table-hover">
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Category</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($categories as $idx => $row): ?>
                <tr>
                  <td class="font-mono-num"><?= $idx + 1 ?></td>
                  <td class="fw-semibold"><?= e($row['name']) ?></td>
                  <td>
                    <a href="delete_category.php?id=<?= (int)$row['id'] ?>" 
                       onclick="return confirm('Are you sure you want to delete this category?');" 
                       class="btn-danger-soft">
                       <i class="mdi mdi-delete-outline" aria-hidden="true"></i>
                       <span>Delete</span>
                    </a>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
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
      $('#categoriesTable').DataTable({
        dom: 'Bfrtip',
        pageLength: 5,
        lengthMenu: [5,10,25,50],
        ordering: true,
        searching: true,
        buttons: [
          { extend:'excelHtml5', text:'Export Excel', className:'btn-secondary-2026 btn-sm' },
          { extend:'pdfHtml5', text:'Export PDF', className:'btn-secondary-2026 btn-sm', orientation:'landscape', pageSize:'A4' }
        ]
      });
    });
  </script>
</body>
</html>
