
<?php
$pageTitle = $pageTitle ?? 'Online Bookstore';
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($pageTitle) ?> | Online Bookstore</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header class="topbar">

    <a class="brand" href="admin_dashboard.php">
        <span class="brand-mark">B</span>
        <span>Bookstore<span class="brand-light"> Admin</span></span>
    </a>

    <nav class="main-nav">

        <a class="<?= $currentPage === 'admin_dashboard.php' ? 'active' : '' ?>"
           href="admin_dashboard.php">Dashboard</a>

        <a class="<?= $currentPage === 'books.php' ? 'active' : '' ?>"
           href="books.php">Books</a>

        <a class="<?= $currentPage === 'publishers.php' ? 'active' : '' ?>"
           href="publishers.php">Publishers & Orders</a>

        <a class="<?= $currentPage === 'reports.php' ? 'active' : '' ?>"
           href="reports.php">Reports</a>

        <a href="admin_logout.php">Logout</a>

    </nav>

</header>

<main class="container">
