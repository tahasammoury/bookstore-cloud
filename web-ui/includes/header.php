<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once dirname(__DIR__) . '/config/config.php';
require_once __DIR__ . '/api_client.php';

$cartCount = 0;
if (!empty($_SESSION['jwt'])) {
    $cartResp = api_request('GET', CART_SERVICE_URL . '/cart', null, $_SESSION['jwt']);
    if ($cartResp['ok']) {
        $cartCount = (int)($cartResp['data']['count'] ?? count($cartResp['data']['items'] ?? []));
    } elseif ($cartResp['status'] === 401) {
        unset($_SESSION['jwt'], $_SESSION['user_id'], $_SESSION['username'], $_SESSION['user_email']);
    }
}
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="<?php echo APPURL; ?>/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <title>Bookstore</title>
  </head>
  <body>

    <nav class="navbar navbar-expand-lg navbar-light bg-dark">
    <div class="container" style="margin-top: none">
        <a class="navbar-brand text-white" href="<?php echo APPURL; ?>">Bookstore</a>

        <label for="navbar-toggle-checkbox" class="navbar-toggler">
            <span class="fas fa-bars"></span>
        </label>
        <input type="checkbox" id="navbar-toggle-checkbox">

        <div class="navbar-search">
            <form action="<?php echo APPURL; ?>/search.php" method="POST" class="search-form">
                <input type="text" name="search" class="search-input" placeholder="Search for books...">
                <button type="submit" name="submit" class="search-btn"><i class="fas fa-search"></i></button>
            </form>
        </div>

        <div class="collapse navbar-collapse" id="navbarSupportedContent">
        <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
            <li class="nav-item">
            <a class="nav-link active text-white" aria-current="page" href="<?php echo APPURL; ?>">Home</a>
            </li>
            <li class="nav-item">
            <a class="nav-link text-white" href="<?php echo APPURL; ?>/contact.php">Contact</a>
            </li>
            <li class="nav-item">
            <a class="nav-link active text-white" aria-current="page" href="<?php echo APPURL; ?>/categories/index.php">Categories</a>
            </li>
            <li class="nav-item">
            <a class="nav-link active text-white" aria-current="page" href="<?php echo APPURL; ?>/shopping/cart.php"><i class="fas fa-shopping-cart"></i>(<?php echo $cartCount; ?>)</a>
            </li>
           <?php if (isset($_SESSION['username'])) : ?>
            <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle text-white" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                <?php echo e($_SESSION['username']); ?>
            </a>
            <ul class="dropdown-menu" aria-labelledby="navbarDropdown">
                <li><a class="dropdown-item" href="<?php echo APPURL; ?>/users/orders.php">Orders</a></li>
                <li><a class="dropdown-item" href="<?php echo APPURL; ?>/shopping/wishlist.php">Wishlist</a></li>
                <li><a class="dropdown-item" href="<?php echo APPURL; ?>/auth/logout.php">Logout</a></li>
            </ul>
            </li>
            <?php else : ?>
            <li class="nav-item">
                <a class="nav-link text-white" href="<?php echo APPURL; ?>/auth/login.php">Login</a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white" href="<?php echo APPURL; ?>/auth/register.php">Register</a>
            </li>
            <?php endif; ?>
        </ul>
        </div>
    </div>
    </nav>

    <div class="container">
