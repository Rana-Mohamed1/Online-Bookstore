
<?php
session_start();

require_once "db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "Customer") {
    redirect_to("customer_login.php");
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    redirect_to("customer_books.php");
}

$ISBN = $_POST["ISBN"];
$quantity = (int) $_POST["quantity"];

if ($quantity < 1) {
    redirect_to("customer_books.php");
}

$stmt = $conn->prepare(
    "SELECT stock_quantity FROM books WHERE ISBN = ?"
);

$stmt->bind_param("s", $ISBN);
$stmt->execute();

$result = $stmt->get_result();
$book = $result->fetch_assoc();

if (!$book || $quantity > $book["stock_quantity"]) {
    echo "Invalid quantity or book is out of stock.";
    exit;
}

if (!isset($_SESSION["cart"])) {
    $_SESSION["cart"] = [];
}

if (isset($_SESSION["cart"][$ISBN])) {
    $new_quantity = $_SESSION["cart"][$ISBN] + $quantity;
} else {
    $new_quantity = $quantity;
}

if ($new_quantity > $book["stock_quantity"]) {
    echo "Requested quantity exceeds available stock.";
    exit;
}

$_SESSION["cart"][$ISBN] = $new_quantity;

redirect_to("customer_cart.php");
?>
