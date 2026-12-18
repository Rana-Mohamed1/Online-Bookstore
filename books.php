
<?php
require_once "db.php";

$sql = "SELECT 
            Books.ISBN,
            Books.title,
            Publishers.name AS publisher_name,
            Books.publication_year,
            Books.selling_price,
            Books.category,
            Books.stock_quantity,
            GROUP_CONCAT(DISTINCT Authors.author_name SEPARATOR ', ') AS authors
        FROM Books
        INNER JOIN Publishers 
            ON Books.publisher_id = Publishers.publisher_id
        LEFT JOIN Book_Authors 
            ON Books.ISBN = Book_Authors.ISBN
        LEFT JOIN Authors 
            ON Book_Authors.author_id = Authors.author_id
        GROUP BY Books.ISBN";

$result = $conn->query($sql);

if (!$result) {
    die("Query failed: " . $conn->error);
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Books</title>
</head>
<body>

    <h1>Available Books</h1>

    <table border="1" cellpadding="10">
        <tr>
            <th>ISBN</th>
            <th>Title</th>
            <th>Publisher</th>
            <th>Authors</th>
            <th>Publication Year</th>
            <th>Price</th>
            <th>Category</th>
            <th>Stock</th>
        </tr>

        <?php
        while ($book = $result->fetch_assoc()) {
        ?>

        <tr>
            <td><?php echo $book['ISBN']; ?></td>
            <td><?php echo $book['title']; ?></td>
            <td><?php echo $book['publisher_name']; ?></td>
            <td><?php echo $book['authors'] ?? 'No author'; ?></td>
            <td><?php echo $book['publication_year']; ?></td>
            <td><?php echo $book['selling_price']; ?></td>
            <td><?php echo $book['category']; ?></td>
            <td><?php echo $book['stock_quantity']; ?></td>
        </tr>

        <?php
        }
        ?>

    </table>

</body>
</html>
