
<?php
session_start();

require_once "db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "Customer") {
    redirect_to("customer_login.php");
}

if (isset($_POST["remove"])) {
    $ISBN = $_POST["ISBN"];
    $remove_quantity = (int) $_POST["remove_quantity"];

    if (isset($_SESSION["cart"][$ISBN])) {

        $current_quantity = $_SESSION["cart"][$ISBN];

        if ($remove_quantity >= $current_quantity) {
            unset($_SESSION["cart"][$ISBN]);
        } else {
            $_SESSION["cart"][$ISBN] =
                $current_quantity - $remove_quantity;
        }
    }

    redirect_to("customer_cart.php");
}

$cart = $_SESSION["cart"] ?? [];

$total = 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<header class="topbar">

    <a href="customer_home.php" class="brand">
        <span class="brand-mark">B</span>
        <span>Bookstore <span class="brand-light">Customer</span></span>
    </a>

    <nav class="main-nav">
        <a href="customer_home.php">Dashboard</a>
        <a href="customer_books.php">Books</a>
        <a href="customer_cart.php" class="active">My Cart</a>
        <a href="customer_orders.php">My Orders</a>
        <a href="customer_profile.php">My Profile</a>
        <a href="customer_logout.php">Logout</a>
    </nav>

</header>

<main class="container">

    <div class="page-head">
        <div>
            <h1>My Shopping Cart</h1>
            <p class="subtext">
                Review your selected books before checkout.
            </p>
        </div>

        <a href="customer_books.php" class="btn btn-light">
            Continue Shopping
        </a>
    </div>

    <section class="panel">

        <h2>Cart Items</h2>

        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>ISBN</th>
                        <th>Book Title</th>
                        <th>Unit Price</th>
                        <th>Quantity</th>
                        <th>Item Total</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (empty($cart)): ?>

                    <tr>
                        <td colspan="6">
                            Your shopping cart is empty.
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($cart as $ISBN => $quantity): ?>

                        <?php
                        $stmt = $conn->prepare(
                            "SELECT title, selling_price
                             FROM books
                             WHERE ISBN = ?"
                        );

                        $stmt->bind_param("s", $ISBN);
                        $stmt->execute();

                        $result = $stmt->get_result();
                        $book = $result->fetch_assoc();

                        if (!$book) {
                            continue;
                        }

                        $item_total = $book["selling_price"] * $quantity;
                        $total += $item_total;
                        ?>

                        <tr>

                            <td><?php echo h($ISBN); ?></td>

                            <td>
                                <strong>
                                    <?php echo h($book["title"]); ?>
                                </strong>
                            </td>

                            <td>
                                <?php echo h($book["selling_price"]); ?>
                            </td>

                            <td><?php echo h($quantity); ?></td>

                            <td>
                                <strong>
                                    <?php echo h($item_total); ?>
                                </strong>
                            </td>

                            <td>

                                <form method="POST">

                                    <input type="hidden" name="ISBN"
                                           value="<?php echo h($ISBN); ?>">

                                    <select name="remove_quantity" required>
                                        
                                        <?php for ($i=1;$i<=$quantity; $i++): ?>

                                            <option value="<?php echo $i; ?>">
                                                <?php echo $i; ?>
                                            </option>
                                        <?php endfor; ?>    
                                    </select>
                                    <button type="submit"
                                            name="remove"
                                            class="btn btn-danger">
                                        Remove
                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

    <?php if (!empty($cart)): ?>

        <section class="panel">

            <div class="page-head">
                <div>
                    <h2>Order Summary</h2>
                    <p class="subtext">
                        Total price of all items in your cart.
                    </p>
                </div>

                <div>
                    <h1>
                        <?php echo h(number_format($total, 2)); ?>
                    </h1>
                </div>
            </div>

            <a href="customer_checkout.php" class="btn">
                Proceed to Checkout
            </a>

        </section>

    <?php endif; ?>

</main>

<footer class="footer">
    Online Bookstore Management System · Customer Portal
</footer>

</body>
</html>
