<?php
require_once 'db.php';
require_once 'admin_auth.php';
$pageTitle = 'Books Management';
$message = '';
$error = '';
$categories = ['Science','Art','Religion','History','Geography'];
// Save authors and connect them to the book.
function save_authors(mysqli $conn, string $isbn, string $authorsText): void {
    $names = array_values(array_unique(array_filter(array_map('trim', preg_split('/[,;\n]+/', $authorsText)))));
    if (!$names) {
        throw new RuntimeException('Enter at least one author name.');
    }
    $delete = $conn->prepare('DELETE FROM Book_Authors WHERE ISBN=?');
    $delete->bind_param('s', $isbn);
    $delete->execute();
    $find = $conn->prepare('SELECT author_id FROM Authors WHERE author_name=? LIMIT 1');
    $insert = $conn->prepare('INSERT INTO Authors (author_name) VALUES (?)');
    $link = $conn->prepare('INSERT INTO Book_Authors (ISBN, author_id) VALUES (?, ?)');
    foreach ($names as $name) {
        $find->bind_param('s', $name);
        $find->execute();
        $found = $find->get_result()->fetch_assoc();
        if ($found) {
            $authorId = (int)$found['author_id'];
        } else {
            $insert->bind_param('s', $name);
            $insert->execute();
            $authorId = $conn->insert_id;
        }
        $link->bind_param('si', $isbn, $authorId);
        $link->execute();
    }
}
// Handle adding or updating a book.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'save_book') {
            $isbn = trim($_POST['isbn'] ?? '');
            $title = trim($_POST['title'] ?? '');
            $publisherIdInput = trim($_POST['publisher_id'] ?? '');
            $yearInput = trim($_POST['publication_year'] ?? '');
            $priceInput = trim($_POST['selling_price'] ?? '');
            $category = $_POST['category'] ?? '';
            $stockInput = trim($_POST['stock_quantity'] ?? '');
            $thresholdInput = trim($_POST['stock_threshold'] ?? '');
            $authorsText = trim($_POST['authors'] ?? '');
            // Validate required text fields.
            if ($isbn === '' || $title === '' || $authorsText === '') {
                throw new RuntimeException('ISBN, title, and author names are required.');
            }
            // Validate publisher ID.
            if (!ctype_digit($publisherIdInput) || (int)$publisherIdInput < 1) {
                throw new RuntimeException('Please select a valid publisher.');
            }
            $publisherId = (int)$publisherIdInput;
            // Validate publication year.
            if ( !ctype_digit($yearInput) || (int)$yearInput < 1 || (int)$yearInput > (int)date('Y')) {
                throw new RuntimeException('Please enter a valid publication year that is not in the future.');
            }
            $year = (int)$yearInput;
            // Validate selling price.
            if (!is_numeric($priceInput) || (float)$priceInput <= 0) {
                throw new RuntimeException('Selling price must be greater than zero.');
            }
            $price = (float)$priceInput;
            // Validate category.
            if (!in_array($category, $categories, true)) {
                throw new RuntimeException('Please select a valid category.');
            }
            // Validate stock and threshold.
            if ( !ctype_digit($stockInput) || !ctype_digit($thresholdInput)) {
                throw new RuntimeException('Stock quantity and threshold must be non-negative integers.');
            }
            $stock = (int)$stockInput;
            $threshold = (int)$thresholdInput;
            // Check that the selected publisher exists.
            $checkPublisher = $conn->prepare('SELECT publisher_id FROM Publishers WHERE publisher_id = ?');
            $checkPublisher->bind_param('i', $publisherId);
            $checkPublisher->execute();
            if (!$checkPublisher->get_result()->fetch_assoc()) {
                throw new RuntimeException('The selected publisher does not exist.');
            }
            $editing = ($_POST['mode'] ?? 'add') === 'edit';
            $conn->begin_transaction();
            if ($editing) {
                $originalIsbn = trim($_POST['original_isbn'] ?? '');
                if ($originalIsbn !== $isbn) {
                    throw new RuntimeException('ISBN cannot be changed after a book has been created.');
                }
                $stmt = $conn->prepare('UPDATE Books SET title=?,publisher_id=?,publication_year=?,selling_price=?,category=?,stock_quantity=?,stock_threshold=? WHERE ISBN=?');
                $stmt->bind_param('siidsiis',$title,$publisherId,$year,$price,$category,$stock,$threshold,$originalIsbn);
                $stmt->execute();
                save_authors($conn, $isbn, $authorsText);
                $conn->commit();
                redirect_to('books.php?success=' .urlencode('Book updated successfully.'));
            } else {
                $stmt = $conn->prepare('INSERT INTO Books(ISBN, title, publisher_id, publication_year,selling_price, category, stock_quantity, stock_threshold) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
                $stmt->bind_param('ssiidsii',$isbn,$title,$publisherId,$year,$price,$category,$stock,$threshold);
                $stmt->execute();
                save_authors($conn, $isbn, $authorsText);
                $conn->commit();
                redirect_to('books.php?success=' .urlencode('Book added successfully.'));
            }
        }
        if ($action === 'sell_copies') {
            $isbn = trim($_POST['isbn'] ?? '');
            $sold = (int)($_POST['quantity'] ?? 0);
            if ($isbn === '' || $sold < 1) {
                throw new RuntimeException('Enter a number of copies greater than zero.');
            }
            // Count publisher orders before the sale to detect whether the trigger created a new one.
            $ordersBefore = (int)$conn->query('SELECT COUNT(*) AS c FROM Publisher_Orders')->fetch_assoc()['c'];
            // The BEFORE UPDATE trigger rejects the sale if stock would become negative.
            $stmt = $conn->prepare('UPDATE Books SET stock_quantity = stock_quantity - ? WHERE ISBN = ?');
            $stmt->bind_param('is', $sold, $isbn);
            $stmt->execute();
            if ($stmt->affected_rows === 0) {
                throw new RuntimeException('Book not found.');
            }
            $ordersAfter = (int)$conn->query('SELECT COUNT(*) AS c FROM Publisher_Orders')->fetch_assoc()['c'];
            $msg = "Sale recorded: $sold copy(ies) deducted from stock.";
            if ($ordersAfter > $ordersBefore) {
                $msg .= ' Stock fell below the threshold, so a replenishment order was created.';
            }
            redirect_to('books.php?success=' . urlencode($msg));
        }
    } catch (Throwable $e) {
        try {
            $conn->rollback();
        } catch (Throwable $ignored) {
        }
        if ($e instanceof mysqli_sql_exception) {
            $errorCode = (int)$e->getCode();
            if ($errorCode === 1062) {
                $error = 'This ISBN already exists. Please enter a different ISBN.';
            } elseif ($errorCode === 1452) {
                $error = 'The selected publisher does not exist.';
            } elseif ($errorCode === 1644) {
                // Display the custom message raised by the trigger.
                $error = $e->getMessage();
            } else {
                $error = 'A database error occurred while saving the book. Please check the entered information.';
            }
        } else {
            $error = $e->getMessage();
        }
    }
}


// Display success message.
if (isset($_GET['success'])) {
    $message = (string)$_GET['success'];
}
// Get book information when editing.
$editBook = null;
if (isset($_GET['edit'])) {
    $isbnEdit = (string)$_GET['edit'];
    $stmt = $conn->prepare(
        "SELECT Books.*,GROUP_CONCAT(Authors.author_name SEPARATOR ', ') AS author_names FROM Books
         LEFT JOIN Book_Authors ON Book_Authors.ISBN = Books.ISBN
         LEFT JOIN Authors ON Authors.author_id = Book_Authors.author_id
         WHERE Books.ISBN = ? GROUP BY Books.ISBN");
    $stmt->bind_param('s', $isbnEdit);
    $stmt->execute();
    $editBook = $stmt->get_result()->fetch_assoc();
}
// Get publishers for the form.
$publishers = $conn->query('SELECT publisher_id, name FROM Publishers ORDER BY name');
// Search books.
$search = trim($_GET['q'] ?? '');
$sql = "SELECT Books.ISBN,Books.title,Books.publication_year,Books.selling_price,Books.category,Books.stock_quantity,Books.stock_threshold,
        Publishers.name AS publisher_name,GROUP_CONCAT(DISTINCT Authors.author_name ORDER BY Authors.author_name SEPARATOR ', ') AS authors FROM Books
    JOIN Publishers ON Publishers.publisher_id = Books.publisher_id
    LEFT JOIN Book_Authors ON Book_Authors.ISBN = Books.ISBN
    LEFT JOIN Authors ON Authors.author_id = Book_Authors.author_id";
if ($search !== '') {
    $sql .= " WHERE Books.ISBN LIKE CONCAT('%', ?, '%') OR Books.title LIKE CONCAT('%', ?, '%') OR Books.category LIKE CONCAT('%', ?, '%')
     OR Publishers.name LIKE CONCAT('%', ?, '%') OR Authors.author_name LIKE CONCAT('%', ?, '%')";
}
$sql .= " GROUP BY Books.ISBN ORDER BY Books.title";
if ($search !== '') {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('sssss',$search,$search,$search,$search,$search);
    $stmt->execute();
    $books = $stmt->get_result();
} else {
    $books = $conn->query($sql);
}

include 'includes/header.php';
?>

<div class="page-head">

    <div>
        <div class="eyebrow">Catalog</div>

        <h1>Books Management</h1>

        <p class="subtext">
            Search, add, and update books and their authors from one place.
        </p>
    </div>

    <a class="btn" href="#book-form">
        ＋ <?= $editBook ? 'Edit book' : 'Add new book' ?>
    </a>

</div>


<style>
    /* Compact table cells so the whole catalog fits without horizontal scrolling. */
    .table-wrap th, .table-wrap td { padding-left: 10px; padding-right: 10px; }

    /* Floating notification (toast). */
    .toast {
        position: fixed; top: 20px; right: 20px; z-index: 1000;
        max-width: 380px; display: flex; align-items: flex-start; gap: 12px;
        padding: 14px 16px; border-radius: 12px; color: #fff;
        font-size: 14px; line-height: 1.4;
        box-shadow: 0 8px 24px rgba(0, 0, 0, .18);
        animation: toast-in .25s ease-out;
        transition: opacity .3s, transform .3s;
    }
    .toast-success { background: #1f8a5b; }
    .toast-error { background: #c0392b; }
    .toast.hide { opacity: 0; transform: translateY(-10px); }
    .toast .toast-close {
        background: transparent; box-shadow: none; border: 0; color: #fff;
        font-size: 20px; line-height: 1; padding: 0 4px; margin-left: auto; cursor: pointer;
    }
    @keyframes toast-in { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: none; } }
</style>

<?php if ($message || $error): ?>
    <div id="toast" class="toast <?= $error ? 'toast-error' : 'toast-success' ?>" role="status">
        <span><?= h($error ?: $message) ?></span>
        <button type="button" class="toast-close" aria-label="Close" onclick="this.parentElement.remove()">&times;</button>
    </div>
<?php endif; ?>


<!-- Add or update book form -->
<section class="panel" id="book-form">

    <div class="panel-head">

        <div>
            <h2>
                <?= $editBook ? 'Update book' : 'Add a new book' ?>
            </h2>

            <p class="subtext">
                A book can have multiple authors.
                Separate author names with commas.
            </p>
        </div>

        <?php if ($editBook): ?>
            <a class="btn secondary" href="books.php">
                Cancel edit
            </a>
        <?php endif; ?>

    </div>


    <?php if ($publishers->num_rows === 0): ?>

        <div class="alert info">
            Add a publisher first in Publishers & Orders before creating a book.
        </div>

    <?php else: ?>

        <form method="post" action="books.php#book-form">

            <input type="hidden" name="action" value="save_book">

            <input
                type="hidden"
                name="mode"
                value="<?= $editBook ? 'edit' : 'add' ?>"
            >

            <?php if ($editBook): ?>
                <input
                    type="hidden"
                    name="original_isbn"
                    value="<?= h($editBook['ISBN']) ?>"
                >
            <?php endif; ?>


            <div class="field-grid">

                <div class="field">
                    <label for="isbn">ISBN</label>

                    <input
                        id="isbn"
                        name="isbn"
                        required
                        maxlength="20"
                        value="<?= h($editBook['ISBN'] ?? '') ?>"
                        <?= $editBook ? 'readonly' : '' ?>
                    >
                </div>


                <div class="field">
                    <label for="title">Book title</label>

                    <input
                        id="title"
                        name="title"
                        required
                        maxlength="200"
                        value="<?= h($editBook['title'] ?? '') ?>"
                    >
                </div>


                <div class="field">
                    <label for="publisher">Publisher</label>

                    <select id="publisher" name="publisher_id" required>

                        <option value="">Select publisher</option>

                        <?php
                        $publishers->data_seek(0);

                        while ($pub = $publishers->fetch_assoc()):
                        ?>

                            <option
                                value="<?= (int)$pub['publisher_id'] ?>"
                                <?= isset($editBook['publisher_id']) &&
                                (int)$editBook['publisher_id'] ===
                                (int)$pub['publisher_id'] ? 'selected' : '' ?>
                            >
                                <?= h($pub['name']) ?>
                            </option>

                        <?php endwhile; ?>

                    </select>
                </div>


                <div class="field">
                    <label for="authors">Author(s)</label>

                    <input
                        id="authors"
                        name="authors"
                        required
                        placeholder="e.g. Author One, Author Two"
                        value="<?= h($editBook['author_names'] ?? '') ?>"
                    >
                </div>


                <div class="field">
                    <label for="year">Publication year</label>

                    <input
                        id="year"
                        name="publication_year"
                        type="number"
                        min="1"
                        max="<?= date('Y') ?>"
                        required
                        value="<?= h($editBook['publication_year'] ?? date('Y')) ?>"
                    >
                </div>


                <div class="field">
                    <label for="price">Selling price</label>

                    <input
                        id="price"
                        name="selling_price"
                        type="number"
                        min="0.01"
                        step="0.01"
                        required
                        oninvalid="this.setCustomValidity('Selling price must be greater than 0.')"
                        oninput="this.setCustomValidity('')"
                        value="<?= h($editBook['selling_price'] ?? '') ?>"
                    >
                </div>


                <div class="field">
                    <label for="category">Category</label>

                    <select id="category" name="category" required>

                        <option value="">Select category</option>

                        <?php foreach ($categories as $cat): ?>

                            <option
                                value="<?= h($cat) ?>"
                                <?= ($editBook['category'] ?? '') === $cat
                                ? 'selected' : '' ?>
                            >
                                <?= h($cat) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>
                </div>


                <div class="field">
                    <label for="stock">Stock quantity</label>

                    <input
                        id="stock"
                        name="stock_quantity"
                        type="number"
                        min="0"
                        required
                        value="<?= h($editBook['stock_quantity'] ?? 0) ?>"
                    >
                </div>


                <div class="field">
                    <label for="threshold">Stock threshold</label>

                    <input
                        id="threshold"
                        name="stock_threshold"
                        type="number"
                        min="0"
                        required
                        value="<?= h($editBook['stock_threshold'] ?? 5) ?>"
                    >
                </div>

            </div>


            <div class="form-actions">

                <button type="submit">
                    <?= $editBook ? 'Save changes' : 'Add book' ?>
                </button>

                <?php if ($editBook): ?>
                    <a class="btn secondary" href="books.php">
                        Cancel
                    </a>
                <?php endif; ?>

            </div>

        </form>

    <?php endif; ?>

</section>


<!-- Books catalog -->
<section id="catalog">

    <div class="panel-head">

        <div>
            <h2>Book catalog</h2>

            <p class="subtext">
                Availability is based on current stock.
            </p>
        </div>

        <span class="muted">
            <?= $books->num_rows ?> result(s)
        </span>

    </div>


    <!-- Search form -->
    <form class="searchbar" method="get" action="books.php#catalog">

        <input
            name="q"
            value="<?= h($search) ?>"
            placeholder="Search by ISBN, title, category, author, or publisher"
        >

        <button type="submit">Search</button>

        <?php if ($search !== ''): ?>
            <a class="btn secondary" href="books.php#catalog">
                Clear
            </a>
        <?php endif; ?>

    </form>


    <div class="table-wrap">

        <table>

            <thead>
                <tr>
                    <th>ISBN / Title</th>
                    <th>Author(s)</th>
                    <th>Publisher</th>
                    <th>Category</th>
                    <th>Year</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Availability</th>
                    <th>Action</th>
                </tr>
            </thead>


            <tbody>

                <?php if ($books->num_rows): ?>

                    <?php while ($book = $books->fetch_assoc()): ?>

                        <tr>

                            <td>
                                <strong><?= h($book['title']) ?></strong>
                                <br>
                                <span class="muted">
                                    <?= h($book['ISBN']) ?>
                                </span>
                            </td>


                            <td>
                                <?= h($book['authors'] ?: '—') ?>
                            </td>


                            <td>
                                <?= h($book['publisher_name']) ?>
                            </td>


                            <td>
                                <?= h($book['category']) ?>
                            </td>


                            <td>
                                <?= (int)$book['publication_year'] ?>
                            </td>


                            <td>
                                <?= number_format(
                                    (float)$book['selling_price'],
                                    2
                                ) ?>
                            </td>


                            <td>
                                <?= (int)$book['stock_quantity'] ?>

                                <span class="muted">
                                    / <?= (int)$book['stock_threshold'] ?>
                                </span>
                            </td>


                            <td>

                                <span class="badge <?= (int)$book['stock_quantity'] > 0 ? 'available' : 'out' ?>">

                                    <?= (int)$book['stock_quantity'] > 0
                                        ? 'Available'
                                        : 'Out of stock' ?>

                                </span>

                            </td>


                            <td>
                                <a
                                    class="btn secondary small"
                                    href="books.php?edit=<?= urlencode($book['ISBN']) ?>#book-form"
                                >
                                    Edit
                                </a>

                                <form method="post" action="books.php" class="sell-form" style="display:flex; gap:6px; margin-top:6px;">
                                    <input type="hidden" name="action" value="sell_copies">
                                    <input type="hidden" name="isbn" value="<?= h($book['ISBN']) ?>">
                                    <input type="number" name="quantity" min="1" value="1" style="width:60px;" required>
                                    <button type="submit" class="small">Sell</button>
                                </form>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="9" class="empty">
                            No books match your search.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</section>


<script>
(function () {
    var KEY = 'books_scroll_y';

    // Restore the scroll position after a Sell action.
    try {
        var y = sessionStorage.getItem(KEY);
        if (y !== null) {
            window.scrollTo(0, parseInt(y, 10));
            sessionStorage.removeItem(KEY);
        }
    } catch (e) {}

    // Remember the scroll position when a sell form is submitted.
    document.querySelectorAll('.sell-form').forEach(function (form) {
        form.addEventListener('submit', function () {
            try { sessionStorage.setItem(KEY, String(window.scrollY)); } catch (e) {}
        });
    });

    // Auto-hide the notification (errors stay longer).
    var toast = document.getElementById('toast');
    if (toast) {
        var delay = toast.classList.contains('toast-error') ? 7000 : 4000;
        setTimeout(function () {
            toast.classList.add('hide');
            setTimeout(function () { toast.remove(); }, 300);
        }, delay);
    }

    // Remove ?success=... from the URL so a refresh does not show the message again.
    if (location.search.indexOf('success=') !== -1) {
        var url = new URL(location.href);
        url.searchParams.delete('success');
        history.replaceState(null, '', url.pathname + url.search + url.hash);
    }
})();
</script>

<?php include 'includes/footer.php'; ?>