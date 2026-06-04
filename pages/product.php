<?php
$function = $_POST['function'] ?? '';

switch ($function) {
  default:
    $product_id = $_GET['id'] ?? '';

    if ($product_id === '' || !is_numeric($product_id)) {
      ?>
      <section class="product_detail_page">
        <div class="empty_state">
          <h2>Product not found</h2>
          <p>No valid product was selected.</p>
          <a href="index.php?screen=shop" class="back_button">Back to Shop</a>
        </div>
      </section>
      <?php
      break;
    }

    $sql ="
          SELECT
            p.*,
            c.category_name,
            u.username AS seller_name
          FROM
            products p
          LEFT JOIN
            categories c
              ON p.category_id = c.id
          LEFT JOIN
            users u
              ON p.seller_id = u.id
          WHERE
            p.id = ?
          LIMIT 1
          ";
    $query = $conn->prepare($sql);
    $query->execute([$product_id]);
    $product = $query->fetch();

    if (!$product) {
      ?>
      <section class="product_detail_page">
        <div class="empty_state">
          <h2>Product not found</h2>
          <p>This product does not exist.</p>
          <a href="index.php?screen=shop" class="back_button">Back to Shop</a>
        </div>
      </section>
      <?php
      break;
    }
    ?>

    <section class="product_detail_page">
      <a href="index.php?screen=shop" class="back_button">← Back to Shop</a>

      <div class="product_detail_card">
        <div class="product_detail_image">
          <?php
          if (!empty($product['image_path'])) {
            ?>
            <img src="<?=htmlspecialchars($product['image_path'])?>" alt="<?=htmlspecialchars($product['product_name'])?>">
            <?php
          } else {
            ?>
            <div class="no_image">No Image</div>
            <?php
          }
          ?>
        </div>

        <div class="product_detail_content">
          <span class="detail_category"><?=htmlspecialchars($product['category_name'] ?? 'Uncategorised')?></span>

          <h1><?=htmlspecialchars($product['product_name'])?></h1>

          <p class="detail_price">R<?=number_format($product['price'], 2)?></p>

          <p class="detail_description"><?=nl2br(htmlspecialchars($product['description'] ?? ''))?></p>

          <div class="detail_info">
            <p><strong>Stock:</strong> <?=htmlspecialchars($product['stock_quantity'])?></p>
            <p><strong>Seller:</strong> <?=htmlspecialchars($product['seller_name'] ?? 'Unknown')?></p>
          </div>

          <a href="index.php?screen=cart&add=<?=$product['id']?>" class="cart_button detail_cart_button">Add to Cart</a>
        </div>
      </div>
    </section>

    <?php
  break;
}
?>