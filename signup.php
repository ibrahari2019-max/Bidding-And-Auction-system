<?php
require_once __DIR__ . '/include/server.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['signup'])) {
    $fullname = trim($_POST['fullname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');

    if ($fullname === '' || $email === '' || $username === '' || $phone === '' || $password === '') {
        header('Location: signup.php?msg=missing_fields');
        exit;
    }

    if ($password !== $confirm_password) {
        header('Location: signup.php?msg=password_mismatch');
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header('Location: signup.php?msg=invalid_email');
        exit;
    }

    $check_stmt = mysqli_prepare($conn, 'SELECT id FROM users WHERE LOWER(email) = LOWER(?) LIMIT 1');
    mysqli_stmt_bind_param($check_stmt, 's', $email);
    mysqli_stmt_execute($check_stmt);
    $check_res = mysqli_stmt_get_result($check_stmt);
    $exists = $check_res && mysqli_fetch_assoc($check_res);
    mysqli_stmt_close($check_stmt);

    if ($exists) {
        header('Location: signup.php?msg=exists');
        exit;
    }

    $hashed = password_hash($password, PASSWORD_BCRYPT);
    $ins_stmt = mysqli_prepare($conn, 'INSERT INTO users (fullname, email, phone, username, password) VALUES (?, ?, ?, ?, ?)');
    mysqli_stmt_bind_param($ins_stmt, 'sssss', $fullname, $email, $phone, $username, $hashed);
    $ok = mysqli_stmt_execute($ins_stmt);
    mysqli_stmt_close($ins_stmt);

    if ($ok) {
        header('Location: login.php?msg=success');
        exit;
    }
    header('Location: signup.php?msg=error');
    exit;
}

$msg = $_GET['msg'] ?? null;
$asset_prefix = '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>Create Account — AuctionHub</title>
  <?php include __DIR__ . '/include/head-2026.php'; ?>
</head>
<body class="ui-2026">

<?php if ($msg === 'exists'): ?>
  <script>iziToast.warning({ title: 'Warning', message: 'User already exists!', position: 'topRight' });</script>
<?php elseif ($msg === 'error'): ?>
  <script>iziToast.error({ title: 'Error', message: 'An error occurred!', position: 'topRight' });</script>
<?php elseif ($msg === 'password_mismatch'): ?>
  <script>iziToast.warning({ title: 'Warning', message: "Passwords didn't match!", position: 'topRight' });</script>
<?php elseif ($msg === 'missing_fields'): ?>
  <script>iziToast.warning({ title: 'Warning', message: 'Please fill in all fields!', position: 'topRight' });</script>
<?php elseif ($msg === 'invalid_email'): ?>
  <script>iziToast.warning({ title: 'Warning', message: 'Email is invalid', position: 'topRight' });</script>
<?php endif; ?>

  <main class="auth-viewport">
    <section class="auth-visual-pane" aria-hidden="true">
      <div class="auth-ambient-mesh"></div>
      <div class="brand-wordmark" style="color: #ffffff; position: relative; z-index: 2;">
        <img src="images/logo/icon.png" alt="AuctionHub" style="filter: brightness(0) invert(1);" />
        <span>AuctionHub</span>
      </div>

      <div class="auth-visual-content reveal-panel">
        <h1 class="auth-visual-title">Join verified live auctions in minutes.</h1>
        <p class="auth-visual-copy">
          Create your bidder profile to participate in active listings, track your leading offers, and win exclusive items.
        </p>
      </div>

      <p style="position: relative; z-index: 2; color: #94a3b8; font-size: 0.85rem; margin: 0;">
        Instant Registration &middot; Secure Bidding History
      </p>
    </section>

    <section class="auth-form-pane">
      <div class="auth-card is-wide reveal-panel">
        <div class="mb-4">
          <a href="login.php" class="brand-wordmark mb-3">
            <img src="images/logo/icon.png" alt="AuctionHub" />
            <span>AuctionHub</span>
          </a>
          <h2 class="h3 fw-bold mb-1">Create an account</h2>
          <p class="text-muted mb-0" style="font-size: 0.92rem;">Enter your details to start bidding.</p>
        </div>

        <form method="POST" action="signup.php">
          <div class="row g-3">
            <div class="col-md-6">
              <label for="fullname" class="form-label-2026">Full Name</label>
              <input type="text" class="form-control-2026" id="fullname" name="fullname" placeholder="Jane Doe" required>
            </div>
            <div class="col-md-6">
              <label for="email" class="form-label-2026">Email</label>
              <input type="email" class="form-control-2026" id="email" name="email" placeholder="you@example.com" required>
            </div>
            <div class="col-md-6">
              <label for="username" class="form-label-2026">Username</label>
              <input type="text" class="form-control-2026" id="username" name="username" placeholder="janedoe" required>
            </div>
            <div class="col-md-6">
              <label for="phone" class="form-label-2026">Phone Number</label>
              <input type="tel" class="form-control-2026" id="phone" name="phone" placeholder="+1 555-0100" required>
            </div>
            <div class="col-md-6">
              <label for="password" class="form-label-2026">Password</label>
              <input type="password" class="form-control-2026" id="password" name="password" placeholder="Create password" required>
            </div>
            <div class="col-md-6">
              <label for="confirm-password" class="form-label-2026">Confirm Password</label>
              <input type="password" class="form-control-2026" id="confirm-password" name="confirm_password" placeholder="Confirm password" required>
            </div>
          </div>

          <button type="submit" class="btn-primary-2026 w-100 mt-4" name="signup">
            <span>Create Account</span>
            <i class="mdi mdi-arrow-right btn-arrow" aria-hidden="true"></i>
          </button>

          <div class="mt-4 pt-3 text-center" style="border-top: 1px solid var(--border-hairline); font-size: 0.88rem;">
            <span class="text-muted">Already have an account? <a href="login.php" class="fw-semibold text-decoration-none" style="color: var(--accent);">Login here</a></span>
          </div>
        </form>
      </div>
    </section>
  </main>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
