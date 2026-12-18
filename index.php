<?php

session_start();

define('APP_LOADED', true);

require_once __DIR__ . '/config/connectdb.php';

function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function format_date_only(?string $value): string
{
    if ($value === null || trim($value) === '') {
        return '-';
    }
    $timestamp = strtotime($value);
    if ($timestamp === false) {
        return $value;
    }
    return date('d-F-Y', $timestamp);
}

function redirect(string $url): void
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Location: ' . $url);
    exit;
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

function get_flash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(?string $token): bool
{
    return is_string($token) && hash_equals(csrf_token(), $token);
}

function clear_stored_results(mysqli $connection): void
{
    while ($connection->more_results()) {
        $connection->next_result();
        $extraResult = $connection->store_result();
        if ($extraResult instanceof mysqli_result) {
            $extraResult->free();
        }
    }
}

function fetch_all_products(mysqli $connection): array
{
    $result = $connection->query(
        'SELECT ProductID, ProductName, Qty, Price, Amount, Description, create_date
         FROM TblProducts
         ORDER BY ProductID ASC'
    );
    $rows = $result->fetch_all(MYSQLI_ASSOC);
    $result->free();
    return $rows;
}

function render_row_actions(int $productId, string $productName = ''): string
{
    $safeName = e($productName);
    return '<div class="action-group">'
        . '<a href="index.php?page=editproduct&amp;id=' . $productId . '" class="btn-icon btn-edit" title="Edit" aria-label="Edit product">'
        . '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        . '<path d="M12 20h9"></path>'
        . '<path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path>'
        . '</svg>'
        . '</a>'
        . '<button type="button" class="btn-icon btn-danger-ghost" title="Delete" aria-label="Delete product"'
        . ' data-bs-toggle="modal" data-bs-target="#deleteModal"'
        . ' data-product-id="' . $productId . '" data-product-name="' . $safeName . '">'
        . '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        . '<polyline points="3 6 5 6 21 6"></polyline>'
        . '<path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>'
        . '</svg>'
        . '</button>'
        . '</div>';
}

function validate_product_input(array $source): array
{
    $name = isset($source['product_name']) && is_string($source['product_name']) ? trim($source['product_name']) : '';
    $qtyRaw = isset($source['qty']) && is_string($source['qty']) ? trim($source['qty']) : '';
    $priceRaw = isset($source['price']) && is_string($source['price']) ? trim($source['price']) : '';
    $description = isset($source['description']) && is_string($source['description']) ? trim($source['description']) : '';

    $errors = [];

    if ($name === '') {
        $errors[] = 'Product name is required.';
    } elseif (mb_strlen($name, 'UTF-8') > 100) {
        $errors[] = 'Product name must be 100 characters or fewer.';
    }

    $qty = filter_var($qtyRaw, FILTER_VALIDATE_INT);
    if ($qty === false || $qty < 0 || $qty > 2147483647) {
        $errors[] = 'Quantity must be a whole number (0 or greater).';
    }

    if ($priceRaw === '' || !is_numeric($priceRaw)) {
        $errors[] = 'Price must be a valid number.';
        $price = 0.0;
    } else {
        $price = round((float)$priceRaw, 2);
        if (!is_finite($price) || $price <= 0 || $price > 99999999.99) {
            $errors[] = 'Price must be greater than 0 and at most 99,999,999.99.';
        }
    }

    if ($qty !== false && is_finite($price) && $price > 0 && ($qty * $price) > 9999999999.99) {
        $errors[] = 'Total amount (Qty x Price) exceeds the maximum allowed value.';
    }

    if (mb_strlen($description, 'UTF-8') > 255) {
        $errors[] = 'Description must be 255 characters or fewer.';
    }

    return [
        'data' => [
            'product_name' => $name,
            'qty' => $qty === false ? $qtyRaw : $qty,
            'price' => (empty($errors) && is_finite($price)) ? $price : $priceRaw,
            'description' => $description === '' ? null : $description,
            'description_raw' => $description,
        ],
        'errors' => $errors,
    ];
}

$routes = [
    'listview' => __DIR__ . '/view/listview.php',
    'insertproduct' => __DIR__ . '/view/insertproduct.php',
    'proceduregetbyid' => __DIR__ . '/view/proceduregetbyid.php',
    'proceduregetbyname' => __DIR__ . '/view/proceduregetbyname.php',
    'editproduct' => __DIR__ . '/view/editproduct.php',
    'deleteproduct' => __DIR__ . '/view/deleteproduct.php',
];

$page = $_GET['page'] ?? 'listview';
if (!is_string($page) || !isset($routes[$page])) {
    $page = 'listview';
}

$pageTitle = 'Product List';

ob_start();
require $routes[$page];
$content = ob_get_clean();

$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> - GROUP06</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Khmer:wdth,wght@75,400..700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="./css/bootstrap.css">
    <link rel="stylesheet" href="./css/style.css?v=<?= e((string)filemtime(__DIR__ . '/css/style.css')) ?>">
</head>

<body>
    <div class="container app-shell">
        <header class="app-header">
            <a class="app-brand" href="index.php?page=listview">GROUP06</a>

            <nav class="app-nav" aria-label="Primary navigation">
                <a class="app-nav-link<?= $page === 'listview' ? ' active' : '' ?>"
                    href="index.php?page=listview"<?= $page === 'listview' ? ' aria-current="page"' : '' ?>>Product List</a>
                <a class="app-nav-link<?= $page === 'insertproduct' ? ' active' : '' ?>"
                    href="index.php?page=insertproduct"<?= $page === 'insertproduct' ? ' aria-current="page"' : '' ?>>Add Product</a>
                <a class="app-nav-link<?= $page === 'proceduregetbyid' ? ' active' : '' ?>"
                    href="index.php?page=proceduregetbyid"<?= $page === 'proceduregetbyid' ? ' aria-current="page"' : '' ?>>Search by ID</a>
                <a class="app-nav-link<?= $page === 'proceduregetbyname' ? ' active' : '' ?>"
                    href="index.php?page=proceduregetbyname"<?= $page === 'proceduregetbyname' ? ' aria-current="page"' : '' ?>>Search by Name</a>
            </nav>
        </header>

        <main>
            <?= $content ?>
        </main>
    </div>

    <?php if ($flash !== null): ?>
        <?php
        $toastType = in_array($flash['type'], ['success', 'danger', 'warning', 'info'], true)
            ? $flash['type']
            : 'info';
        ?>
        <div class="toast-stack" aria-live="polite" aria-atomic="true">
            <div class="app-toast app-toast-<?= e($toastType) ?>" id="flashToast" role="status">
                <span class="app-toast-icon" aria-hidden="true">
                    <?php if ($toastType === 'success'): ?>
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"
                            stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="20 6 9 17 4 12"></polyline>
                        </svg>
                    <?php elseif ($toastType === 'danger'): ?>
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"
                            stroke-linecap="round" stroke-linejoin="round">
                            <line x1="18" y1="6" x2="6" y2="18"></line>
                            <line x1="6" y1="6" x2="18" y2="18"></line>
                        </svg>
                    <?php else: ?>
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"
                            stroke-linecap="round" stroke-linejoin="round">
                            <line x1="12" y1="8" x2="12" y2="12"></line>
                            <line x1="12" y1="16" x2="12.01" y2="16"></line>
                        </svg>
                    <?php endif; ?>
                </span>
                <span class="app-toast-message"><?= e($flash['message']) ?></span>
                <button type="button" class="app-toast-close" id="flashToastClose" aria-label="Close notification">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
            </div>
        </div>
        <script>
            (function () {
                var toast = document.getElementById('flashToast');
                var closeBtn = document.getElementById('flashToastClose');
                if (!toast) return;
                function hideToast() {
                    toast.classList.add('is-hiding');
                    setTimeout(function () {
                        if (toast.parentNode) toast.parentNode.remove();
                    }, 200);
                }
                if (closeBtn) closeBtn.addEventListener('click', hideToast);
                setTimeout(hideToast, 3500);
            })();
        </script>
    <?php endif; ?>

    <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered delete-modal-dialog">
            <div class="modal-content delete-modal-content">
                <div class="modal-body delete-modal-body">
                    <h2 class="delete-modal-title" id="deleteModalTitle">Delete Product</h2>
                    <p class="delete-modal-text">
                        Are you sure you want to delete <strong id="deleteModalProductName">this product</strong>?
                    </p>
                </div>
                <div class="delete-modal-actions">
                    <button type="button" class="btn-ghost" data-bs-dismiss="modal">No</button>
                    <form method="post" action="index.php?page=deleteproduct" class="d-inline">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="id" id="deleteModalProductId" value="">
                        <button type="submit" class="btn-danger-solid">Yes</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="./js/bootstrap.bundle.js"></script>
    <script>
        (function () {
            var deleteModal = document.getElementById('deleteModal');
            if (!deleteModal) return;
            deleteModal.addEventListener('show.bs.modal', function (event) {
                var trigger = event.relatedTarget;
                if (!trigger) return;
                var idInput = document.getElementById('deleteModalProductId');
                var nameEl = document.getElementById('deleteModalProductName');
                if (idInput) {
                    idInput.value = trigger.getAttribute('data-product-id') || '';
                }
                if (nameEl) {
                    var name = trigger.getAttribute('data-product-name');
                    nameEl.textContent = name ? '"' + name + '"' : 'this product';
                }
            });
        })();
    </script>
</body>

</html>
