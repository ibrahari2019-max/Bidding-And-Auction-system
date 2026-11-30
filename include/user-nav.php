<?php
$nav_active = isset($active_nav) ? $active_nav : '';
$nav_user_name = isset($display_name) ? $display_name : null;
?>
<div id="preloader" aria-hidden="true">
  <div class="loader-track"><div class="loader-bar"></div></div>
</div>

<header class="app-topbar">
  <div class="app-topbar-inner">
    <a class="brand-wordmark" href="dashboard.php">
      <img src="../images/logo/icon.png" alt="Auction House" />
      <span>AuctionHub</span>
    </a>

    <nav class="topbar-nav" aria-label="Primary navigation">
      <a href="dashboard.php" class="topbar-link <?= $nav_active === 'bidding' ? 'is-active' : '' ?>">Live Auctions</a>
      <a href="products.php" class="topbar-link <?= $nav_active === 'products' ? 'is-active' : '' ?>">My Winning Bids</a>
    </nav>

    <div class="topbar-actions">
      <?php if ($nav_user_name): ?>
        <span class="topbar-user">
          <img src="../images/faces/face28.png" alt="<?= e($nav_user_name) ?>" class="topbar-avatar" />
          <span class="topbar-user-name"><?= e($nav_user_name) ?></span>
        </span>
        <a href="logout.php" class="btn-signout" aria-label="Sign out">
          <i class="mdi mdi-logout" aria-hidden="true"></i>
          <span>Sign Out</span>
        </a>
      <?php else: ?>
        <a href="../login.php" class="btn-signout" aria-label="Sign in">
          <i class="mdi mdi-login" aria-hidden="true"></i>
          <span>Sign In</span>
        </a>
      <?php endif; ?>
      <button type="button" class="mobile-nav-toggle" id="mobileNavToggle" aria-expanded="false" aria-label="Toggle navigation menu">
        <i class="mdi mdi-menu" aria-hidden="true"></i>
      </button>
    </div>
  </div>

  <nav class="mobile-drawer" id="mobileNavDrawer" aria-label="Mobile navigation">
    <a href="dashboard.php" class="topbar-link <?= $nav_active === 'bidding' ? 'is-active' : '' ?>">Live Auctions</a>
    <a href="products.php" class="topbar-link <?= $nav_active === 'products' ? 'is-active' : '' ?>">My Winning Bids</a>
  </nav>
</header>
