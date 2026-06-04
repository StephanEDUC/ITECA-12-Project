<?php
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

if (($_GET['screen'] ?? '') === 'logout') {
  session_unset();
  session_destroy();

  header("Location: index.php?screen=login");
  exit;
}

require_once __DIR__ . '/includes/db.php';
$routes = include __DIR__ . '/routes/web.php';

$route_key = trim($_GET['screen'] ?? '', '/');
if ($route_key === '') {
  $route_key = '/';
}

if (!array_key_exists($route_key, $routes)) {
  $route_key = '/';
}

$route = $routes[$route_key];

$page_title = $route['title'] ?? 'ITECA 12 Project';
$layout = $route['layout'] ?? 'main';
$view_path = __DIR__ . '/' . $route['view'];

if (!file_exists($view_path)) {
  http_response_code(404);
  echo "Page not found.";
  exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['function'])) {
  if (file_exists($view_path)) {
    include $view_path;
  }
  exit;
}

$page_title = $page_title ?? 'ITECA 12 Project';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="assets/css/style.css?<?=filemtime("assets/css/style.css")?>" type="text/css" media="all">
  <title><?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?></title>
</head>
<body>
<?php
  if ($layout === 'main') {
    include __DIR__ . '/includes/nav.php';
    ?>
    <main class="page_main">
      <?php include $view_path; ?>
    </main>
    <?php
    include __DIR__ . '/includes/footer.php';
  } elseif ($layout === 'auth') {
    include $view_path;
  }
  ?>
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="assets/js/script.js"></script>
</body>
</html>