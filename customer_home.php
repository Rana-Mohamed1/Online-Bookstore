
<?php
require_once 'db.php';

session_start();

if (
    !isset($_SESSION['user_id']) ||
    $_SESSION['role'] !== 'Customer'
) {
    header("Location: customer_login.php");
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Customer Home</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<div class="panel" style="max-width: 800px; margin: 40px auto;">

    <h1>
        Welcome, <?= h($_SESSION['first_name']) ?>!
    </h1>

    <p>You are successfully logged in.</p>

    <h2>Online Bookstore</h2>

    <p>
     <a href="customer_books.php">Search Books</a>
    </p>

    <p>
     <a href="customer_cart.php">My Cart</a>
    </p>

    <p>
     <a href="customer_orders.php">My Orders</a>
    </p>

    <p>
     <a href="customer_profile.php">Edit Profile</a>
    </p>

    <a href="customer_logout.php" class="btn">
        Logout
    </a>

</div>

</body>
</html>
