
<?php
session_start();

require_once "db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "Customer") {
    redirect_to("customer_login.php");
}

$ISBN = $_GET["ISBN"] ?? "";
$title = $_GET["title"] ?? "";
$category = $_GET["category"] ?? "";
$year = $_GET["year"] ?? "";
$author = $_GET["author"] ?? "";
$publisher = $_GET["publisher"] ?? "";

$sql = "SELECT
            b.ISBN,
            b.title,
            b.publication_year,
            b.selling_price,
            b.category,
            b.stock_quantity,
            p.name AS publisher_name,
            GROUP_CONCAT(DISTINCT a.author_name SEPARATOR ', ') AS authors
        FROM books b
        LEFT JOIN publishers p
            ON b.publisher_id = p.publisher_id
        LEFT JOIN book_authors ba
            ON b.ISBN = ba.ISBN
        LEFT JOIN authors a
            ON ba.author_id = a.author_id
        WHERE b.ISBN LIKE ?
        AND b.title LIKE ?
        AND (? = '' OR b.category = ?)
        AND (? = '' OR b.publication_year = ?)
        AND (? = '' OR a.author_name LIKE ?)
        AND (? = '' OR p.name LIKE ?)
        GROUP BY b.ISBN
        ORDER BY b.title";

$stmt = $conn->prepare($sql);

$search_ISBN = "%" . $ISBN . "%";
$search_title = "%" . $title . "%";
$search_author = "%" . $author . "%";
$search_publisher = "%" . $publisher . "%";

$stmt->bind_param(
    "ssssssssss",
    $search_ISBN,
    $search_title,
    $category,
    $category,
    $year,
    $year,
    $author,
    $search_author,
    $publisher,
    $search_publisher
);

$stmt->execute();

$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Books</title>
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
        <a href="customer_books.php" class="active">Books</a>
        <a href="customer_cart.php">My Cart</a>
        <a href="customer_orders.php">My Orders</a>
        <a href="customer_profile.php">My Profile</a>
        <a href="customer_logout.php">Logout</a>
    </nav>

</header>

<main class="container">

    <div class="page-head">
        <div>
            <h1>Search Books</h1>
            <p class="subtext">
                Search the catalog using any book attribute.
            </p>
        </div>

        <a href="customer_home.php" class="btn btn-light">
            Back to Dashboard
        </a>
    </div>

    <section class="panel">

        <h2>Search Filters</h2>

        <form method="GET">

            <div class="form-grid">

                <div class="form-group">
                    <label>ISBN</label>
                    <input type="text" name="ISBN"
                           value="<?php echo h($ISBN); ?>"
                           placeholder="Enter ISBN">
                </div>

                <div class="form-group">
                    <label>Book Title</label>
                    <input type="text" name="title"
                           value="<?php echo h($title); ?>"
                           placeholder="Enter book title">
                </div>

                <div class="form-group">
                    <label>Category</label>
                    <select name="category">
                        <option value="">All Categories</option>
                        <option value="Science" <?php if ($category == "Science") echo "selected"; ?>>Science</option>
                        <option value="Art" <?php if ($category == "Art") echo "selected"; ?>>Art</option>
                        <option value="Religion" <?php if ($category == "Religion") echo "selected"; ?>>Religion</option>
                        <option value="History" <?php if ($category == "History") echo "selected"; ?>>History</option>
                        <option value="Geography" <?php if ($category == "Geography") echo "selected"; ?>>Geography</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Publication Year</label>
                    <input type="number" name="year"
                           value="<?php echo h($year); ?>"
                           placeholder="Enter year">
                </div>

                <div class="form-group">
                    <label>Author</label>
                    <input type="text" name="author"
                           value="<?php echo h($author); ?>"
                           placeholder="Enter author name">
                </div>

                <div class="form-group">
                    <label>Publisher</label>
                    <input type="text" name="publisher"
                           value="<?php echo h($publisher); ?>"
                           placeholder="Enter publisher name">
                </div>

            </div>

            <div class="form-actions">
                <button type="submit" class="btn">
                    Search Books
                </button>

                <a href="customer_books.php" class="btn btn-light">
                    Clear Filters
                </a>
            </div>

        </form>

    </section>

    <section class="panel">

        <div class="panel-head">
            <div>
                <h2>Book Catalog</h2>
                <p class="subtext">
                    Available books and their details.
                </p>
            </div>
        </div>

        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>ISBN</th>
                        <th>Book Title</th>
                        <th>Author(s)</th>
                        <th>Publisher</th>
                        <th>Year</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Quantity</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($result->num_rows > 0): ?>

                    <?php while ($book = $result->fetch_assoc()): ?>

                        <tr>

                            <td><?php echo h($book["ISBN"]); ?></td>

                            <td>
                                <strong><?php echo h($book["title"]); ?></strong>
                            </td>

                            <td>
                                <?php echo h($book["authors"] ?? "Unknown"); ?>
                            </td>

                            <td>
                                <?php echo h($book["publisher_name"] ?? "Unknown"); ?>
                            </td>

                            <td><?php echo h($book["publication_year"]); ?></td>

                            <td><?php echo h($book["category"]); ?></td>

                            <td>
                                <?php echo h($book["selling_price"]); ?>
                            </td>

                            <td>
                                <?php if ($book["stock_quantity"] > 0): ?>
                                    <span class="badge badge-success">
                                        <?php echo h($book["stock_quantity"]); ?>
                                    </span>
                                <?php else: ?>
                                    <span class="badge badge-danger">
                                        Out of Stock
                                    </span>
                                <?php endif; ?>
                            </td>

                            <td>

                                <?php if ($book["stock_quantity"] > 0): ?>

                                    <form action="customer_add_to_cart.php"
                                          method="POST">

                                        <input type="hidden" name="ISBN"
                                               value="<?php echo h($book["ISBN"]); ?>">

                                        <input type="number" name="quantity"
                                               value="1" min="1"
                                               max="<?php echo h($book["stock_quantity"]); ?>"
                                               required>

                            </td>

                            <td>
                                        <button type="submit" class="btn">
                                            Add to Cart
                                        </button>

                                    </form>

                                <?php else: ?>

                                    <td>
                                        <span class="badge badge-danger">
                                            Unavailable
                                        </span>
                                    </td>

                                <?php endif; ?>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="10">
                            No books found matching your search.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</main>

<footer class="footer">
    Online Bookstore Management System · Customer Portal
</footer>

</body>
</html>
