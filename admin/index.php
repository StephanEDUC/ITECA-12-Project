<?php
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

require_once __DIR__ . '/../includes/db.php';

if (!isset($_SESSION['user_id'])) {
  header("Location: ../index.php?screen=login");
  exit;
}

if (($_SESSION['user_type'] ?? '') !== 'admin') {
  header("Location: ../index.php?screen=shop");
  exit;
}

$routes = include __DIR__ . '/routes/web.php';

$route_key = trim($_GET['screen'] ?? '', '/');

if ($route_key === '') {
  $route_key = '/';
}

if (!array_key_exists($route_key, $routes)) {
  $route_key = '/';
}

$route = $routes[$route_key];

$page_title = $route['title'] ?? 'Admin';
$view_path = __DIR__ . '/' . ($route['view'] ?? '');

if ($view_path === __DIR__ . '/' || !file_exists($view_path)) {
  http_response_code(404);
  echo "Admin page not found.";
  exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['function'])) {
  include $view_path;
  exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?=htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8')?></title>
  <link rel="stylesheet" href="../assets/css/style.css?v=2">
</head>
<body>

<?php
include __DIR__ . '/includes/nav.php';
?>

<main class="admin_main">
  <?php
  include $view_path;
  ?>
</main>

<?php
include __DIR__ . '/includes/footer.php';
?>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="../assets/js/script.js"></script>
</body>
</html>