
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
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Dashboard</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<header class="topbar">

    <a href="customer_home.php" class="brand">
        <span class="brand-mark">B</span>
        <span>Bookstore <span class="brand-light">Customer</span></span>
    </a>

    <nav class="main-nav">
        <a href="customer_home.php" class="active">Dashboard</a>
        <a href="customer_books.php">Books</a>
        <a href="customer_cart.php">My Cart</a>
        <a href="customer_orders.php">My Orders</a>
        <a href="customer_profile.php">My Profile</a>
        <a href="customer_logout.php">Logout</a>
    </nav>

</header>

<main class="container">

    <div class="page-head">
        <div>
            <h1>
                Welcome, <?= h($_SESSION['first_name']) ?>!
            </h1>

            <p class="subtext">
                Discover books, manage your shopping cart, and track your orders.
            </p>
        </div>

        <a href="customer_books.php" class="btn">
            + Browse Books
        </a>
    </div>

    <div class="grid stats">

        <div class="stat">
            <div class="stat-label">Book Catalog</div>
            <div class="stat-value">Books</div>
            <div class="stat-note">Explore available titles</div>
        </div>

        <div class="stat">
            <div class="stat-label">Shopping Cart</div>
            <div class="stat-value">Cart</div>
            <div class="stat-note">Review your selected books</div>
        </div>

        <div class="stat">
            <div class="stat-label">My Orders</div>
            <div class="stat-value">Orders</div>
            <div class="stat-note">View your purchase history</div>
        </div>

        <div class="stat">
            <div class="stat-label">My Account</div>
            <div class="stat-value">Profile</div>
            <div class="stat-note">Update personal information</div>
        </div>

    </div>

    <div class="two-col">

        <section class="panel">
            <h2>Explore Books</h2>

            <p class="subtext">
                Search books by title, ISBN, category, author, or publisher.
            </p>

            <p>
                <a href="customer_books.php" class="btn">
                    Browse Books
                </a>
            </p>
        </section>

        <section class="panel">
            <h2>Shopping Cart</h2>

            <p class="subtext">
                View selected books, quantities, and total prices.
            </p>

            <p>
                <a href="customer_cart.php" class="btn">
                    Open Cart
                </a>
            </p>
        </section>

        <section class="panel">
            <h2>Order History</h2>

            <p class="subtext">
                Check your previous orders and their details.
            </p>

            <p>
                <a href="customer_orders.php" class="btn">
                    View Orders
                </a>
            </p>
        </section>

        <section class="panel">
            <h2>Account Settings</h2>

            <p class="subtext">
                Edit your name, email, phone, address, and password.
            </p>

            <p>
                <a href="customer_profile.php" class="btn">
                    Edit Profile
                </a>
            </p>
        </section>

    </div>

</main>

<footer class="footer">
    Online Bookstore Management System · Customer Portal
</footer>

</body>
</html>
