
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

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $card_number = $_POST["card_number"] ?? "";
    $expiry_date = $_POST["expiry_date"] ?? "";

    if (strlen($card_number) != 16 || !ctype_digit($card_number)) {
        $error = "Card number must contain 16 digits.";
    } elseif (empty($expiry_date)) {
        $error = "Please enter the expiry date.";
        
    } 
     elseif ($expiry_date < date("Y-m")) {
        $error = "Card has expired.";

    }
    else {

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

                echo "Order completed successfully!";
                echo "<br><a href='customer_home.php'>Back to Home</a>";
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
<html>
<head>
    <title>Checkout</title>
</head>
<body>

<h1>Checkout</h1>

<?php if ($error != ""): ?>
    <p style="color:red;">
        <?php echo h($error); ?>
    </p>
<?php endif; ?>

<form method="POST">

    <label>Card Number:</label>
    <input type="text"
           name="card_number"
           maxlength="16"
           required>

    <br><br>

    <label>Expiry Date:</label>
    <input type="month"
           name="expiry_date"
           required>

    <br><br>

    <button type="submit">Confirm Order</button>

</form>

<a href="customer_cart.php">Back to Cart</a>

</body>
</html>
