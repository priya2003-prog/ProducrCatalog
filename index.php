<?php
$db = new SQLite3('catalog.db');

// Export products to CSV
if (isset($_POST['export_csv'])) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename=products.csv');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID','Name','Description','Price','Category']);
    $result = $db->query("
        SELECT p.id, p.name, p.description, p.price, c.name AS category_name
        FROM products p LEFT JOIN categories c ON p.category_id = c.id
    ");
    if ($result) {
        while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
            fputcsv($out, [$row['id'],$row['name'],$row['description'],$row['price'],$row['category_name']]);
        }
    }
    fclose($out);
    exit();
}

// Add category
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cname']) && trim($_POST['cname']) !== '') {
    $stmt = $db->prepare("INSERT INTO categories(name) VALUES(?)");
    if ($stmt) {
        $stmt->bindValue(1, trim($_POST['cname']), SQLITE3_TEXT);
        $stmt->execute();
    }
    header('Location: index.php');
    exit();
}

// Rename category
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['rename_cat_id'], $_POST['new_cat_name']) && trim($_POST['new_cat_name']) !== '') {
    $stmt = $db->prepare("UPDATE categories SET name=? WHERE id=?");
    if ($stmt) {
        $stmt->bindValue(1, trim($_POST['new_cat_name']), SQLITE3_TEXT);
        $stmt->bindValue(2, (int)$_POST['rename_cat_id'], SQLITE3_INTEGER);
        $stmt->execute();
    }
    header('Location: index.php');
    exit();
}

// Delete empty category
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_cat_id'])) {
    $catId = (int)$_POST['delete_cat_id'];
    $count = $db->querySingle("SELECT COUNT(*) FROM products WHERE category_id = $catId");
    if ($count == 0) {
        $stmt = $db->prepare("DELETE FROM categories WHERE id = ?");
        if ($stmt) {
            $stmt->bindValue(1, $catId, SQLITE3_INTEGER);
            $stmt->execute();
        }
    } else {
        echo "<script>alert('Cannot delete category: It contains products.');</script>";
    }
    header('Location: index.php');
    exit();
}

// Edit Product
$editProduct = null;
if (isset($_GET['edit_id'])) {
    $id = (int)$_GET['edit_id'];
    $res = $db->query("SELECT * FROM products WHERE id = $id");
    $editProduct = $res ? $res->fetchArray(SQLITE3_ASSOC) : null;
}

// Add Product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pname']) && !isset($_POST['update_id'])) {
    $stmt = $db->prepare("INSERT INTO products(name, description, price, category_id) VALUES (?, ?, ?, ?)");
    if ($stmt) {
        $stmt->bindValue(1, $_POST['pname'], SQLITE3_TEXT);
        $stmt->bindValue(2, $_POST['pdesc'], SQLITE3_TEXT);
        $stmt->bindValue(3, floatval($_POST['pprice']), SQLITE3_FLOAT);
        $stmt->bindValue(4, (int)$_POST['pcat'], SQLITE3_INTEGER);
        $stmt->execute();
    }
    header('Location: index.php');
    exit();
}

// Update Product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_id'])) {
    $stmt = $db->prepare("UPDATE products SET name=?, description=?, price=?, category_id=? WHERE id=?");
    if ($stmt) {
        $stmt->bindValue(1, $_POST['pname'], SQLITE3_TEXT);
        $stmt->bindValue(2, $_POST['pdesc'], SQLITE3_TEXT);
        $stmt->bindValue(3, floatval($_POST['pprice']), SQLITE3_FLOAT);
        $stmt->bindValue(4, (int)$_POST['pcat'], SQLITE3_INTEGER);
        $stmt->bindValue(5, (int)$_POST['update_id'], SQLITE3_INTEGER);
        $stmt->execute();
    }
    header('Location: index.php');
    exit();
}

// Delete product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $stmt = $db->prepare("DELETE FROM products WHERE id=?");
    if ($stmt) {
        $stmt->bindValue(1, (int)$_POST['delete_id'], SQLITE3_INTEGER);
        $stmt->execute();
    }
    header('Location: index.php');
    exit();
}

// Search/filter products
$catFilter = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$searchTerm = isset($_GET['search']) ? trim($_GET['search']) : '';
if ($searchTerm != '') {
    $stmt = $db->prepare("
        SELECT p.id, p.name, p.description, p.price, c.name AS category_name
        FROM products p LEFT JOIN categories c ON p.category_id = c.id
        WHERE p.name LIKE :search OR p.description LIKE :search
    ");
    if ($stmt) {
        $stmt->bindValue(':search', '%'.$searchTerm.'%', SQLITE3_TEXT);
        $products = $stmt->execute();
    } else {
        $products = false;
    }
} elseif ($catFilter > 0) {
    $stmt = $db->prepare("
        SELECT p.id, p.name, p.description, p.price, c.name AS category_name
        FROM products p LEFT JOIN categories c ON p.category_id = c.id
        WHERE p.category_id = :catid
    ");
    if ($stmt) {
        $stmt->bindValue(':catid', $catFilter, SQLITE3_INTEGER);
        $products = $stmt->execute();
    } else {
        $products = false;
    }
} else {
    $products = $db->query("
        SELECT p.id, p.name, p.description, p.price, c.name AS category_name
        FROM products p LEFT JOIN categories c ON p.category_id = c.id
    ");
}

$totalProducts = $db->querySingle("SELECT COUNT(*) FROM products");
$totalCategories = $db->querySingle("SELECT COUNT(*) FROM categories");
$maxPrice = $db->querySingle("SELECT MAX(price) FROM products");
$minPrice = $db->querySingle("SELECT MIN(price) FROM products");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Product Catalog System</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
<link rel="stylesheet" href="style.css"/>
</head>
<body class="container my-5">

<h1 class="text-primary text-center mb-4">Product Catalog System</h1>
<div class="alert alert-info">
  Total Products: <?= $totalProducts ?> |
  Categories: <?= $totalCategories ?> |
  Max Price: ₹<?= number_format($maxPrice, 2) ?> |
  Min Price: ₹<?= number_format($minPrice, 2) ?>
</div>
<form method="POST"><button name="export_csv" class="btn btn-success mb-4">Export as CSV</button></form>

<h2>Add Category</h2>
<form method="POST" class="row g-3 mb-4">
  <div class="col-auto"><input type="text" name="cname" class="form-control" placeholder="Category Name" required></div>
  <div class="col-auto"><button type="submit" class="btn btn-primary">Add Category</button></div>
</form>

<h2>Categories</h2>
<ul class="list-group mb-4">
<?php
$categoriesRes = $db->query("SELECT * FROM categories");
if ($categoriesRes) {
    while ($cat = $categoriesRes->fetchArray(SQLITE3_ASSOC)):
?>
  <li class="list-group-item d-flex justify-content-between align-items-center">
    <form method="POST" class="d-flex align-items-center" style="margin:0;">
      <input type="hidden" name="rename_cat_id" value="<?= $cat['id'] ?>">
      <input type="text" name="new_cat_name" value="<?= htmlspecialchars($cat['name']) ?>" class="form-control me-2" style="width: 200px" required>
      <button type="submit" name="rename_category" class="btn btn-warning btn-sm">Rename</button>
    </form>
    <form method="POST" style="display:inline-block;">
      <input type="hidden" name="delete_cat_id" value="<?= $cat['id'] ?>">
      <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Delete this empty category?');">Delete</button>
    </form>
  </li>
<?php
endwhile;
} else {
    echo "<li class='list-group-item'>No categories found.</li>";
}
?>
</ul>

<h2><?= $editProduct ? 'Edit' : 'Add' ?> Product</h2>
<form method="POST" class="row g-3 mb-4">
  <div class="col-md-3">
    <input type="text" name="pname" class="form-control" placeholder="Product Name" value="<?= $editProduct ? htmlspecialchars($editProduct['name']) : '' ?>" required />
  </div>
  <div class="col-md-3">
    <input type="text" name="pdesc" class="form-control" placeholder="Description" value="<?= $editProduct ? htmlspecialchars($editProduct['description']) : '' ?>" required />
  </div>
  <div class="col-md-2">
    <input type="number" name="pprice" step="0.01" class="form-control" placeholder="Price" value="<?= $editProduct ? $editProduct['price'] : '' ?>" required />
  </div>
  <div class="col-md-2">
    <select name="pcat" class="form-select" required>
      <?php $catList = $db->query("SELECT * FROM categories");
      if ($catList) { while ($c = $catList->fetchArray(SQLITE3_ASSOC)):
        $sel = ($editProduct && $c['id'] == $editProduct['category_id']) ? 'selected' : '';
        echo "<option value='{$c['id']}' $sel>".htmlspecialchars($c['name'])."</option>";
      endwhile; } ?>
    </select>
  </div>
  <div class="col-md-2">
    <?php if($editProduct): ?>
      <input type="hidden" name="update_id" value="<?= $editProduct['id'] ?>">
      <button type="submit" class="btn btn-success">Update</button>
      <a href="index.php" class="btn btn-secondary">Cancel</a>
    <?php else: ?>
      <button type="submit" class="btn btn-primary">Add Product</button>
    <?php endif; ?>
  </div>
</form>

<form method="GET" class="mb-4">
  <div class="input-group">
    <input type="text" class="form-control" name="search" placeholder="Search products..." value="<?= htmlspecialchars($searchTerm) ?>">
    <button class="btn btn-outline-primary" type="submit">Search</button>
  </div>
</form>

<h2>Products</h2>
<table class="table table-bordered table-hover">
<thead class="table-primary">
<tr>
  <th>Name</th>
  <th>Description</th>
  <th>Price</th>
  <th>Category</th>
  <th>Actions</th>
</tr>
</thead>
<tbody>
<?php if ($products) : while ($prod = $products->fetchArray(SQLITE3_ASSOC)): ?>
<tr>
  <td><?= htmlspecialchars($prod['name']) ?></td>
  <td><?= htmlspecialchars($prod['description']) ?></td>
  <td>₹<?= number_format($prod['price'], 2) ?></td>
  <td><?= htmlspecialchars($prod['category_name'] ?? 'Uncategorized') ?></td>
  <td>
    <form method="POST" style="display:inline;">
      <input type="hidden" name="delete_id" value="<?= $prod['id'] ?>">
      <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Delete this product?');">Delete</button>
    </form>
    <a href="index.php?edit_id=<?= $prod['id'] ?>" class="btn btn-warning btn-sm ms-1">Edit</a>
  </td>
</tr>
<?php endwhile; else: ?>
<tr><td colspan="5">No products found or query error.</td></tr>
<?php endif; ?>
</tbody>
</table>
</body>
</html>
