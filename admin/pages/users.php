<?php
$function = $_POST['function'] ?? '';

switch ($function) {
  case 'save_user':
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      echo json_encode([
        'success' => false,
        'message' => 'Invalid request method.'
      ]);
      exit;
    }

    $full_name = $_POST['full_name'] ?? '';
    $username = $_POST['username'] ?? '';
    $email = $_POST['email'] ?? '';
    $address = $_POST['address'] ?? '';
    $user_type = $_POST['user_type'] ?? '';
    $password = $_POST['password'] ?? '';

    if ($full_name === '' || $username === '' || $email === '' || $user_type === '' || $password === '') {
      echo json_encode([
        'success' => false,
        'message' => 'Please fill in all required fields.'
      ]);
      exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
      echo json_encode([
        'success' => false,
        'message' => 'Please enter a valid email address.'
      ]);
      exit;
    }

    if (!in_array($user_type, ['customer', 'admin'])) {
      echo json_encode([
        'success' => false,
        'message' => 'Invalid user type.'
      ]);
      exit;
    }

    if (strlen($password) < 6) {
      echo json_encode([
        'success' => false,
        'message' => 'Password must be at least 6 characters.'
      ]);
      exit;
    }

    try {
      $sql ="
            SELECT
              id
            FROM
              users
            WHERE
              email = ?
              OR username = ?
            ";
      $query = $conn->prepare($sql);
      $query->execute([
        $email,
        $username
      ]);
      $existing_user = $query->fetch();

      if ($existing_user) {
        echo json_encode([
          'success' => false,
          'message' => 'Email or username already exists.'
        ]);
        exit;
      }

      $password_hash = password_hash($password, PASSWORD_DEFAULT);

      $sql ="
            INSERT INTO
              users
            (
              full_name,
              username,
              email,
              password,
              address,
              user_type
            )
            VALUES
            (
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
        $full_name,
        $username,
        $email,
        $password_hash,
        $address,
        $user_type
      ]);

      echo json_encode([
        'success' => true,
        'message' => 'User created successfully.'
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

  case 'update_user':
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      echo json_encode([
        'success' => false,
        'message' => 'Invalid request method.'
      ]);
      exit;
    }

    $user_id = $_POST['user_id'] ?? '';
    $full_name = $_POST['full_name'] ?? '';
    $username = $_POST['username'] ?? '';
    $email = $_POST['email'] ?? '';
    $address = $_POST['address'] ?? '';
    $user_type = $_POST['user_type'] ?? '';

    if ($user_id === '' || $full_name === '' || $username === '' || $email === '' || $user_type === '') {
      echo json_encode([
        'success' => false,
        'message' => 'Please fill in all required fields.'
      ]);
      exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
      echo json_encode([
        'success' => false,
        'message' => 'Please enter a valid email address.'
      ]);
      exit;
    }

    if (!in_array($user_type, ['customer', 'admin'])) {
      echo json_encode([
        'success' => false,
        'message' => 'Invalid user type.'
      ]);
      exit;
    }

    try {
      $sql ="
            SELECT
              id
            FROM
              users
            WHERE
              (email = ? OR username = ?)
              AND id != ?
            ";
      $query = $conn->prepare($sql);
      $query->execute([
        $email,
        $username,
        $user_id
      ]);
      $existing_user = $query->fetch();

      if ($existing_user) {
        echo json_encode([
          'success' => false,
          'message' => 'Email or username already belongs to another user.'
        ]);
        exit;
      }

      $sql ="
            UPDATE
              users
            SET
              full_name = ?,
              username = ?,
              email = ?,
              address = ?,
              user_type = ?
            WHERE
              id = ?
            ";
      $query = $conn->prepare($sql);
      $query->execute([
        $full_name,
        $username,
        $email,
        $address,
        $user_type,
        $user_id
      ]);

      echo json_encode([
        'success' => true,
        'message' => 'User updated successfully.'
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

  case 'delete_user':
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      echo json_encode([
        'success' => false,
        'message' => 'Invalid request method.'
      ]);
      exit;
    }

    $user_id = $_POST['user_id'] ?? '';

    if ($user_id === '') {
      echo json_encode([
        'success' => false,
        'message' => 'Invalid user.'
      ]);
      exit;
    }

    if ($user_id == ($_SESSION['user_id'] ?? '')) {
      echo json_encode([
        'success' => false,
        'message' => 'You cannot delete your own account.'
      ]);
      exit;
    }

    try {
      $sql ="
            DELETE FROM
              users
            WHERE
              id = ?
            ";
      $query = $conn->prepare($sql);
      $query->execute([
        $user_id
      ]);

      echo json_encode([
        'success' => true,
        'message' => 'User deleted successfully.'
      ]);
      exit;

    } catch (PDOException $e) {
      echo json_encode([
        'success' => false,
        'message' => 'Database error. This user may be linked to products or orders.'
      ]);
      exit;
    }

  break;

  default:
    $sql ="
          SELECT
            *
          FROM
            users
          ORDER BY
            id
          ";
    $query = $conn->prepare($sql);
    $query->execute();
    $users = $query->fetchAll();
    ?>

    <script>
      function open_add_user_popup() {
        $('#user_message').html('');
        $('#create_user_form')[0].reset();
        $('#add_user_popup').show();
      }

      function close_add_user_popup() {
        $('#add_user_popup').hide();
      }

      function open_edit_user_popup(user) {
        $('#user_message').html('');

        $('#edit_user_id').val(user.id);
        $('#edit_full_name').val(user.full_name);
        $('#edit_username').val(user.username);
        $('#edit_email').val(user.email);
        $('#edit_address').val(user.address);
        $('#edit_user_type').val(user.user_type);

        $('#edit_user_pop').show();
      }

      function close_edit_user_popup() {
        $('#edit_user_pop').hide();
      }

      function save_user() {
        $('#user_message').html('');

        $.post("index.php?screen=users",
        $('#create_user_form').serialize(),
        function(response){
          if (response.success) {
            $('#user_message').html('<p class="success_message">' + response.message + '</p>');
            window.location.href = 'index.php?screen=users';
          } else {
            $('#user_message').html('<p class="error_message">' + response.message + '</p>');
          }
        }, 'json'
        ).fail(function(xhr) {
          console.log('Error:', xhr.status, xhr.responseText);
          $('#user_message').html('<p class="error_message">Something went wrong. Please try again.</p>');
        });
      }

      function update_user() {
        $('#user_message').html('');

        $.post("index.php?screen=users",
        $('#edit_user_form').serialize(),
        function(response){
          if (response.success) {
            $('#user_message').html('<p class="success_message">' + response.message + '</p>');
            window.location.href = 'index.php?screen=users';
          } else {
            $('#user_message').html('<p class="error_message">' + response.message + '</p>');
          }
        }, 'json'
        ).fail(function(xhr) {
          console.log('Error:', xhr.status, xhr.responseText);
          $('#user_message').html('<p class="error_message">Something went wrong. Please try again.</p>');
        });
      }

      function delete_user(user_id) {
        if (!confirm('Are you sure you want to delete this user?')) {
          return;
        }

        $('#user_message').html('');

        $.post("index.php?screen=users",
        {
          function: 'delete_user',
          user_id: user_id
        },
        function(response){
          if (response.success) {
            $('#user_message').html('<p class="success_message">' + response.message + '</p>');
            window.location.href = 'index.php?screen=users';
          } else {
            $('#user_message').html('<p class="error_message">' + response.message + '</p>');
          }
        }, 'json'
        ).fail(function(xhr) {
          console.log('Error:', xhr.status, xhr.responseText);
          $('#user_message').html('<p class="error_message">Something went wrong. Please try again.</p>');
        });
      }
    </script>

    <section class="admin_users_page">
      <div class="admin_page_header">
        <div>
          <h1>Manage Users</h1>
          <p>Create, display, update and delete different user types.</p>
        </div>

        <input type="button" class="admin_button" onclick="open_add_user_popup()" value="Add User">
      </div>

      <div id="user_message"></div>

      <div class="admin_table_wrap">
        <table class="admin_table">
          <thead>
            <tr>
              <th>ID</th>
              <th>Full Name</th>
              <th>Username</th>
              <th>Email</th>
              <th>Address</th>
              <th>User Type</th>
              <th>Created</th>
              <th>Action</th>
            </tr>
          </thead>

          <tbody>
            <?php
            if (count($users) > 0) {
              foreach ($users as $user) {
                $edit_user = [
                  'id' => $user['id'],
                  'full_name' => $user['full_name'],
                  'username' => $user['username'],
                  'email' => $user['email'],
                  'address' => $user['address'],
                  'user_type' => $user['user_type']
                ];
                ?>
                <tr>
                  <td><?=htmlspecialchars($user['id'])?></td>
                  <td><?=htmlspecialchars($user['full_name'])?></td>
                  <td><?=htmlspecialchars($user['username'])?></td>
                  <td><?=htmlspecialchars($user['email'])?></td>
                  <td><?=htmlspecialchars($user['address'] ?? '')?></td>
                  <td><span class="admin_badge"><?=htmlspecialchars($user['user_type'])?></span></td>
                  <td><?=htmlspecialchars($user['created_at'] ?? '')?></td>
                  <td>
                    <input type="button" class="admin_small_button" value="Edit" onclick='open_edit_user_popup(<?=htmlspecialchars(json_encode($edit_user), ENT_QUOTES)?>)'>
                    <input type="button" class="admin_small_button admin_delete_button" value="Delete" onclick="delete_user(<?=$user['id']?>)">
                  </td>
                </tr>
                <?php
              }
            } else {
              ?>
              <tr>
                <td colspan="8">No users found.</td>
              </tr>
              <?php
            }
            ?>
          </tbody>
        </table>
      </div>
    </section>

    <div class="admin_popup" id="add_user_popup">
      <div class="admin_popup_card">
        <div class="admin_popup_header">
          <h2>Add User</h2>
          <input type="button" class="admin_close_button" onclick="close_add_user_popup()" value="×">
        </div>

        <form id="create_user_form" class="admin_form">
          <input type="hidden" name="function" value="save_user">

          <label>Full Name *</label>
          <input type="text" name="full_name" required>

          <label>Username *</label>
          <input type="text" name="username" required>

          <label>Email *</label>
          <input type="email" name="email" required>

          <label>Address</label>
          <input type="text" name="address">

          <label>User Type *</label>
          <select name="user_type" required>
            <option value="">Select user type</option>
            <option value="customer">Customer</option>
            <option value="admin">Admin</option>
          </select>

          <label>Password *</label>
          <input type="password" name="password" required>

          <input type="button" onclick="save_user()" value="Create User">
        </form>
      </div>
    </div>

    <div class="admin_popup" id="edit_user_pop">
      <div class="admin_popup_card">
        <div class="admin_popup_header">
          <h2>Edit User</h2>
          <input type="button" class="admin_close_button" onclick="close_edit_user_popup()" value="×">
        </div>

        <form id="edit_user_form" class="admin_form">
          <input type="hidden" name="function" value="update_user">
          <input type="hidden" name="user_id" id="edit_user_id">

          <label>Full Name *</label>
          <input type="text" name="full_name" id="edit_full_name" required>

          <label>Username *</label>
          <input type="text" name="username" id="edit_username" required>

          <label>Email *</label>
          <input type="email" name="email" id="edit_email" required>

          <label>Address</label>
          <input type="text" name="address" id="edit_address">

          <label>User Type *</label>
          <select name="user_type" id="edit_user_type" required>
            <option value="customer">Customer</option>
            <option value="admin">Admin</option>
          </select>

          <input type="button" onclick="update_user()" value="Update User">
        </form>
      </div>
    </div>

    <?php
  break;
}
?>