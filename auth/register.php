<?php
$function = $_POST['function'] ?? '';

switch ($function) {
  case 'save_register':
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
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if ($full_name === '' || $username === '' || $email === '' || $password === '' || $confirm_password === '') {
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

    if ($password !== $confirm_password) {
      echo json_encode([
        'success' => false,
        'message' => 'Passwords do not match.'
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
      $query->execute([$email, $username]);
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
              'customer'
            )
            ";
      $query = $conn->prepare($sql);
      $query->execute([
        $full_name,
        $username,
        $email,
        $password_hash,
        $address
      ]);

      $user_id = $conn->lastInsertId();

      $_SESSION['user_id'] = $user_id;

      echo json_encode([
        'success' => true,
        'message' => 'Account created successfully. Redirecting to login...'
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
    ?>
    <script>
      function save_register(e) {
        $('#register_message').html('');

        $.post("index.php?screen=register",
        $('#register_form').serialize(),
        function(response){
          if (response.success) {
            $('#register_message').html('<p class="success_message">' + response.message + '</p>');
            window.location.href = 'index.php?screen=shop';
          } else {
            $('#register_message').html('<p class="error_message">' + response.message + '</p>');
          }
        }, 'json'
        ).fail(function(xhr) {
          console.log('Error:', xhr.status, xhr.responseText);
        });
      }
    </script>

    <div class="auth_container">
      <form id="register_form" class="auth_card">
        <input type=hidden name="function" value="save_register">
        <h1>Create Account</h1>

        <div id="register_message"></div>

        <label>Full Name *</label>
        <input class="auth_input" type="text" name="full_name" required>

        <label>Username *</label>
        <input class="auth_input" type="text" name="username" required>

        <label>Email *</label>
        <input class="auth_input" type="email" name="email" required>

        <label>Address</label>
        <input class="auth_input" type="text" name="address">

        <label>Password *</label>
        <input class="auth_input" type="password" name="password" required>

        <label>Confirm Password *</label>
        <input class="auth_input" type="password" name="confirm_password" required>

        <input type="button" class="auth_button" onclick="save_register()" value="Register">

        <p class="auth_text">
          Already have an account?
          <a class="auth_link" href="index.php?screen=login">Login here</a>
        </p>
      </form>
    </div>
    <?php
  break;
}
?>