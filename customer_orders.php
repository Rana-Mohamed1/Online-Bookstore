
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
    <title>My Orders</title>
</head>
<body>

<h1>My Order History</h1>

<?php if ($orders->num_rows > 0): ?>

    <?php while ($order = $orders->fetch_assoc()): ?>

        <h2>Order #<?php echo h($order["order_id"]); ?></h2>

        <p>
            Date: <?php echo h($order["order_date"]); ?><br>
            Status: <?php echo h($order["status"]); ?><br>
            Total Amount: <?php echo h($order["total_amount"]); ?>
        </p>

        <h3>Order Items</h3>

        <?php
        $stmt = $conn->prepare(
            "SELECT 
                coi.ISBN,
                b.title,
                coi.quantity,
                coi.unit_price
             FROM customer_order_items coi
             JOIN books b ON coi.ISBN = b.ISBN
             WHERE coi.order_id = ?"
        );

        $stmt->bind_param("i", $order["order_id"]);
        $stmt->execute();

        $items = $stmt->get_result();
        ?>

        <?php while ($item = $items->fetch_assoc()): ?>

            <p>
                Book: <?php echo h($item["title"]); ?><br>
                ISBN: <?php echo h($item["ISBN"]); ?><br>
                Quantity: <?php echo h($item["quantity"]); ?><br>
                Unit Price: <?php echo h($item["unit_price"]); ?><br>
                Item Total:
                <?php echo h($item["quantity"] * $item["unit_price"]); ?>
            </p>

            <hr>

        <?php endwhile; ?>

    <?php endwhile; ?>

<?php else: ?>

    <p>You have no orders yet.</p>

<?php endif; ?>

<a href="customer_home.php">Back to Home</a>

</body>
</html>
