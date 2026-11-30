<?php
$nav_active = isset($active_nav) ? $active_nav : '';
$nav_admin_name = isset($admin['username']) ? $admin['username'] : 'admin';
$nav_avatar = isset($admin_avatar) ? $admin_avatar : '../images/faces/face28.png';
?>
<div id="preloader" aria-hidden="true">
  <div class="loader-track"><div class="loader-bar"></div></div>
</div>

<header class="app-topbar">
  <div class="app-topbar-inner">
    <a class="brand-wordmark" href="dashboard.php">
      <img src="../images/logo/icon.png" alt="AuctionHub Admin" />
      <span>AuctionHub</span>
    </a>

    <nav class="topbar-nav" aria-label="Admin navigation">
      <a href="dashboard.php" class="topbar-link <?= $nav_active === 'dashboard' ? 'is-active' : '' ?>">Dashboard</a>
      <a href="categories.php" class="topbar-link <?= $nav_active === 'categories' ? 'is-active' : '' ?>">Categories</a>
      <a href="products.php" class="topbar-link <?= $nav_active === 'products' ? 'is-active' : '' ?>">Products</a>
      <a href="bidding.php" class="topbar-link <?= $nav_active === 'bidding' ? 'is-active' : '' ?>">Bidding</a>
      <a href="users.php" class="topbar-link <?= $nav_active === 'users' ? 'is-active' : '' ?>">Users</a>
    </nav>

    <div class="topbar-actions">
      <a href="profile.php" class="topbar-user" title="Admin Profile">
        <img src="<?= e($nav_avatar) ?>" alt="<?= e($nav_admin_name) ?>" class="topbar-avatar" onerror="this.src='../images/faces/face28.png'" />
        <span class="topbar-user-name"><?= e($nav_admin_name) ?></span>
      </a>
      <a href="logout.php" class="btn-signout" aria-label="Sign out">
        <i class="mdi mdi-logout" aria-hidden="true"></i>
        <span>Sign Out</span>
      </a>
      <button type="button" class="mobile-nav-toggle" id="mobileNavToggle" aria-expanded="false" aria-label="Toggle admin menu">
        <i class="mdi mdi-menu" aria-hidden="true"></i>
      </button>
    </div>
  </div>

  <nav class="mobile-drawer" id="mobileNavDrawer" aria-label="Mobile admin navigation">
    <a href="dashboard.php" class="topbar-link <?= $nav_active === 'dashboard' ? 'is-active' : '' ?>">Dashboard</a>
    <a href="categories.php" class="topbar-link <?= $nav_active === 'categories' ? 'is-active' : '' ?>">Categories</a>
    <a href="products.php" class="topbar-link <?= $nav_active === 'products' ? 'is-active' : '' ?>">Products</a>
    <a href="bidding.php" class="topbar-link <?= $nav_active === 'bidding' ? 'is-active' : '' ?>">Bidding</a>
    <a href="users.php" class="topbar-link <?= $nav_active === 'users' ? 'is-active' : '' ?>">Users</a>
    <a href="profile.php" class="topbar-link <?= $nav_active === 'profile' ? 'is-active' : '' ?>">Profile</a>
  </nav>
</header>
