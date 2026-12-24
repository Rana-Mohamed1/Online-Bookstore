
<?php
session_start();

require_once "db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "Customer") {
    redirect_to("customer_login.php");
}

$cart = $_SESSION["cart"] ?? [];

if (empty($cart)) {
    redirect_to("customer_cart.php");
}

$error = "";
$total_amount = 0;

foreach ($cart as $ISBN => $quantity) {
    $stmt = $conn->prepare(
        "SELECT selling_price, stock_quantity
         FROM books WHERE ISBN = ?"
    );

    $stmt->bind_param("s", $ISBN);
    $stmt->execute();

    $book = $stmt->get_result()->fetch_assoc();

    if ($book) {
        $total_amount += $book["selling_price"] * $quantity;
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $card_number = $_POST["card_number"] ?? "";
    $expiry_date = $_POST["expiry_date"] ?? "";

    if (strlen($card_number) != 16 || !ctype_digit($card_number)) {
        $error = "Card number must contain 16 digits.";
    } elseif (empty($expiry_date)) {
        $error = "Please enter the expiry date.";
    } elseif ($expiry_date < date("Y-m")) {
        $error = "Card has expired.";
    } else {

        $customer_id = $_SESSION["user_id"];
        $total_amount = 0;

        foreach ($cart as $ISBN => $quantity) {

            $stmt = $conn->prepare(
                "SELECT selling_price, stock_quantity
                 FROM books WHERE ISBN = ?"
            );

            $stmt->bind_param("s", $ISBN);
            $stmt->execute();

            $book = $stmt->get_result()->fetch_assoc();

            if (!$book || $quantity > $book["stock_quantity"]) {
                $error = "Not enough stock for one of the books.";
                break;
            }

            $total_amount += $book["selling_price"] * $quantity;
        }

        if ($error == "") {

            $conn->begin_transaction();

            try {

                $stmt = $conn->prepare(
                    "INSERT INTO customer_orders
                     (customer_id, order_date, total_amount, status)
                     VALUES (?, NOW(), ?, 'Paid')"
                );

                $stmt->bind_param("id", $customer_id, $total_amount);
                $stmt->execute();

                $order_id = $conn->insert_id;

                foreach ($cart as $ISBN => $quantity) {

                    $stmt = $conn->prepare(
                        "SELECT selling_price
                         FROM books WHERE ISBN = ?"
                    );

                    $stmt->bind_param("s", $ISBN);
                    $stmt->execute();

                    $book = $stmt->get_result()->fetch_assoc();

                    $price = $book["selling_price"];

                    $stmt = $conn->prepare(
                        "INSERT INTO customer_order_items
                         (order_id, ISBN, quantity, unit_price)
                         VALUES (?, ?, ?, ?)"
                    );

                    $stmt->bind_param(
                        "isid",
                        $order_id,
                        $ISBN,
                        $quantity,
                        $price
                    );

                    $stmt->execute();

                    $stmt = $conn->prepare(
                        "UPDATE books
                         SET stock_quantity = stock_quantity - ?
                         WHERE ISBN = ?"
                    );

                    $stmt->bind_param("is", $quantity, $ISBN);
                    $stmt->execute();
                }

                $conn->commit();

                unset($_SESSION["cart"]);

                redirect_to("customer_orders.php");
                exit;

            } catch (Exception $e) {

                $conn->rollback();
                $error = "Checkout failed. Please try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout</title>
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
        <a href="customer_cart.php">My Cart</a>
        <a href="customer_orders.php">My Orders</a>
        <a href="customer_profile.php">My Profile</a>
        <a href="customer_logout.php">Logout</a>
    </nav>

</header>

<main class="container">

    <div class="page-head">
        <div>
            <h1>Checkout</h1>
            <p class="subtext">
                Complete your purchase securely.
            </p>
        </div>

        <a href="customer_cart.php" class="btn btn-light">
            Back to Cart
        </a>
    </div>

    <div class="two-col">

        <section class="panel">

            <h2>Payment Information</h2>

            <p class="subtext">
                Enter your card information to confirm your order.
            </p>

            <?php if ($error != ""): ?>

                <p style="color:red;">
                    <?php echo h($error); ?>
                </p>

            <?php endif; ?>

            <form method="POST">

                <div class="form-group">
                    <label>Card Number</label>

                    <input type="text"
                           name="card_number"
                           maxlength="16"
                           minlength="16"
                           pattern="[0-9]{16}"
                           placeholder="16-digit card number"
                           required>
                </div>

                <br>

                <div class="form-group">
                    <label>Expiry Date</label>

                    <input type="month"
                           name="expiry_date"
                           min="<?php echo date('Y-m'); ?>"
                           required>
                </div>

                <br>

                <button type="submit" class="btn">
                    Confirm Order
                </button>

            </form>

        </section>

        <section class="panel">

            <h2>Order Summary</h2>

            <p class="subtext">
                Total amount to be paid.
            </p>

            <div class="stat">
                <div class="stat-label">Total Amount</div>

                <div class="stat-value">
                    <?php echo h(number_format($total_amount, 2)); ?>
                </div>

                <div class="stat-note">
                    Based on items in your shopping cart
                </div>
            </div>

        </section>

    </div>

</main>

<footer class="footer">
    Online Bookstore Management System · Customer Portal
</footer>

</body>
</html>
