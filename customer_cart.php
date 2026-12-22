
<?php
session_start();

require_once "db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "Customer") {
    redirect_to("customer_login.php");
}

if (isset($_POST["remove"])) {
    $ISBN = $_POST["ISBN"];

    unset($_SESSION["cart"][$ISBN]);

    redirect_to("customer_cart.php");
}

$cart = $_SESSION["cart"] ?? [];

$total = 0;
?>

<!DOCTYPE html>
<html>
<head>
    <title>Shopping Cart</title>
</head>
<body>

<h1>My Shopping Cart</h1>

<?php if (empty($cart)): ?>

    <p>Your cart is empty.</p>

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

        <h3><?php echo h($book["title"]); ?></h3>

        <p>
            Price: <?php echo h($book["selling_price"]); ?><br>
            Quantity: <?php echo h($quantity); ?><br>
            Total: <?php echo h($item_total); ?>
        </p>

        <form method="POST">

            <input type="hidden" name="ISBN"
                   value="<?php echo h($ISBN); ?>">

            <button type="submit" name="remove">
                Remove
            </button>

        </form>

        <hr>

    <?php endforeach; ?>

    <h2>Cart Total: <?php echo h($total); ?></h2>
    <a href="customer_checkout.php">Proceed to Checkout</a>
<?php endif; ?>

<a href="customer_books.php">Continue Shopping</a>

</body>
</html>
