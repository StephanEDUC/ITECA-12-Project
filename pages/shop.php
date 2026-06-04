<?php
$function = $_POST['function'] ?? '';

switch ($function) {
  default:
    $search = $_GET['search'] ?? '';
    $category_id = $_GET['category'] ?? '';
    $page = $_GET['page'] ?? 1;

    $page = (int)$page;

    if ($page < 1) {
      $page = 1;
    }

    $limit = 10;
    $offset = ($page - 1) * $limit;

    $where ='
            WHERE
              p.stock_quantity > 0
            ';

    $params = [];

    if ($search !== '') {
      $where.='
              AND (p.product_name LIKE ?
              OR p.description LIKE ?)
              ';

      $params[] = "%$search%";
      $params[] = "%$search%";
    }

    if ($category_id !== '') {
      $where.='
              AND p.category_id = ?
              ';

      $params[] = $category_id;
    }

    $sql ="
          SELECT
            *
          FROM
            categories
          ORDER BY
            category_name ASC
          ";
    $query = $conn->prepare($sql);
    $query->execute();
    $categories = $query->fetchAll();

    $sql ="
          SELECT
            COUNT(*) AS total
          FROM
            products p
          ".$where."
          ";
    $query = $conn->prepare($sql);
    $query->execute($params);
    $total_products = $query->fetch()['total'];

    $total_pages = ceil($total_products / $limit);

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
          ".$where."
          ORDER BY
            p.created_at DESC
          LIMIT ".$limit."
          OFFSET ".$offset."
          ";
    $query = $conn->prepare($sql);
    $query->execute($params);
    $products = $query->fetchAll();
    ?>

    <section class="shop_page">
      <div class="shop_header">
        <div>
          <h1>Shop Products</h1>
          <p>Browse items listed by other customers.</p>
        </div>
      </div>

      <form method="GET" action="index.php" class="shop_filters">
        <input type="hidden" name="screen" value="shop">

        <div class="filter_group">
          <label>Search</label>
          <input type="text" class="filter_inps" name="search" placeholder="Search products..." value="<?=htmlspecialchars($search)?>">
        </div>

        <div class="filter_group">
          <label>Category</label>
          <select class="filter_inps" name="category">
            <option value="">All Categories</option>

            <?php
            foreach ($categories as $category) {
              ?>
              <option value="<?=$category['id']?>" <?=($category_id == $category['id'] ? 'selected' : '')?>><?=htmlspecialchars($category['category_name'])?></option>
              <?php
            }
            ?>
          </select>
        </div>

        <button class="filter_btn" type="submit">Filter</button>
        <a href="index.php?screen=shop" class="clear_filter">Clear</a>
      </form>

      <div class="shop_results_bar">
        <p>Showing <?=count($products)?> of <?=$total_products?> products</p>
      </div>

      <?php
      if (count($products) > 0) {
        ?>
        <div class="product_grid">
          <?php
          foreach ($products as $product) {
            ?>
            <div class="product_card">
              <div class="product_image">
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

              <div class="product_content">
                <div class="product_meta">
                  <span><?=htmlspecialchars($product['category_name'] ?? 'Uncategorised')?></span>
                </div>

                <h2><?=htmlspecialchars($product['product_name'])?></h2>

                <p class="product_description">
                  <?=htmlspecialchars(substr($product['description'] ?? '', 0, 90))?>
                  <?=((strlen($product['description'] ?? '') > 90) ? '...' : '')?>
                </p>

                <div class="product_bottom">
                  <strong>R<?=number_format($product['price'], 2)?></strong>
                  <small>Seller: <?=htmlspecialchars($product['seller_name'] ?? 'Unknown')?></small>
                </div>

                <div class="product_actions">
                  <a href="index.php?screen=product&id=<?=$product['id']?>" class="view_button">View</a>
                  <a href="index.php?screen=cart&add=<?=$product['id']?>" class="cart_button">Add to Cart</a>
                </div>
              </div>
            </div>
            <?php
          }
          ?>
        </div>
        <?php
      } else {
        ?>
        <div class="empty_state">
          <h2>No products found</h2>
          <p>Try changing your search or category filter.</p>
        </div>
        <?php
      }
      ?>

      <?php
      if ($total_pages > 1) {
        ?>
        <div class="pagination">
          <?php
          if ($page > 1) {
            ?>
            <a href="index.php?screen=shop&search=<?=urlencode($search)?>&category=<?=urlencode($category_id)?>&page=<?=$page - 1?>">Previous</a>
            <?php
          }
          ?>

          <?php
          for ($i = 1; $i <= $total_pages; $i++) {
            ?>
            <a href="index.php?screen=shop&search=<?=urlencode($search)?>&category=<?=urlencode($category_id)?>&page=<?=$i?>" class="<?=($i === $page ? 'active' : '')?>"><?=$i?></a>
            <?php
          }
          ?>

          <?php
          if ($page < $total_pages) {
            ?>
            <a href="index.php?screen=shop&search=<?=urlencode($search)?>&category=<?=urlencode($category_id)?>&page=<?=$page + 1?>">Next</a>
            <?php
          }
          ?>
        </div>
        <?php
      }
      ?>
    </section>

    <?php
  break;
}
?>