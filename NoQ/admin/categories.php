
<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../config/Database.php';

$conn = Database::getInstance()->getConnection();


// CSRF PROTECTION

if (empty($_SESSION['category_csrf'])) {
    $_SESSION['category_csrf'] = bin2hex(random_bytes(32));
}

$message = '';
$messageType = 'success';
$editCategory = null;


// HELPER

function h($value): string
{
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}


// HANDLE ADD / UPDATE

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['category_csrf'], $token)
    ) {

        $message = 'Invalid request. Please refresh the page and try again.';
        $messageType = 'error';

    } else {

        $action = $_POST['action'] ?? '';

        try {

            if ($action === 'ADD' || $action === 'UPDATE') {

                $categoryName = trim($_POST['category_name'] ?? '');
                $description = trim($_POST['description'] ?? '');

                if ($categoryName === '') {
                    throw new RuntimeException('Please enter a category name.');
                }

                if (mb_strlen($categoryName) > 100) {
                    throw new RuntimeException('Category name cannot exceed 100 characters.');
                }


                if ($action === 'ADD') {

                    $stmt = $conn->prepare(
                        'INSERT INTO business_category
                         (category_name, description)
                         VALUES (?, ?)'
                    );

                    $stmt->execute([
                        $categoryName,
                        $description !== '' ? $description : null
                    ]);

                    $message = 'Category added successfully.';

                } else {

                    $categoryId = filter_var(
                        $_POST['category_id'] ?? null,
                        FILTER_VALIDATE_INT
                    );

                    if (!$categoryId || $categoryId <= 0) {
                        throw new RuntimeException('Invalid category selected.');
                    }

                    $stmt = $conn->prepare(
                        'UPDATE business_category
                         SET category_name = ?, description = ?
                         WHERE category_id = ?'
                    );

                    $stmt->execute([
                        $categoryName,
                        $description !== '' ? $description : null,
                        $categoryId
                    ]);

                    if ($stmt->rowCount() === 0) {

                        $check = $conn->prepare(
                            'SELECT COUNT(*)
                             FROM business_category
                             WHERE category_id = ?'
                        );

                        $check->execute([$categoryId]);

                        if ((int)$check->fetchColumn() === 0) {
                            throw new RuntimeException('Category not found.');
                        }
                    }

                    $message = 'Category updated successfully.';

                }

            } else {

                throw new RuntimeException('Invalid action.');

            }

        } catch (PDOException $e) {

            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            if ($e->getCode() === '23000') {

                $message = 'That category name already exists or is being used by a business.';

            } else {

                $message = 'A database error occurred. Please try again.';

            }

            $messageType = 'error';

        } catch (Throwable $e) {

            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            $message = $e->getMessage();
            $messageType = 'error';

        }

    }

}


// LOAD EDIT CATEGORY

$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);

if ($editId && $editId > 0) {

    $stmt = $conn->prepare(
        'SELECT category_id, category_name, description
         FROM business_category
         WHERE category_id = ?'
    );

    $stmt->execute([$editId]);

    $editCategory = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

}


// GET EXISTING CATEGORIES

$categories = $conn->query(
    "SELECT
        bc.category_id,
        bc.category_name,
        bc.description,
        COUNT(b.business_id) AS business_count

     FROM business_category bc

     LEFT JOIN business b
        ON b.category_id = bc.category_id

     GROUP BY
        bc.category_id,
        bc.category_name,
        bc.description

     ORDER BY bc.category_name ASC"
)->fetchAll(PDO::FETCH_ASSOC);


// PAGE HEADER

$pageTitle = 'Category Management - NoQ';

require_once __DIR__ . '/../includes/header.php';

?>

<style>

/*
   NOQ ADMIN CATEGORY MANAGEMENT */

.admin-category-page {

    --admin-navy: #0C4461;
    --admin-sage: #7D9F81;
    --admin-cream: #FAEDDB;
    --admin-orange: #FC8118;

    min-height: 100vh;

    padding: 30px 35px;

    background: var(--admin-cream);
}

.admin-category-container {

    width: 100%;
    max-width: 1250px;

    margin: 0 auto;
}


/*
   HEADER */

.admin-page-header {

    display: flex;
    align-items: center;

    gap: 20px;

    padding: 23px 28px;

    margin-bottom: 22px;

    background: var(--admin-navy);
    color: var(--admin-cream);

    border-radius: 14px;

    box-shadow: 0 4px 14px rgba(12,68,97,.12);
}

.admin-page-logo {

    width: 115px;
    height: 65px;

    object-fit: contain;
    flex-shrink: 0;
}

.admin-page-header h1 {

    color: var(--admin-cream);

    font-size: 27px;
    font-weight: 700;

    margin: 0;
}


/*
   NAVIGATION */

.admin-back-links {

    display: flex;
    flex-wrap: wrap;

    gap: 20px;

    margin-bottom: 23px;
}

.admin-back-links a {

    color: var(--admin-navy);

    font-size: 13px;
    font-weight: 700;

    text-decoration: none;
}

.admin-back-links a:hover {
    color: var(--admin-sage);
}


/*
   FEEDBACK */

.category-message {

    padding: 13px 17px;

    margin-bottom: 22px;

    border-radius: 9px;

    font-size: 13px;
    font-weight: 700;
}

.category-message.success {

    background: var(--admin-sage);
    color: white;
}

.category-message.error {

    background: var(--admin-orange);
    color: white;
}


/*
   MAIN LAYOUT */

.category-content-grid {

    display: grid;

    grid-template-columns: minmax(280px, .85fr) minmax(0, 1.5fr);

    gap: 22px;

    align-items: start;
}


/*
   ADD / EDIT CARD */

.category-form-card {

    padding: 25px;

    background: var(--admin-navy);
    color: var(--admin-cream);

    border-radius: 13px;

    box-shadow: 0 4px 14px rgba(12,68,97,.12);
}

.category-form-card h2 {

    color: var(--admin-cream);

    font-size: 21px;
    font-weight: 700;

    margin: 0 0 22px;
}

.category-form-card label {

    display: block;

    color: var(--admin-cream);

    font-size: 12px;
    font-weight: 700;

    margin-bottom: 8px;
}

.category-form-card input,
.category-form-card textarea {

    width: 100%;

    box-sizing: border-box;

    padding: 12px;

    margin-bottom: 18px;

    border: 1px solid var(--admin-sage);
    border-radius: 7px;

    background: var(--admin-cream);
    color: var(--admin-navy);

    font-family: inherit;
    font-size: 13px;

    outline: none;
}

.category-form-card input {
    height: 44px;
}

.category-form-card textarea {

    min-height: 110px;

    resize: vertical;
}

.category-form-card input:focus,
.category-form-card textarea:focus {

    border-color: var(--admin-orange);

    box-shadow: 0 0 0 3px rgba(252,129,24,.15);
}


/*
   FORM BUTTONS */

.category-form-actions {

    display: flex;
    flex-direction: column;

    gap: 12px;
}

.category-form-actions .noq-button {

    width: 100%;
    justify-content: center;
}

.category-cancel {

    display: block;

    text-align: center;

    color: var(--admin-cream);

    font-size: 12px;
    font-weight: 700;

    text-decoration: none;

    padding: 10px;
}

.category-cancel:hover {
    color: var(--admin-orange);
}


/*
   CATEGORY LIST */

.category-list-card {

    padding: 25px;

    background: var(--admin-navy);
    color: var(--admin-cream);

    border-radius: 13px;

    box-shadow: 0 4px 14px rgba(12,68,97,.12);
}

.category-list-header {

    display: flex;
    align-items: center;
    justify-content: space-between;

    gap: 12px;

    margin-bottom: 20px;
}

.category-list-header h2 {

    color: var(--admin-cream);

    font-size: 21px;
    font-weight: 700;

    margin: 0;
}

.category-count {

    padding: 8px 12px;

    background: var(--admin-sage);
    color: white;

    border-radius: 7px;

    font-size: 12px;
    font-weight: 700;

    white-space: nowrap;
}


/*
   CATEGORY ITEMS */

.category-list {

    display: flex;
    flex-direction: column;

    gap: 12px;
}

.category-item {

    display: flex;
    align-items: center;
    justify-content: space-between;

    gap: 15px;

    padding: 17px;

    background: rgba(250,237,219,.09);

    border: 1px solid rgba(250,237,219,.12);

    border-radius: 9px;

    transition: background .2s ease;
}

.category-item:hover {
    background: rgba(250,237,219,.14);
}

.category-item-info {

    min-width: 0;
}

.category-item-info h3 {

    color: var(--admin-cream);

    font-size: 15px;
    font-weight: 700;

    margin: 0 0 6px;

    overflow-wrap: anywhere;
}

.category-item-info p {

    color: var(--admin-cream);

    font-size: 12px;
    line-height: 1.5;

    margin: 0 0 9px;

    opacity: .8;

    overflow-wrap: anywhere;
}

.category-business-count {

    display: inline-block;

    padding: 5px 9px;

    background: var(--admin-sage);
    color: white;

    border-radius: 5px;

    font-size: 10px;
    font-weight: 700;
}


/*
   EDIT BUTTON */

.category-edit-link {

    flex-shrink: 0;

    display: inline-flex;
    align-items: center;
    justify-content: center;

    min-width: 75px;
    min-height: 38px;

    padding: 8px 13px;

    background: var(--admin-sage);
    color: white;

    border-radius: 7px;

    font-size: 12px;
    font-weight: 700;

    text-decoration: none;

    transition: all .2s ease;
}

.category-edit-link:hover {

    background: #6B8E70;

    transform: translateY(-2px);
}


/*
   EMPTY STATE */

.category-empty {

    padding: 35px 15px;

    text-align: center;

    background: rgba(250,237,219,.08);

    border-radius: 9px;

    color: var(--admin-cream);

    font-size: 13px;
}


/*
   RESPONSIVE */

@media(max-width: 900px) {

    .category-content-grid {

        grid-template-columns: 1fr;

    }

}

@media(max-width: 520px) {

    .admin-category-page {
        padding: 17px 12px;
    }

    .admin-page-header {

        gap: 12px;
        padding: 17px;

    }

    .admin-page-logo {

        width: 80px;
        height: 48px;

    }

    .admin-page-header h1 {
        font-size: 20px;
    }

    .category-form-card,
    .category-list-card {
        padding: 18px;
    }

    .category-list-header h2 {
        font-size: 18px;
    }

    .category-item {
        padding: 13px;
    }

}

</style>


<main class="admin-category-page">

    <div class="admin-category-container">


        <!-- 
             PAGE HEADER
        = -->

        <header class="admin-page-header">

            <img
                src="../assets/images/noq-logo.webp"
                alt="NoQ Logo"
                class="admin-page-logo"
            >

            <h1>Category Management</h1>

        </header>


        <!-- NAVIGATION -->

        <nav class="admin-back-links">

            <a href="dashboard.php">
                &larr; Admin Dashboard
            </a>

            <a href="businesses.php">
                Business Management
            </a>

        </nav>


        <!-- FEEDBACK -->

        <?php if ($message !== ''): ?>

            <div class="category-message <?= h($messageType) ?>">
                <?= h($message) ?>
            </div>

        <?php endif; ?>


        <!-- 
             MAIN CONTENT
        = -->

        <div class="category-content-grid">


            <!-- 
                 ADD / EDIT CATEGORY
            = -->

            <section class="category-form-card">

                <h2>
                    <?= $editCategory ? 'Edit Category' : 'Add New Category' ?>
                </h2>


                <form
                    method="POST"
                    action="categories.php<?= $editCategory ? '?edit=' . (int)$editCategory['category_id'] : '' ?>"
                >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= h($_SESSION['category_csrf']) ?>"
                    >

                    <input
                        type="hidden"
                        name="action"
                        value="<?= $editCategory ? 'UPDATE' : 'ADD' ?>"
                    >

                    <?php if ($editCategory): ?>

                        <input
                            type="hidden"
                            name="category_id"
                            value="<?= (int)$editCategory['category_id'] ?>"
                        >

                    <?php endif; ?>


                    <label for="category_name">
                        Category Name
                    </label>

                    <input
                        type="text"
                        id="category_name"
                        name="category_name"
                        maxlength="100"
                        required
                        value="<?= h($editCategory['category_name'] ?? '') ?>"
                        placeholder="e.g. Hospital"
                    >


                    <label for="description">
                        Description
                    </label>

                    <textarea
                        id="description"
                        name="description"
                        placeholder="Briefly describe this category"
                    ><?= h($editCategory['description'] ?? '') ?></textarea>


                    <div class="category-form-actions">

                        <?php

                        $buttonText = $editCategory
                            ? 'Update Category'
                            : 'Add Category';

                        $buttonHref = '#';
                        $buttonSize = 'medium';

                        include __DIR__ .
                            '/../includes/components/button-sage.php';

                        ?>

                        <?php if ($editCategory): ?>

                            <a
                                href="categories.php"
                                class="category-cancel"
                            >
                                Cancel Editing
                            </a>

                        <?php endif; ?>

                    </div>


                </form>

            </section>


            <!-- 
                 EXISTING CATEGORIES
            = -->

            <section class="category-list-card">


                <div class="category-list-header">

                    <h2>Existing Categories</h2>

                    <span class="category-count">
                        <?= count($categories) ?> Categories
                    </span>

                </div>


                <?php if (!$categories): ?>


                    <div class="category-empty">
                        No categories have been added yet.
                    </div>


                <?php else: ?>


                    <div class="category-list">


                        <?php foreach ($categories as $category): ?>


                            <article class="category-item">


                                <div class="category-item-info">

                                    <h3>
                                        <?= h($category['category_name']) ?>
                                    </h3>


                                    <?php if (!empty($category['description'])): ?>

                                        <p>
                                            <?= h($category['description']) ?>
                                        </p>

                                    <?php endif; ?>


                                    <span class="category-business-count">

                                        <?= (int)$category['business_count'] ?>

                                        <?= (int)$category['business_count'] === 1
                                            ? 'Business'
                                            : 'Businesses' ?>

                                    </span>

                                </div>


                                <a
                                    href="categories.php?edit=<?= (int)$category['category_id'] ?>"
                                    class="category-edit-link"
                                >
                                    Edit
                                </a>


                            </article>


                        <?php endforeach; ?>


                    </div>


                <?php endif; ?>


            </section>


        </div>


    </div>

</main>


</body>
</html>
