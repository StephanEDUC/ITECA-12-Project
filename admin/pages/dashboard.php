<?php
$sql ="
      SELECT
        COUNT(*) AS total
      FROM
        users
      ";
$query = $conn->prepare($sql);
$query->execute();
$total_users = $query->fetch()['total'];

$sql ="
      SELECT
        COUNT(*) AS total
      FROM
        products p
      ";
$query = $conn->prepare($sql);
$query->execute();
$total_products = $query->fetch()['total'];

$sql ="
      SELECT
        COUNT(*) AS total
      FROM
        orders
      ";
$query = $conn->prepare($sql);
$query->execute();
$total_orders = $query->fetch()['total'];
?>

<section>
  <div class="admin_page_header">
    <div>
      <h1>Admin Dashboard</h1>
      <p>Manage users, products, categories and orders.</p>
    </div>
  </div>

  <div class="admin_card">
    <p><strong>Total Users:</strong> <?= htmlspecialchars($total_users) ?></p>
    <p><strong>Total Products:</strong> <?= htmlspecialchars($total_products) ?></p>
    <p><strong>Total Orders:</strong> <?= htmlspecialchars($total_orders) ?></p>
  </div>
</section>
