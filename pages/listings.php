<?php
$function = $_POST['function'] ?? '';

function upload_product_image() {
  if (!isset($_FILES['product_image'])) {
    return '';
  }

  if ($_FILES['product_image']['error'] === UPLOAD_ERR_NO_FILE) {
    return '';
  }

  if ($_FILES['product_image']['error'] !== UPLOAD_ERR_OK) {
    return '';
  }

  $upload_dir = __DIR__ . '/../assets/images/products/';

  if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
  }

  $file_name = $_FILES['product_image']['name'];
  $file_tmp = $_FILES['product_image']['tmp_name'];
  $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

  $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

  if (!in_array($file_ext, $allowed_types)) {
    return '';
  }

  $new_file_name = 'product_' . time() . '_' . rand(1000, 9999) . '.' . $file_ext;
  $full_path = $upload_dir . $new_file_name;

  if (move_uploaded_file($file_tmp, $full_path)) {
    return 'assets/images/products/' . $new_file_name;
  }

  return '';
}

switch ($function) {
  case 'save_product':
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
        'message' => 'You must be logged in to list a product.'
      ]);
      exit;
    }

    $seller_id = $_SESSION['user_id'];
    $product_name = $_POST['product_name'] ?? '';
    $description = $_POST['description'] ?? '';
    $category_id = $_POST['category_id'] ?? '';
    $price = $_POST['price'] ?? '';
    $stock_quantity = $_POST['stock_quantity'] ?? 1;
    $image_path = upload_product_image();

    if ($product_name === '' || $description === '' || $category_id === '' || $price === '') {
      echo json_encode([
        'success' => false,
        'message' => 'Please fill in all required fields.'
      ]);
      exit;
    }

    if (!is_numeric($price) || $price <= 0) {
      echo json_encode([
        'success' => false,
        'message' => 'Please enter a valid price.'
      ]);
      exit;
    }

    if (!is_numeric($stock_quantity) || $stock_quantity < 1) {
      echo json_encode([
        'success' => false,
        'message' => 'Stock quantity must be at least 1.'
      ]);
      exit;
    }

    try {
      $sql ="
            INSERT INTO
              products
            (
              seller_id,
              category_id,
              product_name,
              description,
              price,
              stock_quantity,
              image_path
            )
            VALUES
            (
              ?,
              ?,
              ?,
              ?,
              ?,
              ?,
              ?
            )
            ";
      $query = $conn->prepare($sql);
      $query->execute([
        $seller_id,
        $category_id,
        $product_name,
        $description,
        $price,
        $stock_quantity,
        $image_path
      ]);

      echo json_encode([
        'success' => true,
        'message' => 'Product added successfully.'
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

  case 'update_product':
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
        'message' => 'You must be logged in to update a product.'
      ]);
      exit;
    }

    $seller_id = $_SESSION['user_id'];
    $product_id = $_POST['product_id'] ?? '';
    $product_name = $_POST['product_name'] ?? '';
    $description = $_POST['description'] ?? '';
    $category_id = $_POST['category_id'] ?? '';
    $price = $_POST['price'] ?? '';
    $stock_quantity = $_POST['stock_quantity'] ?? 1;
    $current_image_path = $_POST['current_image_path'] ?? '';
    $uploaded_image_path = upload_product_image();
    $image_path = $current_image_path;

    if ($uploaded_image_path !== '') {
      $image_path = $uploaded_image_path;
    }

    if ($product_id === '' || $product_name === '' || $description === '' || $category_id === '' || $price === '') {
      echo json_encode([
        'success' => false,
        'message' => 'Please fill in all required fields.'
      ]);
      exit;
    }

    if (!is_numeric($price) || $price <= 0) {
      echo json_encode([
        'success' => false,
        'message' => 'Please enter a valid price.'
      ]);
      exit;
    }

    if (!is_numeric($stock_quantity) || $stock_quantity < 1) {
      echo json_encode([
        'success' => false,
        'message' => 'Stock quantity must be at least 1.'
      ]);
      exit;
    }

    try {
      $sql ="
            UPDATE
              products
            SET
              category_id = ?,
              product_name = ?,
              description = ?,
              price = ?,
              stock_quantity = ?,
              image_path = ?
            WHERE
              id = ?
              AND seller_id = ?
            ";
      $query = $conn->prepare($sql);
      $query->execute([
        $category_id,
        $product_name,
        $description,
        $price,
        $stock_quantity,
        $image_path,
        $product_id,
        $seller_id
      ]);

      echo json_encode([
        'success' => true,
        'message' => 'Product updated successfully.'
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
    if (!isset($_SESSION['user_id'])) {
      ?>
      <section class="listing_page">
        <div class="empty_state">
          <h2>Please login first</h2>
          <p>You need to be logged in before you can list a product.</p>
          <a href="index.php?screen=login" class="sell_button">Login</a>
        </div>
      </section>
      <?php
      break;
    }

    $seller_id = $_SESSION['user_id'];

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
            p.*,
            c.category_name
          FROM
            products p
          LEFT JOIN
            categories c
              ON p.category_id = c.id
          WHERE
            p.seller_id = ?
          ORDER BY
            p.created_at DESC
          ";
    $query = $conn->prepare($sql);
    $query->execute([$seller_id]);
    $products = $query->fetchAll();
    ?>

    <script>
      function open_add_product_popup() {
        $('#listing_message').html('');
        $('#add_product_form')[0].reset();
        $('#add_product_popup').show();
      }

      function close_add_product_popup() {
        $('#add_product_popup').hide();
      }

      function open_edit_product_popup(product) {
        $('#listing_message').html('');

        $('#edit_product_id').val(product.id);
        $('#edit_product_name').val(product.product_name);
        $('#edit_description').val(product.description);
        $('#edit_category_id').val(product.category_id);
        $('#edit_price').val(product.price);
        $('#edit_stock_quantity').val(product.stock_quantity);
        $('#edit_image_path').val(product.image_path);

        $('#edit_product_popup').show();
      }

      function close_edit_product_popup() {
        $('#edit_product_popup').hide();
      }

      function save_product() {
        $('#listing_message').html('');

        var form_data = new FormData(document.getElementById('add_product_form'));

        $.ajax({
          url: 'index.php?screen=listings',
          type: 'POST',
          data: form_data,
          data_type: 'json',
          processData: false,
          contentType: false,
          success: function(response) {
            if (response.success) {
              $('#listing_message').html('<p class="success_message">' + response.message + '</p>');
              window.location.href = 'index.php?screen=listings';
            } else {
              $('#listing_message').html('<p class="error_message">' + response.message + '</p>');
            }
          },
          error: function(xhr) {
            console.log('Error:', xhr.status, xhr.responseText);
            $('#listing_message').html('<p class="error_message">Something went wrong. Please try again.</p>');
          }
        });
      }

      function update_product() {
        $('#listing_message').html('');

        var form_data = new FormData(document.getElementById('edit_product_form'));

        $.ajax({
          url: 'index.php?screen=listings',
          type: 'POST',
          data: form_data,
          data_type: 'json',
          processData: false,
          contentType: false,
          success: function(response) {
            if (response.success) {
              $('#listing_message').html('<p class="success_message">' + response.message + '</p>');
              window.location.href = 'index.php?screen=listings';
            } else {
              $('#listing_message').html('<p class="error_message">' + response.message + '</p>');
            }
          },
          error: function(xhr) {
            console.log('Error:', xhr.status, xhr.responseText);
            $('#listing_message').html('<p class="error_message">Something went wrong. Please try again.</p>');
          }
        });
      }
    </script>

    <section class="listing_page">
      <div class="listing_header">
        <div>
          <h1>My Listings</h1>
          <p>View and manage the products you are selling.</p>
        </div>

        <input type="button" class="sell_button" onclick="open_add_product_popup()" value="Add Product">
      </div>

      <div id="listing_message"></div>

      <div class="listing_table_wrap">
        <table class="listing_table">
          <thead>
            <tr>
              <th>Image</th>
              <th>Product</th>
              <th>Category</th>
              <th>Price</th>
              <th>Stock</th>
              <th>Created</th>
              <th>Action</th>
            </tr>
          </thead>

          <tbody>
            <?php
            if (count($products) > 0) {
              foreach ($products as $product) {
                $edit_product = [
                  'id' => $product['id'],
                  'product_name' => $product['product_name'],
                  'description' => $product['description'],
                  'category_id' => $product['category_id'],
                  'price' => $product['price'],
                  'stock_quantity' => $product['stock_quantity'],
                  'image_path' => $product['image_path']
                ];
                ?>
                <tr>
                  <td>
                    <div class="listing_product_image">
                      <?php
                      if (!empty($product['image_path'])) {
                        ?>
                        <img src="<?=htmlspecialchars($product['image_path'])?>" alt="<?=htmlspecialchars($product['product_name'])?>">
                        <?php
                      } else {
                        ?>
                        <span>No Image</span>
                        <?php
                      }
                      ?>
                    </div>
                  </td>
                  <td>
                    <strong><?=htmlspecialchars($product['product_name'])?></strong>
                    <p><?=htmlspecialchars(substr($product['description'] ?? '', 0, 70))?><?=((strlen($product['description'] ?? '') > 70) ? '...' : '')?></p>
                  </td>
                  <td><?=htmlspecialchars($product['category_name'] ?? 'Uncategorised')?></td>
                  <td>R<?=number_format($product['price'], 2)?></td>
                  <td><?=htmlspecialchars($product['stock_quantity'])?></td>
                  <td><?=htmlspecialchars($product['created_at'])?></td>
                  <td><input type="button" class="listing_small_button" onclick='open_edit_product_popup(<?=htmlspecialchars(json_encode($edit_product), ENT_QUOTES)?>)' value="Edit"></td>
                </tr>
                <?php
              }
            } else {
              ?>
              <tr>
                <td colspan="7">No products listed yet.</td>
              </tr>
              <?php
            }
            ?>
          </tbody>
        </table>
      </div>
    </section>

    <div class="listing_popup" id="add_product_popup">
      <div class="listing_popup_card">
        <div class="listing_popup_header">
          <h2>Add Product</h2>
          <input type="button" class="listing_close_button" onclick="close_add_product_popup()" value="×">
        </div>

        <form id="add_product_form" class="listing_form" enctype="multipart/form-data">
          <input type="hidden" name="function" value="save_product">

          <label>Product Name *</label>
          <input type="text" name="product_name" required>

          <label>Description *</label>
          <textarea name="description" rows="5" required></textarea>

          <label>Category *</label>
          <select name="category_id" required>
            <option value="">Select category</option>
            <?php
            foreach ($categories as $category) {
              ?>
              <option value="<?=$category['id']?>"><?=htmlspecialchars($category['category_name'])?></option>
              <?php
            }
            ?>
          </select>

          <label>Price *</label>
          <input type="number" name="price" step="0.01" min="1" required>

          <label>Stock Quantity *</label>
          <input type="number" name="stock_quantity" min="1" value="1" required>

          <label>Product Image</label>
          <input type="file" name="product_image" accept="image/*">

          <input type="button" onclick="save_product()" value="Save Product">
        </form>
      </div>
    </div>

    <div class="listing_popup" id="edit_product_popup">
      <div class="listing_popup_card">
        <div class="listing_popup_header">
          <h2>Edit Product</h2>
          <input type="button" class="listing_close_button" onclick="close_edit_product_popup()" value="×">
        </div>

        <form id="edit_product_form" class="listing_form" enctype="multipart/form-data">
          <input type="hidden" name="function" value="update_product">
          <input type="hidden" name="product_id" id="edit_product_id">
          <input type="hidden" name="current_image_path" id="edit_image_path">

          <label>Product Name *</label>
          <input type="text" name="product_name" id="edit_product_name" required>

          <label>Description *</label>
          <textarea name="description" id="edit_description" rows="5" required></textarea>

          <label>Category *</label>
          <select name="category_id" id="edit_category_id" required>
            <option value="">Select category</option>
            <?php
            foreach ($categories as $category) {
              ?>
              <option value="<?=$category['id']?>"><?=htmlspecialchars($category['category_name'])?></option>
              <?php
            }
            ?>
          </select>

          <label>Price *</label>
          <input type="number" name="price" id="edit_price" step="0.01" min="1" required>

          <label>Stock Quantity *</label>
          <input type="number" name="stock_quantity" id="edit_stock_quantity" min="1" required>

          <label>Product Image</label>
          <input type="file" name="product_image" accept="image/*">

          <input type="button" onclick="update_product()" value="Update Product">
        </form>
      </div>
    </div>

    <?php
  break;
}
?>