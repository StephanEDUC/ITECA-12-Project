<?php
$function = $_POST['function'] ?? '';

switch ($function) {
  case 'save_category':
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      echo json_encode([
        'success' => false,
        'message' => 'Invalid request method.'
      ]);
      exit;
    }

    $category_name = $_POST['category_name'] ?? '';

    if ($category_name === '') {
      echo json_encode([
        'success' => false,
        'message' => 'Please enter a category name.'
      ]);
      exit;
    }

    try {
      $sql ="
            SELECT
              id
            FROM
              categories
            WHERE
              category_name = ?
            ";
      $query = $conn->prepare($sql);
      $query->execute([
        $category_name
      ]);
      $existing_category = $query->fetch();

      if ($existing_category) {
        echo json_encode([
          'success' => false,
          'message' => 'Category already exists.'
        ]);
        exit;
      }

      $sql ="
            INSERT INTO
              categories
              (category_name)
            VALUES
              (?)
            ";
      $query = $conn->prepare($sql);
      $query->execute([
        $category_name
      ]);

      echo json_encode([
        'success' => true,
        'message' => 'Category created successfully.'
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

  case 'update_category':
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      echo json_encode([
        'success' => false,
        'message' => 'Invalid request method.'
      ]);
      exit;
    }

    $category_id = $_POST['category_id'] ?? '';
    $category_name = $_POST['category_name'] ?? '';

    if ($category_id === '' || $category_name === '') {
      echo json_encode([
        'success' => false,
        'message' => 'Please enter a category name.'
      ]);
      exit;
    }

    try {
      $sql ="
            SELECT
              id
            FROM
              categories
            WHERE
              category_name = ?
              AND id != ?
            ";
      $query = $conn->prepare($sql);
      $query->execute([
        $category_name,
        $category_id
      ]);
      $existing_category = $query->fetch();

      if ($existing_category) {
        echo json_encode([
          'success' => false,
          'message' => 'Another category already uses this name.'
        ]);
        exit;
      }

      $sql ="
            UPDATE
              categories
            SET
              category_name = ?
            WHERE
              id = ?
            ";
      $query = $conn->prepare($sql);
      $query->execute([
        $category_name,
        $category_id
      ]);

      echo json_encode([
        'success' => true,
        'message' => 'Category updated successfully.'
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

  case 'delete_category':
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      echo json_encode([
        'success' => false,
        'message' => 'Invalid request method.'
      ]);
      exit;
    }

    $category_id = $_POST['category_id'] ?? '';

    if ($category_id === '') {
      echo json_encode([
        'success' => false,
        'message' => 'Invalid category.'
      ]);
      exit;
    }

    try {
      $sql ="
            SELECT
              id
            FROM
              products
            WHERE
              category_id = ?
            LIMIT 1
            ";
      $query = $conn->prepare($sql);
      $query->execute([
        $category_id
      ]);
      $linked_product = $query->fetch();

      if ($linked_product) {
        echo json_encode([
          'success' => false,
          'message' => 'This category cannot be deleted because it is linked to products.'
        ]);
        exit;
      }

      $sql ="
            DELETE FROM
              categories
            WHERE
              id = ?
            ";
      $query = $conn->prepare($sql);
      $query->execute([
        $category_id
      ]);

      echo json_encode([
        'success' => true,
        'message' => 'Category deleted successfully.'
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
    $sql ="
          SELECT
            c.*,
            COUNT(p.id) AS product_count
          FROM
            categories c
          LEFT JOIN
            products p
              ON c.id = p.category_id
          GROUP BY
            c.id
          ORDER BY
            c.id
          ";
    $query = $conn->prepare($sql);
    $query->execute();
    $categories = $query->fetchAll();
    ?>

    <script>
      function open_add_category_popup() {
        $('#category_message').html('');
        $('#create_category_form')[0].reset();
        $('#add_category_popup').show();
      }

      function close_add_category_popup() {
        $('#add_category_popup').hide();
      }

      function open_edit_category_popup(category) {
        $('#category_message').html('');

        $('#edit_category_id').val(category.id);
        $('#edit_category_name').val(category.category_name);

        $('#edit_category_popup').show();
      }

      function close_edit_category_popup() {
        $('#edit_category_popup').hide();
      }

      function save_category() {
        $('#category_message').html('');

        $.post("index.php?screen=categories",
        $('#create_category_form').serialize(),
        function(response){
          if (response.success) {
            $('#category_message').html('<p class="success_message">' + response.message + '</p>');
            window.location.href = 'index.php?screen=categories';
          } else {
            $('#category_message').html('<p class="error_message">' + response.message + '</p>');
          }
        }, 'json'
        ).fail(function(xhr) {
          console.log('Error:', xhr.status, xhr.responseText);
          $('#category_message').html('<p class="error_message">Something went wrong. Please try again.</p>');
        });
      }

      function update_category() {
        $('#category_message').html('');

        $.post("index.php?screen=categories",
        $('#edit_category_form').serialize(),
        function(response){
          if (response.success) {
            $('#category_message').html('<p class="success_message">' + response.message + '</p>');
            window.location.href = 'index.php?screen=categories';
          } else {
            $('#category_message').html('<p class="error_message">' + response.message + '</p>');
          }
        }, 'json'
        ).fail(function(xhr) {
          console.log('Error:', xhr.status, xhr.responseText);
          $('#category_message').html('<p class="error_message">Something went wrong. Please try again.</p>');
        });
      }

      function delete_category(category_id) {
        if (!confirm('Are you sure you want to delete this category?')) {
          return;
        }

        $('#category_message').html('');

        $.post("index.php?screen=categories",
        {
          function: 'delete_category',
          category_id: category_id
        },
        function(response){
          if (response.success) {
            $('#category_message').html('<p class="success_message">' + response.message + '</p>');
            window.location.href = 'index.php?screen=categories';
          } else {
            $('#category_message').html('<p class="error_message">' + response.message + '</p>');
          }
        }, 'json'
        ).fail(function(xhr) {
          console.log('Error:', xhr.status, xhr.responseText);
          $('#category_message').html('<p class="error_message">Something went wrong. Please try again.</p>');
        });
      }
    </script>

    <section class="admin_categories_page">
      <div class="admin_page_header">
        <div>
          <h1>Manage Categories</h1>
          <p>Create, display, update and delete product categories.</p>
        </div>

        <input type="button" class="admin_button" onclick="open_add_category_popup()" value="Add Category">
      </div>

      <div id="category_message"></div>

      <div class="admin_table_wrap">
        <table class="admin_table">
          <thead>
            <tr>
              <th>ID</th>
              <th>Category Name</th>
              <th>Products</th>
              <th>Created</th>
              <th>Action</th>
            </tr>
          </thead>

          <tbody>
            <?php
            if (count($categories) > 0) {
              foreach ($categories as $category) {
                $edit_category = [
                  'id' => $category['id'],
                  'category_name' => $category['category_name']
                ];
                ?>
                <tr>
                  <td><?=htmlspecialchars($category['id'])?></td>
                  <td><?=htmlspecialchars($category['category_name'])?></td>
                  <td><span class="admin_badge"><?=htmlspecialchars($category['product_count'])?></span></td>
                  <td><?=htmlspecialchars($category['created_at'] ?? '')?></td>
                  <td>
                    <input type="button" class="admin_small_button" value="Edit" onclick='open_edit_category_popup(<?=htmlspecialchars(json_encode($edit_category), ENT_QUOTES)?>)'>
                    <input type="button" class="admin_small_button admin_delete_button" value="Delete" onclick="delete_category(<?=$category['id']?>)">
                  </td>
                </tr>
                <?php
              }
            } else {
              ?>
              <tr>
                <td colspan="5">No categories found.</td>
              </tr>
              <?php
            }
            ?>
          </tbody>
        </table>
      </div>
    </section>

    <div class="admin_popup" id="add_category_popup">
      <div class="admin_popup_card">
        <div class="admin_popup_header">
          <h2>Add Category</h2>
          <input type="button" class="admin_close_button" onclick="close_add_category_popup()" value="×">
        </div>

        <form id="create_category_form" class="admin_form">
          <input type="hidden" name="function" value="save_category">

          <label>Category Name *</label>
          <input type="text" name="category_name" required>

          <input type="button" onclick="save_category()" value="Create Category">
        </form>
      </div>
    </div>

    <div class="admin_popup" id="edit_category_popup">
      <div class="admin_popup_card">
        <div class="admin_popup_header">
          <h2>Edit Category</h2>
          <input type="button" class="admin_close_button" onclick="close_edit_category_popup()" value="×">
        </div>

        <form id="edit_category_form" class="admin_form">
          <input type="hidden" name="function" value="update_category">
          <input type="hidden" name="category_id" id="edit_category_id">

          <label>Category Name *</label>
          <input type="text" name="category_name" id="edit_category_name" required>

          <input type="button" onclick="update_category()" value="Update Category">
        </form>
      </div>
    </div>

    <?php
  break;
}
?>
