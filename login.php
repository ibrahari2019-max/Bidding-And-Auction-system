<?php
require_once __DIR__ . '/include/server.php';

$next_url = '';
if (isset($_GET['next']) && is_string($_GET['next']) && strpos($_GET['next'], 'users/') === 0) {
    $next_url = $_GET['next'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['signin'])) {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $next_post = trim($_POST['next'] ?? '');
    $safe_next = ($next_post !== '' && strpos($next_post, 'users/') === 0 && strpos($next_post, '//') === false)
        ? $next_post
        : 'users/dashboard.php';

    $stmt = mysqli_prepare($conn, 'SELECT id, email, password FROM users WHERE LOWER(email) = LOWER(?) LIMIT 1');
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 's', $email);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $user = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);

        if ($user && (password_verify($password, $user['password']) || $password === $user['password'])) {
            $_SESSION['user_email'] = $user['email'];
            session_write_close();
            header('Location: ' . $safe_next);
            exit;
        }
    }

    $err_url = 'login.php?msg=error';
    if ($next_post !== '') {
        $err_url .= '&next=' . urlencode($safe_next);
    }
    header('Location: ' . $err_url);
    exit;
}

$msg = $_GET['msg'] ?? null;
$asset_prefix = '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>User Login — AuctionHub</title>
  <?php include __DIR__ . '/include/head-2026.php'; ?>
</head>
<body class="ui-2026">

<?php if ($msg === 'success'): ?>
  <script>
    iziToast.success({ title: 'Success', message: 'Signup successful! You can now sign in.', position: 'topRight' });
  </script>
<?php elseif ($msg === 'error'): ?>
  <script>
    iziToast.error({ title: 'Error', message: 'Invalid email or password!', position: 'topRight' });
  </script>
<?php elseif ($msg === 'auth_required'): ?>
  <script>
    iziToast.info({ title: 'Sign In Required', message: 'Please sign in to view your winning bids.', position: 'topRight' });
  </script>
<?php endif; ?>

  <main class="auth-viewport">
    <section class="auth-visual-pane" aria-hidden="true">
      <div class="auth-ambient-mesh"></div>
      <div class="brand-wordmark" style="color: #ffffff; position: relative; z-index: 2;">
        <img src="images/logo/icon.png" alt="AuctionHub" style="filter: brightness(0) invert(1);" />
        <span>AuctionHub</span>
      </div>

      <div class="auth-visual-content reveal-panel">
        <h1 class="auth-visual-title">Curated auctions, real-time precision.</h1>
        <p class="auth-visual-copy">
          Discover verified listings across electronics, vehicles, and design pieces. Track live countdowns and place competitive bids in seconds.
        </p>

        <div class="auth-showcase-grid">
          <div class="auth-showcase-tile">
            <img src="backend/products/prod_68b2b01691a863.68063407.jpg" alt="" />
          </div>
          <div class="auth-showcase-tile">
            <img src="backend/products/prod_68b38345cb6030.20103640.jpg" alt="" />
          </div>
          <div class="auth-showcase-tile">
            <img src="backend/products/prod_68b6f9e6b1af72.38649819.jpg" alt="" />
          </div>
        </div>
      </div>

      <p style="position: relative; z-index: 2; color: #94a3b8; font-size: 0.85rem; margin: 0;">
        Live Bidding Platform &middot; Transparent Hammer Pricing
      </p>
    </section>

    <section class="auth-form-pane">
      <div class="auth-card reveal-panel">
        <div class="mb-4">
          <a href="login.php" class="brand-wordmark mb-3">
            <img src="images/logo/icon.png" alt="AuctionHub" />
            <span>AuctionHub</span>
          </a>
          <h2 class="h3 fw-bold mb-1">Welcome back</h2>
          <p class="text-muted mb-0" style="font-size: 0.92rem;">Sign in to your bidder account to continue.</p>
        </div>

        <form method="POST" action="login.php">
          <?php if ($next_url !== ''): ?>
            <input type="hidden" name="next" value="<?= e($next_url) ?>">
          <?php endif; ?>
          <div class="mb-3">
            <label for="email" class="form-label-2026">Email</label>
            <input type="email" class="form-control-2026" id="email" name="email" placeholder="you@example.com" required autocomplete="email">
          </div>

          <div class="mb-4">
            <label for="password" class="form-label-2026">Password</label>
            <div class="password-wrap">
              <input type="password" class="form-control-2026" id="password" name="password" placeholder="Enter your password" required autocomplete="current-password" style="padding-right: 68px;">
              <button type="button" class="password-toggle-btn" id="toggleUserPwd" aria-label="Toggle password visibility">Show</button>
            </div>
          </div>

          <button type="submit" class="btn-primary-2026 w-100" name="signin">
            <span>Sign In</span>
            <i class="mdi mdi-arrow-right btn-arrow" aria-hidden="true"></i>
          </button>

          <div class="mt-4 pt-3 d-flex justify-content-between align-items-center" style="border-top: 1px solid var(--border-hairline); font-size: 0.88rem;">
            <span class="text-muted">New here? <a href="signup.php" class="fw-semibold text-decoration-none" style="color: var(--accent);">Create account</a></span>
            <a href="backend/login.php" class="text-muted text-decoration-none">Admin Portal</a>
          </div>
        </form>
      </div>
    </section>
  </main>

  <script>
    document.getElementById('toggleUserPwd')?.addEventListener('click', function () {
      var input = document.getElementById('password');
      var isHidden = input.type === 'password';
      input.type = isHidden ? 'text' : 'password';
      this.textContent = isHidden ? 'Hide' : 'Show';
    });
  </script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
