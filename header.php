<?php
$page = basename($_SERVER['SCRIPT_NAME']);
$isLoginView = ($page === 'register.php' && isset($_GET['login']));
$cssVersion = file_exists(__DIR__ . '/style.css') ? filemtime(__DIR__ . '/style.css') : time();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | Car Management</title>
<link rel="stylesheet" href="style.css?v=<?= $cssVersion ?>">
</head>
<body>

<nav>
  <a class="brand" href="index.php">Car<span>Management</span></a>

  <a href="index.php" class="<?= $page === 'index.php' ? 'active' : '' ?>">Home</a>
  <a href="about.php" class="<?= $page === 'about.php' ? 'active' : '' ?>">About</a>
  <a href="contact.php" class="<?= $page === 'contact.php' ? 'active' : '' ?>">Contact</a>
  <a href="faq.php" class="<?= $page === 'faq.php' ? 'active' : '' ?>">FAQ</a>
  <a href="terms.php" class="<?= $page === 'terms.php' ? 'active' : '' ?>">Terms</a>
  <a href="privacy.php" class="<?= $page === 'privacy.php' ? 'active' : '' ?>">Privacy</a>

  <?php if (!empty($_SESSION['user_id'])): ?>
    <a href="register.php?login=1" class="<?= $isLoginView ? 'active' : '' ?>">Hi, <?= e($_SESSION['username']) ?></a>
    <a href="register.php?logout=1" class="btn-nav">Logout</a>
  <?php else: ?>
    <a href="register.php?login=1" class="<?= $isLoginView ? 'active' : '' ?>">Login</a>
    <a href="register.php" class="btn-nav">Register</a>
  <?php endif; ?>
</nav>

<?php if ($page !== 'index.php'): ?>
<header class="banner">
  <div>
    <h1><?= e($title) ?></h1>
    <p class="crumb"><a href="index.php">Home</a> / <?= e($title) ?></p>
  </div>
</header>
<?php endif; ?>

<main></main>
