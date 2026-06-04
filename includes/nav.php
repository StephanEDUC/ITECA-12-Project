<nav class="nav_bar">
  <div class="nav_logo">
    <a href="index.php?screen=shop">ITECA3-12</a>
  </div>

  <button class="nav_toggle" type="button" onclick="toggle_menu()">
    ☰
  </button>

  <ul class="nav_links" id="nav_links">
    <?php
    if (($_SESSION['user_type'] ?? '') === 'admin') {
      ?>
      <a href="admin/index.php">Admin</a>
      <?php
    }
    ?>
    <li><a href="index.php?screen=shop">Shop</a></li>
    <li><a href="index.php?screen=listings">Listings</a></li>
    <li><a href="index.php?screen=cart">Cart</a></li>

    <?php
    if (!isset($_SESSION['user_id'])) {
      ?>
      <li><a href="index.php?screen=login">Login</a></li>
      <li><a href="index.php?screen=register">Register</a></li>
      <?php
    } else {
      ?>
      <li><a href="index.php?screen=logout">Logout</a></li>
      <?php
    }
    ?>
  </ul>
</nav>