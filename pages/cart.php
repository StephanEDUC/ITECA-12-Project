<?php
$function = $_POST['function'] ?? '';

function get_cart_id($conn, $customer_id) {
  $sql ="
        SELECT
          id
        FROM
          carts
        WHERE
          customer_id = ?
          LIMIT 1
        ";
  $query = $conn->prepare($sql);
  $query->execute([$customer_id]);
  $cart = $query->fetch();

  if ($cart) {
    return $cart['id'];
  }

  $sql ="
        INSERT INTO
          carts
          (customer_id)
        VALUES
          (?)
        ";
  $query = $conn->prepare($sql);
  $query->execute([$customer_id]);

  return $conn->lastInsertId();
}

switch ($function) {
  case 'update_cart_quantity':
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      echo json_encode([
        'success' => false,
        'message' => 'Invalid request method.'
      ]);
      exit;
    }

    if (!isset($_SESSION['user_id'])) {
      echo json_encode([
        'success' => false,
        'message' => 'You must be logged in to update your cart.'
      ]);
      exit;
    }

    $cart_item_id = $_POST['cart_item_id'] ?? '';
    $action = $_POST['action_type'] ?? '';

    if ($cart_item_id === '' || $action === '') {
      echo json_encode([
        'success' => false,
        'message' => 'Invalid cart item.'
      ]);
      exit;
    }

    try {
      $sql ="
            SELECT
              ci.*,
              p.stock_quantity
            FROM
              cart_items ci
            INNER JOIN
              carts
                ON ci.cart_id = carts.id
            INNER JOIN
              products p
                ON ci.product_id = p.id
            WHERE
              ci.id = ?
              AND carts.customer_id = ?
            LIMIT 1
            ";
      $query = $conn->prepare($sql);
      $query->execute([$cart_item_id, $_SESSION['user_id']]);
      $cart_item = $query->fetch();

      if (!$cart_item) {
        echo json_encode([
          'success' => false,
          'message' => 'Cart item not found.'
        ]);
        exit;
      }

      $quantity = (int)$cart_item['quantity'];

      if ($action === 'increase') {
        if ($quantity >= $cart_item['stock_quantity']) {
          echo json_encode([
            'success' => false,
            'message' => 'You cannot add more than the available stock.'
          ]);
          exit;
        }

        $quantity++;
      }

      if ($action === 'decrease') {
        if ($quantity <= 1) {
          echo json_encode([
            'success' => false,
            'message' => 'Quantity cannot be less than 1. Use remove instead.'
          ]);
          exit;
        }

        $quantity--;
      }

      $sql ="
            UPDATE
              cart_items
            SET
              quantity = ?
            WHERE
              id = ?
            ";
      $query = $conn->prepare($sql);
      $query->execute([$quantity, $cart_item_id]);

      echo json_encode([
        'success' => true,
        'message' => 'Cart updated successfully.'
      ]);
      exit;

    } catch (PDOException $e) {
      echo json_encode([
        'success' => false,
        'message' => 'Database error. Please try again.'
      ]);
      exit;
    }

  break;

  case 'remove_cart_item':
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      echo json_encode([
        'success' => false,
        'message' => 'Invalid request method.'
      ]);
      exit;
    }

    if (!isset($_SESSION['user_id'])) {
      echo json_encode([
        'success' => false,
        'message' => 'You must be logged in to update your cart.'
      ]);
      exit;
    }

    $cart_item_id = $_POST['cart_item_id'] ?? '';

    if ($cart_item_id === '') {
      echo json_encode([
        'success' => false,
        'message' => 'Invalid cart item.'
      ]);
      exit;
    }

    try {
      $sql ="
            DELETE
              ci
            FROM
              cart_items ci
            INNER JOIN
              carts c
                ON ci.cart_id = c.id
            WHERE
              ci.id = ?
              AND c.customer_id = ?
            ";
      $query = $conn->prepare($sql);
      $query->execute([$cart_item_id, $_SESSION['user_id']]);

      echo json_encode([
        'success' => true,
        'message' => 'Item removed from cart.'
      ]);
      exit;

    } catch (PDOException $e) {
      echo json_encode([
        'success' => false,
        'message' => 'Database error. Please try again.'
      ]);
      exit;
    }

  break;

  default:
    $cart_message = '';

    if (!isset($_SESSION['user_id'])) {
      ?>
      <section class="cart_page">
        <div class="empty_state">
          <h2>Please login first</h2>
          <p>You need to be logged in before you can view your cart.</p>
          <a href="index.php?screen=login" class="cart_checkout_button">Login</a>
        </div>
      </section>
      <?php
      break;
    }

    $customer_id = $_SESSION['user_id'];
    $cart_id = get_cart_id($conn, $customer_id);

    if (isset($_GET['add']) && is_numeric($_GET['add'])) {
      $product_id = $_GET['add'];

      try {
        $sql ="
              SELECT
                p.*
              FROM
                products p
              WHERE
                p.id = ?
              LIMIT 1
              ";
        $query = $conn->prepare($sql);
        $query->execute([$product_id]);
        $product = $query->fetch();

        if (!$product) {
          $cart_message = 'Product could not be added.';
        } else {
          $sql ="
                SELECT
                  *
                FROM
                  cart_items
                WHERE
                  cart_id = ?
                  AND product_id = ?
                LIMIT 1
                ";
          $query = $conn->prepare($sql);
          $query->execute([$cart_id, $product_id]);
          $existing_item = $query->fetch();

          if ($existing_item) {
            $new_quantity = $existing_item['quantity'] + 1;

            if ($new_quantity > $product['stock_quantity']) {
              $cart_message = 'You cannot add more than the available stock.';
            } else {
              $sql ="
                    UPDATE
                      cart_items
                    SET
                      quantity = ?
                    WHERE
                      id = ?
                    ";
              $query = $conn->prepare($sql);
              $query->execute([$new_quantity, $existing_item['id']]);

              $cart_message = 'Product quantity updated in cart.';
            }
          } else {
            $sql ="
                  INSERT INTO
                    cart_items
                  (
                    cart_id,
                    product_id,
                    quantity
                  )
                  VALUES
                  (
                    ?,
                    ?,
                    1
                  )
                  ";
            $query = $conn->prepare($sql);
            $query->execute([$cart_id, $product_id]);

            $cart_message = 'Product added to cart.';
          }
        }

      } catch (PDOException $e) {
        $cart_message = 'Database error. Please try again.';
      }
    }

    $sql ="
          SELECT
            ci.id AS cart_item_id,
            ci.quantity,
            p.id AS product_id,
            p.product_name,
            p.price,
            p.stock_quantity,
            p.image_path,
            c.category_name
          FROM
            cart_items ci
          INNER JOIN
            products p
              ON ci.product_id = p.id
          LEFT JOIN
            categories c
              ON p.category_id = c.id
          WHERE
            ci.cart_id = ?
          ORDER BY
            ci.id DESC
          ";
    $query = $conn->prepare($sql);
    $query->execute([$cart_id]);
    $cart_items = $query->fetchAll();

    $cart_total = 0;

    foreach ($cart_items as $item) {
      $cart_total += $item['price'] * $item['quantity'];
    }
    ?>

    <script>
      function update_cart_quantity(cart_item_id, action_type) {
        $('#cart_message').html('');

        $.post("index.php?screen=cart",
        {
          function: 'update_cart_quantity',
          cart_item_id: cart_item_id,
          action_type: action_type
        },
        function(response){
          if (response.success) {
            $('#cart_message').html('<p class="success_message">' + response.message + '</p>');
            window.location.href = 'index.php?screen=cart';
          } else {
            $('#cart_message').html('<p class="error_message">' + response.message + '</p>');
          }
        }, 'json'
        ).fail(function(xhr) {
          console.log('Error:', xhr.status, xhr.responseText);
          $('#cart_message').html('<p class="error_message">Something went wrong. Please try again.</p>');
        });
      }

      function remove_cart_item(cart_item_id) {
        $('#cart_message').html('');

        $.post("index.php?screen=cart",
        {
          function: 'remove_cart_item',
          cart_item_id: cart_item_id
        },
        function(response){
          if (response.success) {
            $('#cart_message').html('<p class="success_message">' + response.message + '</p>');
            window.location.href = 'index.php?screen=cart';
          } else {
            $('#cart_message').html('<p class="error_message">' + response.message + '</p>');
          }
        }, 'json'
        ).fail(function(xhr) {
          console.log('Error:', xhr.status, xhr.responseText);
          $('#cart_message').html('<p class="error_message">Something went wrong. Please try again.</p>');
        });
      }
    </script>

    <section class="cart_page">
      <div class="cart_header">
        <div>
          <h1>Your Cart</h1>
          <p>Review your selected products before checkout.</p>
        </div>

        <a href="index.php?screen=shop" class="cart_back_button">Continue Shopping</a>
      </div>

      <div id="cart_message">
        <?php
        if ($cart_message !== '') {
          ?>
          <p class="success_message"><?=htmlspecialchars($cart_message)?></p>
          <?php
        }
        ?>
      </div>

      <?php
      if (count($cart_items) > 0) {
        ?>
        <div class="cart_table_wrap">
          <table class="cart_table">
            <thead>
              <tr>
                <th>Product</th>
                <th>Category</th>
                <th>Price</th>
                <th>Quantity</th>
                <th>Stock</th>
                <th>Subtotal</th>
                <th>Action</th>
              </tr>
            </thead>

            <tbody>
              <?php
              foreach ($cart_items as $item) {
                $subtotal = $item['price'] * $item['quantity'];
                ?>
                <tr>
                  <td>
                    <div class="cart_product">
                      <div class="cart_product_image">
                        <?php
                        if (!empty($item['image_path'])) {
                          ?>
                          <img src="<?=htmlspecialchars($item['image_path'])?>" alt="<?=htmlspecialchars($item['product_name'])?>">
                          <?php
                        } else {
                          ?>
                          <span>No Image</span>
                          <?php
                        }
                        ?>
                      </div>

                      <div>
                        <strong><?=htmlspecialchars($item['product_name'])?></strong>
                        <a href="index.php?screen=product&id=<?=$item['product_id']?>">View product</a>
                      </div>
                    </div>
                  </td>

                  <td><?=htmlspecialchars($item['category_name'] ?? 'Uncategorised')?></td>
                  <td>R<?=number_format($item['price'], 2)?></td>

                  <td>
                    <div class="quantity_controls">
                      <input type="button" value="-" onclick="update_cart_quantity(<?=$item['cart_item_id']?>, 'decrease')">
                      <span><?=htmlspecialchars($item['quantity'])?></span>
                      <input type="button" value="+" onclick="update_cart_quantity(<?=$item['cart_item_id']?>, 'increase')">
                    </div>
                  </td>

                  <td><?=htmlspecialchars($item['stock_quantity'])?></td>
                  <td><strong>R<?=number_format($subtotal, 2)?></strong></td>
                  <td><input type="button" class="remove_button" value="Remove" onclick="remove_cart_item(<?=$item['cart_item_id']?>)"></td>
                </tr>
                <?php
              }
              ?>
            </tbody>
          </table>
        </div>

        <div class="cart_summary">
          <div>
            <p>Total</p>
            <h2>R<?=number_format($cart_total, 2)?></h2>
          </div>

          <a href="index.php?screen=checkout" class="cart_checkout_button">Proceed to Checkout</a>
        </div>
        <?php
      } else {
        ?>
        <div class="empty_state">
          <h2>Your cart is empty</h2>
          <p>Add products from the shop to begin your order.</p>
          <a href="index.php?screen=shop" class="cart_checkout_button">Go to Shop</a>
        </div>
        <?php
      }
      ?>
    </section>

    <?php
  break;
}
?>
