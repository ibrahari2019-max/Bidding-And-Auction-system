<?php
require_once __DIR__ . '/../include/server.php';

$admin = require_admin_session($conn);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    $product_name = trim($_POST['product_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = (float)($_POST['price'] ?? 0);
    $deadline_raw = trim($_POST['deadline'] ?? '');
    $category_id = (int)($_POST['category_id'] ?? 0);

    if ($product_name === '' || !is_finite($price) || $deadline_raw === '' || $category_id <= 0) {
        header('Location: products.php?msg=error');
        exit;
    }

    $check = mysqli_prepare($conn, 'SELECT id FROM products WHERE LOWER(product) = LOWER(?) LIMIT 1');
    mysqli_stmt_bind_param($check, 's', $product_name);
    mysqli_stmt_execute($check);
    $check_res = mysqli_stmt_get_result($check);
    $exists = $check_res && mysqli_fetch_assoc($check_res);
    mysqli_stmt_close($check);

    if ($exists) {
        header('Location: products.php?msg=exists');
        exit;
    }

    if (empty($_FILES['product_image']['name']) || $_FILES['product_image']['error'] !== UPLOAD_ERR_OK) {
        header('Location: products.php?msg=image_error');
        exit;
    }

    $upload_dir = __DIR__ . '/products/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    $ext = strtolower(pathinfo($_FILES['product_image']['name'], PATHINFO_EXTENSION)) ?: 'jpg';
    $filename = uniqid('prod_', true) . '.' . $ext;
    if (!move_uploaded_file($_FILES['product_image']['tmp_name'], $upload_dir . $filename)) {
        header('Location: products.php?msg=image_error');
        exit;
    }

    $ts = strtotime($deadline_raw);
    $deadline_sql = $ts ? date('Y-m-d H:i:s', $ts) : date('Y-m-d H:i:s', strtotime('+7 days'));

    $ins = mysqli_prepare(
        $conn,
        'INSERT INTO products (product, description, price, deadline, category_id, image) VALUES (?, ?, ?, ?, ?, ?)'
    );
    mysqli_stmt_bind_param($ins, 'ssdsis', $product_name, $description, $price, $deadline_sql, $category_id, $filename);
    $ok = mysqli_stmt_execute($ins);
    mysqli_stmt_close($ins);

    header('Location: products.php?msg=' . ($ok ? 'success' : 'error'));
    exit;
}

$categories = [];
$cat_res = mysqli_query($conn, 'SELECT * FROM categories ORDER BY id ASC');
if ($cat_res) {
    while ($row = mysqli_fetch_assoc($cat_res)) {
        $categories[] = $row;
    }
}

$products = [];
$prod_res = mysqli_query($conn, 'SELECT * FROM products WHERE deadline > NOW() ORDER BY id DESC');
if ($prod_res) {
    while ($row = mysqli_fetch_assoc($prod_res)) {
        $products[] = $row;
    }
}

$msg = $_GET['msg'] ?? null;
$admin_ppic = !empty($admin['ppic']) ? 'passport/' . $admin['ppic'] : '../images/faces/face28.png';
$asset_prefix = '../';
$active_nav = 'products';
$admin_avatar = $admin_ppic;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>Products — AuctionHub</title>
  <?php include __DIR__ . '/../include/head-2026.php'; ?>
  <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
  <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.bootstrap5.min.css">
</head>
<body class="ui-2026">

<?php if ($msg === 'success'): ?>
  <script>iziToast.success({title:'Success', message:'Product added successfully!', position:'topRight'});</script>
<?php elseif ($msg === 'error'): ?>
  <script>iziToast.error({title:'Error', message:'Failed to add product!', position:'topRight'});</script>
<?php elseif ($msg === 'exists'): ?>
  <script>iziToast.warning({title:'Warning', message:'Product already exists!', position:'topRight'});</script>
<?php elseif ($msg === 'image_error'): ?>
  <script>iziToast.error({title:'Error', message:'Please upload a product image!', position:'topRight'});</script>
<?php endif; ?>

  <?php include __DIR__ . '/../include/admin-nav.php'; ?>

  <main class="page-shell">
    <div class="page-header reveal-panel">
      <div>
        <p class="page-kicker">Administration / Inventory</p>
        <h1 class="page-title">Products</h1>
        <p class="page-subtitle">Create new auction listings and track active lot countdowns.</p>
      </div>
    </div>

    <div class="row g-4">
      <div class="col-lg-5">
        <div class="surface-card reveal-stagger" style="--stagger: 0;">
          <h2 class="h5 fw-bold mb-1">Add Product</h2>
          <p class="text-muted mb-4" style="font-size: 0.875rem;">Publish a new item to the live auction board.</p>
          <form method="post" action="products.php" enctype="multipart/form-data" class="d-flex flex-column gap-3">
            <div>
              <label for="product" class="form-label-2026">Product Name</label>
              <input type="text" id="product" name="product_name" class="form-control-2026" placeholder="e.g. Leica M6 Camera" required>
            </div>
            <div>
              <label for="description" class="form-label-2026">Product Description</label>
              <textarea id="description" name="description" class="form-control-2026" rows="3" placeholder="Condition, specifications, and highlights" required></textarea>
            </div>
            <div class="row g-3">
              <div class="col-sm-6">
                <label for="price" class="form-label-2026">Opening Price (₦)</label>
                <input type="number" id="price" name="price" class="form-control-2026 font-mono-num" step="0.01" placeholder="0.00" required>
              </div>
              <div class="col-sm-6">
                <label for="category" class="form-label-2026">Category</label>
                <select name="category_id" id="category" class="form-control-2026" required>
                  <option value="">Select Category</option>
                  <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int)$cat['id'] ?>"><?= e($cat['name']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
            <div>
              <label for="deadline" class="form-label-2026">Auction Deadline</label>
              <input type="datetime-local" id="deadline" name="deadline" class="form-control-2026" required>
            </div>
            <div>
              <label for="image" class="form-label-2026">Product Image</label>
              <input type="file" id="image" name="product_image" class="form-control-2026" accept="image/*" required>
              <div class="upload-preview-box">
                <img id="productPreviewImg" class="upload-preview-thumb" alt="Selected product preview" />
                <span id="productPreviewLabel" class="text-muted" style="font-size: 0.82rem;">No image selected yet.</span>
              </div>
            </div>
            <button type="submit" class="btn-primary-2026 w-100 mt-1" name="add_product">
              <span>Publish Product</span>
              <i class="mdi mdi-arrow-right btn-arrow" aria-hidden="true"></i>
            </button>
          </form>
        </div>
      </div>

      <div class="col-lg-7">
        <div class="surface-card reveal-stagger" style="--stagger: 1;">
          <h2 class="h5 fw-bold mb-3">Active Product List</h2>
          <div class="table-responsive">
            <table id="productsTable" class="table-2026 table table-hover">
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Product</th>
                  <th>Price</th>
                  <th>Countdown</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($products as $idx => $row): ?>
                  <tr class="product-row">
                    <td class="font-mono-num"><?= $idx + 1 ?></td>
                    <td class="fw-semibold"><?= e($row['product']) ?></td>
                    <td class="font-mono-num">₦<?= e(format_whole($row['price'])) ?></td>
                    <td class="countdown font-mono-num" data-deadline="<?= e(date('c', strtotime($row['deadline']))) ?>" data-expired-label="Expired" data-hide-row-on-expire="true">--</td>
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
      $('#productsTable').DataTable({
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

      var fileInput = document.getElementById('image');
      var thumb = document.getElementById('productPreviewImg');
      var label = document.getElementById('productPreviewLabel');
      if (fileInput) {
        fileInput.addEventListener('change', function () {
          var file = fileInput.files && fileInput.files[0];
          if (!file) return;
          label.textContent = file.name;
          var reader = new FileReader();
          reader.onload = function (e) {
            thumb.src = e.target.result;
            thumb.classList.add('has-file');
          };
          reader.readAsDataURL(file);
        });
      }
    });
  </script>
</body>
</html>
