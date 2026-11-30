<?php
require_once __DIR__ . '/../include/server.php';

$admin = require_admin_session($conn);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_admin'])) {
    $username = trim($_POST['username'] ?? '') ?: $admin['username'];
    $email = trim($_POST['email'] ?? '') ?: $admin['email'];
    $password_new = trim($_POST['password'] ?? '');
    $ppic = $admin['ppic'];

    if (!empty($_FILES['ppic']['name']) && $_FILES['ppic']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = __DIR__ . '/passport/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        $ext = strtolower(pathinfo($_FILES['ppic']['name'], PATHINFO_EXTENSION)) ?: 'jpg';
        $filename = 'admin_' . time() . '.' . $ext;
        if (move_uploaded_file($_FILES['ppic']['tmp_name'], $upload_dir . $filename)) {
            $ppic = $filename;
        }
    }

    if ($password_new !== '') {
        $hashed = password_hash($password_new, PASSWORD_BCRYPT);
        $upd = mysqli_prepare($conn, 'UPDATE admin SET username = ?, email = ?, password = ?, ppic = ? WHERE id = ?');
        mysqli_stmt_bind_param($upd, 'ssssi', $username, $email, $hashed, $ppic, $admin['id']);
    } else {
        $upd = mysqli_prepare($conn, 'UPDATE admin SET username = ?, email = ?, ppic = ? WHERE id = ?');
        mysqli_stmt_bind_param($upd, 'sssi', $username, $email, $ppic, $admin['id']);
    }

    mysqli_stmt_execute($upd);
    mysqli_stmt_close($upd);

    $_SESSION['admin_email'] = $email;
    session_write_close();
    header('Location: profile.php?msg=updated');
    exit;
}

$msg = $_GET['msg'] ?? null;
$ppic = !empty($admin['ppic']) ? 'passport/' . $admin['ppic'] : '../images/faces/face28.png';
$asset_prefix = '../';
$active_nav = 'profile';
$admin_avatar = $ppic;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>Admin Profile — AuctionHub</title>
  <?php include __DIR__ . '/../include/head-2026.php'; ?>
</head>
<body class="ui-2026">

<?php if ($msg === 'updated'): ?>
  <script>iziToast.success({title:'Success', message:'Profile updated successfully!', position:'topRight'});</script>
<?php endif; ?>

  <?php include __DIR__ . '/../include/admin-nav.php'; ?>

  <main class="page-shell">
    <div class="page-header reveal-panel">
      <div>
        <p class="page-kicker">Administration / Account</p>
        <h1 class="page-title">Admin Profile</h1>
        <p class="page-subtitle">Update your display name, email, password, or profile portrait.</p>
      </div>
    </div>

    <form method="post" action="profile.php" enctype="multipart/form-data">
      <div class="surface-card reveal-panel" style="max-width: 920px;">
        <div class="row g-4 align-items-center">
          <div class="col-md-4 text-center">
            <img
              id="profilePortraitPreview"
              src="<?= e($ppic) ?>"
              alt="Admin Profile"
              class="rounded-circle"
              style="width: 164px; height: 164px; object-fit: cover; border: 1px solid var(--border-hairline);"
              onerror="this.src='../images/faces/face28.png'"
            />
            <h2 class="h5 fw-bold mt-3 mb-1"><?= e($admin['username']) ?></h2>
            <p class="text-muted mb-0" style="font-size: 0.875rem;">Administrator</p>
          </div>

          <div class="col-md-8">
            <h3 class="h6 fw-bold mb-3 pb-2" style="border-bottom: 1px solid var(--border-hairline);">Profile Information</h3>
            <div class="row g-3">
              <div class="col-12">
                <label for="adminUsername" class="form-label-2026">Username</label>
                <input type="text" id="adminUsername" name="username" class="form-control-2026" value="<?= e($admin['username']) ?>" required>
              </div>
              <div class="col-sm-6">
                <label for="adminEmail" class="form-label-2026">Email</label>
                <input type="email" id="adminEmail" name="email" class="form-control-2026" value="<?= e($admin['email']) ?>" required>
              </div>
              <div class="col-sm-6">
                <label for="adminPassword" class="form-label-2026">New Password</label>
                <input type="password" id="adminPassword" name="password" class="form-control-2026" placeholder="Leave blank to keep current">
              </div>
              <div class="col-12">
                <label for="adminPpic" class="form-label-2026">Change Profile Image</label>
                <input type="file" id="adminPpic" name="ppic" class="form-control-2026" accept="image/*">
              </div>
            </div>

            <div class="d-flex flex-wrap gap-2 mt-4">
              <button class="btn-primary-2026" type="submit" name="update_admin">
                <span>Save Changes</span>
                <i class="mdi mdi-check" aria-hidden="true"></i>
              </button>
              <a href="logout.php" class="btn-danger-soft py-2 px-3">
                <i class="mdi mdi-logout" aria-hidden="true"></i>
                <span>Logout</span>
              </a>
            </div>
          </div>
        </div>
      </div>
    </form>
  </main>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    var ppicInput = document.getElementById('adminPpic');
    var portrait = document.getElementById('profilePortraitPreview');
    if (ppicInput && portrait) {
      ppicInput.addEventListener('change', function () {
        var file = ppicInput.files && ppicInput.files[0];
        if (!file) return;
        var reader = new FileReader();
        reader.onload = function (e) { portrait.src = e.target.result; };
        reader.readAsDataURL(file);
      });
    }
  </script>
</body>
</html>
