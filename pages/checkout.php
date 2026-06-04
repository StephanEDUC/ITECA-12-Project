<?php
$function = $_POST['function'] ?? '';

function get_checkout_cart($conn, $customer_id) {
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

  if (!$cart) {
    return [
      'cart_id' => null,
      'items' => [],
      'total' => 0
    ];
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
  $query->execute([$cart['id']]);
  $items = $query->fetchAll();

  $total = 0;

  foreach ($items as $item) {
    $total += $item['price'] * $item['quantity'];
  }

  return [
    'cart_id' => $cart['id'],
    'items' => $items,
    'total' => $total
  ];
}

switch ($function) {
  case 'place_order':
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
        'message' => 'You must be logged in to checkout.'
      ]);
      exit;
    }

    $payment_method = $_POST['payment_method'] ?? '';

    if ($payment_method === '') {
      echo json_encode([
        'success' => false,
        'message' => 'Please select a payment method.'
      ]);
      exit;
    }

    if (!in_array($payment_method, ['cash', 'card', 'eft'])) {
      echo json_encode([
        'success' => false,
        'message' => 'Invalid payment method.'
      ]);
      exit;
    }

    try {
      $customer_id = $_SESSION['user_id'];
      $cart_data = get_checkout_cart($conn, $customer_id);
      $cart_id = $cart_data['cart_id'];
      $cart_items = $cart_data['items'];
      $cart_total = $cart_data['total'];

      if (!$cart_id || count($cart_items) === 0) {
        echo json_encode([
          'success' => false,
          'message' => 'Your cart is empty.'
        ]);
        exit;
      }

      foreach ($cart_items as $item) {
        if ($item['quantity'] > $item['stock_quantity']) {
          echo json_encode([
            'success' => false,
            'message' => 'Not enough stock available for ' . $item['product_name'] . '.'
          ]);
          exit;
        }
      }

      $payment_status = 'pending';

      if ($payment_method === 'card' || $payment_method === 'eft') {
        $payment_status = 'successful';
      }

      $conn->beginTransaction();

      $sql ="
            INSERT INTO
              orders
            (
              buyer_id,
              total_amount,
              payment_method,
              payment_status
            )
            VALUES
            (
              ?,
              ?,
              ?,
              ?
            )
            ";
      $query = $conn->prepare($sql);
      $query->execute([
        $customer_id,
        $cart_total,
        $payment_method,
        $payment_status
      ]);

      $order_id = $conn->lastInsertId();

      foreach ($cart_items as $item) {
        $sql ="
              INSERT INTO
                order_items
              (
                order_id,
                product_id,
                quantity,
                price
              )
              VALUES
              (
                ?,
                ?,
                ?,
                ?
              )
              ";
        $query = $conn->prepare($sql);
        $query->execute([
          $order_id,
          $item['product_id'],
          $item['quantity'],
          $item['price']
        ]);

        $new_stock = $item['stock_quantity'] - $item['quantity'];

        $sql ="
              UPDATE
                products
              SET
                stock_quantity = ?
              WHERE
                id = ?
              ";
        $query = $conn->prepare($sql);
        $query->execute([
          $new_stock,
          $item['product_id']
        ]);
      }

      $sql ="
            DELETE FROM
              cart_items
            WHERE
              cart_id = ?
            ";
      $query = $conn->prepare($sql);
      $query->execute([$cart_id]);

      $conn->commit();

      echo json_encode([
        'success' => true,
        'message' => 'Order placed successfully.',
        'redirect' => 'index.php?screen=checkout&success=1&order_id=' . $order_id
      ]);
      exit;

    } catch (PDOException $e) {
      if ($conn->inTransaction()) {
        $conn->rollBack();
      }

      echo json_encode([
        'success' => false,
        'message' => 'Database error. Please try again.'
      ]);
      exit;
    }

  break;

  default:
    if (!isset($_SESSION['user_id'])) {
      ?>
      <section class="checkout_page">
        <div class="empty_state">
          <h2>Please login first</h2>
          <p>You need to be logged in before you can checkout.</p>
          <a href="index.php?screen=login" class="checkout_button">Login</a>
        </div>
      </section>
      <?php
      break;
    }

    if (isset($_GET['success']) && $_GET['success'] == '1') {
      $order_id = $_GET['order_id'] ?? '';
      ?>
      <section class="checkout_page">
        <div class="checkout_success">
          <h1>Order Placed Successfully</h1>
          <p>Your order has been created.</p>

          <?php
          if ($order_id !== '') {
            ?>
            <p class="order_number">Order Number: #<?=htmlspecialchars($order_id)?></p>
            <?php
          }
          ?>

          <div class="checkout_success_actions">
            <a href="index.php?screen=shop" class="checkout_button">Continue Shopping</a>
            <a href="index.php?screen=cart" class="checkout_secondary_button">Back to Cart</a>
          </div>
        </div>
      </section>
      <?php
      break;
    }

    $customer_id = $_SESSION['user_id'];
    $cart_data = get_checkout_cart($conn, $customer_id);
    $cart_items = $cart_data['items'];
    $cart_total = $cart_data['total'];
    ?>

    <script>
      function place_order() {
        $('#checkout_message').html('');

        $.post("index.php?screen=checkout",
        $('#checkout_form').serialize(),
        function(response){
          if (response.success) {
            $('#checkout_message').html('<p class="success_message">' + response.message + '</p>');
            window.location.href = response.redirect;
          } else {
            $('#checkout_message').html('<p class="error_message">' + response.message + '</p>');
          }
        }, 'json'
        ).fail(function(xhr) {
          console.log('Error:', xhr.status, xhr.responseText);
          $('#checkout_message').html('<p class="error_message">Something went wrong. Please try again.</p>');
        });
      }
    </script>

    <section class="checkout_page">
      <div class="checkout_header">
        <div>
          <h1>Checkout</h1>
          <p>Review your order and choose a payment method.</p>
        </div>

        <a href="index.php?screen=cart" class="checkout_secondary_button">Back to Cart</a>
      </div>

      <div id="checkout_message"></div>

      <?php
      if (count($cart_items) > 0) {
        ?>
        <div class="checkout_layout">
          <div class="checkout_items">
            <h2>Order Items</h2>

            <table class="checkout_table">
              <thead>
                <tr>
                  <th>Product</th>
                  <th>Qty</th>
                  <th>Price</th>
                  <th>Subtotal</th>
                </tr>
              </thead>

              <tbody>
                <?php
                foreach ($cart_items as $item) {
                  $subtotal = $item['price'] * $item['quantity'];
                  ?>
                  <tr>
                    <td>
                      <div class="checkout_product">
                        <div class="checkout_product_image">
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
                          <small><?=htmlspecialchars($item['category_name'] ?? 'Uncategorised')?></small>
                        </div>
                      </div>
                    </td>

                    <td><?=htmlspecialchars($item['quantity'])?></td>
                    <td>R<?=number_format($item['price'], 2)?></td>
                    <td><strong>R<?=number_format($subtotal, 2)?></strong></td>
                  </tr>
                  <?php
                }
                ?>
              </tbody>
            </table>
          </div>

          <div class="checkout_summary">
            <h2>Order Summary</h2>

            <div class="summary_row">
              <span>Items</span>
              <strong><?=count($cart_items)?></strong>
            </div>

            <div class="summary_row">
              <span>Subtotal</span>
              <strong>R<?=number_format($cart_total, 2)?></strong>
            </div>

            <div class="summary_row">
              <span>Delivery</span>
              <strong>R0.00</strong>
            </div>

            <div class="summary_total">
              <span>Total</span>
              <strong>R<?=number_format($cart_total, 2)?></strong>
            </div>

            <form id="checkout_form">
              <input type="hidden" name="function" value="place_order">

              <label>Payment Method *</label>
              <select name="payment_method" required>
                <option value="">Select payment method</option>
                <option value="cash">Cash</option>
                <option value="card">Card</option>
                <option value="eft">EFT</option>
              </select>

              <input type="button" onclick="place_order()" value="Place Order">
            </form>
          </div>
        </div>
        <?php
      } else {
        ?>
        <div class="empty_state">
          <h2>Your cart is empty</h2>
          <p>Add products to your cart before checking out.</p>
          <a href="index.php?screen=shop" class="checkout_button">Go to Shop</a>
        </div>
        <?php
      }
      ?>
    </section>

    <?php
  break;
}
?>
