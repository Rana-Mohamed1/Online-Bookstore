
<?php
session_start();

require_once "db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "Customer") {
    redirect_to("customer_login.php");
}

$title = $_GET["title"] ?? "";
$category = $_GET["category"] ?? "";
$year = $_GET["year"] ?? "";

$sql = "SELECT 
            b.ISBN,
            b.title,
            b.publication_year,
            b.selling_price,
            b.category,
            b.stock_quantity,
            p.name AS publisher_name,
            GROUP_CONCAT(a.author_name SEPARATOR ', ') AS authors
        FROM books b
        LEFT JOIN publishers p 
            ON b.publisher_id = p.publisher_id
        LEFT JOIN book_authors ba 
            ON b.ISBN = ba.ISBN
        LEFT JOIN authors a 
            ON ba.author_id = a.author_id
        WHERE b.title LIKE ?
        AND (? = '' OR b.category = ?)
        AND (? = '' OR b.publication_year = ?)
        GROUP BY b.ISBN";

$stmt = $conn->prepare($sql);

$search_title = "%" . $title . "%";

$stmt->bind_param(
    "sssss",
    $search_title,
    $category,
    $category,
    $year,
    $year
);

$stmt->execute();

$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Search Books</title>
</head>
<body>

<h1>Search Books</h1>

<form method="GET">

    <label>Book Title:</label>
    <input type="text" name="title"
           value="<?php echo h($title); ?>">

    <br><br>

    <label>Category:</label>
    <select name="category">
        <option value="">All Categories</option>
        <option value="Science">Science</option>
        <option value="Art">Art</option>
        <option value="Religion">Religion</option>
        <option value="History">History</option>
        <option value="Geography">Geography</option>
    </select>

    <br><br>

    <label>Publication Year:</label>
    <input type="number" name="year"
           value="<?php echo h($year); ?>">

    <br><br>

    <button type="submit">Search</button>

</form>

<hr>

<?php if ($result->num_rows > 0): ?>

    <?php while ($book = $result->fetch_assoc()): ?>

        <h3><?php echo h($book["title"]); ?></h3>

        <p>
            ISBN: <?php echo h($book["ISBN"]); ?><br>
            Authors: <?php echo h($book["authors"] ?? "Unknown"); ?><br>
            Publisher: <?php echo h($book["publisher_name"] ?? "Unknown"); ?><br>
            Year: <?php echo h($book["publication_year"]); ?><br>
            Category: <?php echo h($book["category"]); ?><br>
            Price: <?php echo h($book["selling_price"]); ?><br>
            Stock: <?php echo h($book["stock_quantity"]); ?>
        </p>
        <form action="customer_add_to_cart.php" method="POST">

          <input type="hidden" name="ISBN"
           value="<?php echo h($book["ISBN"]); ?>">

          <label>Quantity:</label>

          <input type="number" name="quantity"
           value="1" min="1"
           max="<?php echo h($book["stock_quantity"]); ?>"
           required>

          <button type="submit">Add to Cart</button>

        </form>

        <hr>

    <?php endwhile; ?>

<?php else: ?>

    <p>No books found.</p>

<?php endif; ?>

<a href="customer_home.php">Back to Home</a>

</body>
</html>
