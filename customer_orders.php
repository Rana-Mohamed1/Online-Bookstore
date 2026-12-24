```php
<?php
session_start();

require_once "db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "Customer") {
    redirect_to("customer_login.php");
}

$customer_id = $_SESSION["user_id"];

$stmt = $conn->prepare(
    "SELECT order_id, order_date, total_amount, status
     FROM customer_orders
     WHERE customer_id = ?
     ORDER BY order_date DESC"
);

$stmt->bind_param("i", $customer_id);
$stmt->execute();

$orders = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Orders | Online Bookstore</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header class="topbar">
    <div class="brand">
        <span class="brand-mark">B</span>
        <span class="brand-light">Online Bookstore</span>
    </div>

    <nav class="main-nav">
        <a href="customer_home.php">Home</a>
        <a href="customer_books.php">Books</a>
        <a href="customer_cart.php">My Cart</a>
        <a href="customer_orders.php" class="active">My Orders</a>
        <a href="customer_logout.php">Logout</a>
    </nav>
</header>

<main class="container">

    <div class="page-head">
        <div>
            <h1>My Orders</h1>
            <p class="subtext">View your order history and purchased books.</p>
        </div>
    </div>

    <?php if ($orders->num_rows > 0): ?>

        <?php while ($order = $orders->fetch_assoc()): ?>

            <section class="panel">

                <div class="panel-head">
                    <div>
                        <h2>Order #<?php echo h($order["order_id"]); ?></h2>
                        <p class="subtext">
                            <?php echo h($order["order_date"]); ?>
                        </p>
                    </div>

                    <span class="badge badge-success">
                        <?php echo h($order["status"]); ?>
                    </span>
                </div>

                <div class="grid stats">

                    <div class="stat">
                        <span class="subtext">Order ID</span>
                        <h3>#<?php echo h($order["order_id"]); ?></h3>
                    </div>

                    <div class="stat">
                        <span class="subtext">Total Amount</span>
                        <h3>
                            <?php echo h(number_format((float)$order["total_amount"], 2)); ?>
                        </h3>
                    </div>

                    <div class="stat">
                        <span class="subtext">Status</span>
                        <h3><?php echo h($order["status"]); ?></h3>
                    </div>

                </div>

                <h3>Order Items</h3>

                <?php
                $items_stmt = $conn->prepare(
                    "SELECT
                        coi.ISBN,
                        b.title,
                        coi.quantity,
                        coi.unit_price
                     FROM customer_order_items coi
                     JOIN books b ON coi.ISBN = b.ISBN
                     WHERE coi.order_id = ?"
                );

                $items_stmt->bind_param("i", $order["order_id"]);
                $items_stmt->execute();

                $items = $items_stmt->get_result();
                ?>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Book Title</th>
                                <th>ISBN</th>
                                <th>Quantity</th>
                                <th>Unit Price</th>
                                <th>Item Total</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php while ($item = $items->fetch_assoc()): ?>

                                <tr>
                                    <td>
                                        <?php echo h($item["title"]); ?>
                                    </td>

                                    <td>
                                        <?php echo h($item["ISBN"]); ?>
                                    </td>

                                    <td>
                                        <?php echo h($item["quantity"]); ?>
                                    </td>

                                    <td>
                                        <?php echo h(number_format((float)$item["unit_price"], 2)); ?>
                                    </td>

                                    <td>
                                        <?php
                                        echo h(number_format(
                                            (float)$item["quantity"] * (float)$item["unit_price"],
                                            2
                                        ));
                                        ?>
                                    </td>
                                </tr>

                            <?php endwhile; ?>

                        </tbody>
                    </table>
                </div>

            </section>

        <?php endwhile; ?>

    <?php else: ?>

        <section class="panel">
            <div class="panel-head">
                <h2>No Orders Yet</h2>
            </div>

            <p class="subtext">
                You haven't placed any orders yet. Start exploring our books!
            </p>

            <div class="form-actions">
                <a href="customer_books.php" class="btn">
                    Browse Books
                </a>
            </div>
        </section>

    <?php endif; ?>

</main>

<footer class="footer">
    Online Bookstore &copy; <?php echo date("Y"); ?>
</footer>

</body>
</html>
```