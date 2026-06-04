<?php
$function = $_POST['function'] ?? '';

if (isset($_SESSION['user_id'])) {
  header("Location: index.php?screen=shop");
  exit;
}

switch ($function) {
  case 'save_login':
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      echo json_encode([
        'success' => false,
        'message' => 'Invalid request method.'
      ]);
      exit;
    }

    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
      echo json_encode([
        'success' => false,
        'message' => 'Please enter your email and password.'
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

    try {
      $sql ="
            SELECT
              *
            FROM
              users
            WHERE
              email = ?
            LIMIT 1
            ";
      $query = $conn->prepare($sql);
      $query->execute([$email]);
      $user = $query->fetch();

      if (!$user) {
        echo json_encode([
          'success' => false,
          'message' => 'Invalid email or password.'
        ]);
        exit;
      }

      if (!password_verify($password, $user['password'])) {
        echo json_encode([
          'success' => false,
          'message' => 'Invalid email or password.'
        ]);
        exit;
      }

      $_SESSION['user_id'] = $user['id'];
      $_SESSION['user_type'] = $user['user_type'];

      echo json_encode([
        'success' => true,
        'message' => 'Login successful. Redirecting...',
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
      function save_login() {
        $('#login_message').html('');

        $.post("index.php?screen=login",
        $('#login_form').serialize(),
        function(response){
          if (response.success) {
            $('#login_message').html('<p class="success_message">' + response.message + '</p>');
            window.location.href = 'index.php?screen=shop';
          } else {
            $('#login_message').html('<p class="error_message">' + response.message + '</p>');
          }
        }, 'json'
        ).fail(function(xhr) {
          console.log('Error:', xhr.status, xhr.responseText);
        });
      }
    </script>

    <div class="auth_container">
      <form id="login_form" class="auth_card">
        <input type="hidden" name="function" value="save_login">

        <h1>Login</h1>

        <div id="login_message"></div>

        <label>Email *</label>
        <input class="auth_input" type="email" name="email" required>

        <label>Password *</label>
        <input class="auth_input" type="password" name="password" required>

        <input class="auth_button" type="button" class="auth_button" onclick="save_login()" value="Login">

        <p class="auth_text">
          Do not have an account?
          <a class="auth_link" href="index.php?screen=register">Register here</a>
        </p>
      </form>
    </div>
    <?php
  break;
}
?>