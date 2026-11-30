<?php
require_once __DIR__ . '/../include/server.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $identifier = trim($_POST['username'] ?? $_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    $stmt = mysqli_prepare(
        $conn,
        'SELECT id, username, email, password FROM admin WHERE LOWER(username) = LOWER(?) OR LOWER(email) = LOWER(?) LIMIT 1'
    );
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'ss', $identifier, $identifier);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $admin = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);

        if ($admin && (password_verify($password, $admin['password']) || $password === $admin['password'])) {
            $_SESSION['admin_email'] = $admin['email'];
            session_write_close();
            header('Location: dashboard.php');
            exit;
        }
    }

    header('Location: login.php?msg=error');
    exit;
}

$msg = $_GET['msg'] ?? null;
$asset_prefix = '../';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>Admin Login — AuctionHub</title>
  <?php include __DIR__ . '/../include/head-2026.php'; ?>
</head>
<body class="ui-2026">

<?php if ($msg === 'error'): ?>
  <script>
    iziToast.error({ title: 'Error', message: 'Invalid admin username or password!', position: 'topRight' });
  </script>
<?php endif; ?>

  <main class="auth-viewport">
    <section class="auth-visual-pane" aria-hidden="true">
      <div class="auth-ambient-mesh"></div>
      <div class="brand-wordmark" style="color: #ffffff; position: relative; z-index: 2;">
        <img src="../images/logo/icon.png" alt="AuctionHub" style="filter: brightness(0) invert(1);" />
        <span>AuctionHub</span>
      </div>

      <div class="auth-visual-content reveal-panel">
        <h1 class="auth-visual-title">Operations &amp; auction control center.</h1>
        <p class="auth-visual-copy">
          Manage product inventory, organize auction categories, monitor live hammer prices, and review registered bidder accounts.
        </p>
      </div>

      <p style="position: relative; z-index: 2; color: #94a3b8; font-size: 0.85rem; margin: 0;">
        Administrator Workspace &middot; Restricted Access
      </p>
    </section>

    <section class="auth-form-pane">
      <div class="auth-card reveal-panel">
        <div class="mb-4">
          <a href="login.php" class="brand-wordmark mb-3">
            <img src="../images/logo/icon.png" alt="AuctionHub" />
            <span>AuctionHub</span>
          </a>
          <h2 class="h3 fw-bold mb-1">Admin Sign In</h2>
          <p class="text-muted mb-0" style="font-size: 0.92rem;">Authenticate to access the management console.</p>
        </div>

        <form method="POST" action="login.php">
          <div class="mb-3">
            <label for="adminEmail" class="form-label-2026">Username or Email</label>
            <input type="text" class="form-control-2026" id="adminEmail" name="email" placeholder="admin" required autocomplete="username">
          </div>

          <div class="mb-4">
            <label for="passwordInput" class="form-label-2026">Password</label>
            <div class="password-wrap">
              <input type="password" class="form-control-2026" id="passwordInput" name="password" placeholder="Enter password" required autocomplete="current-password" style="padding-right: 68px;">
              <button type="button" class="password-toggle-btn" id="toggleAdminPwd" aria-label="Toggle password visibility">Show</button>
            </div>
          </div>

          <button type="submit" class="btn-primary-2026 w-100" name="login">
            <span>Sign In to Console</span>
            <i class="mdi mdi-arrow-right btn-arrow" aria-hidden="true"></i>
          </button>

          <div class="mt-4 pt-3 text-center" style="border-top: 1px solid var(--border-hairline); font-size: 0.88rem;">
            <a href="../login.php" class="text-muted text-decoration-none">Back to User Login</a>
          </div>
        </form>
      </div>
    </section>
  </main>

  <script>
    document.getElementById('toggleAdminPwd')?.addEventListener('click', function () {
      var input = document.getElementById('passwordInput');
      var isHidden = input.type === 'password';
      input.type = isHidden ? 'text' : 'password';
      this.textContent = isHidden ? 'Hide' : 'Show';
    });
  </script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
