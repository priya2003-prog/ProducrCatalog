<?php
$db = new SQLite3('catalog.db');
echo "<h2>Categories Table</h2>";
$res = $db->query("PRAGMA table_info(categories)");
echo "<pre>";
while ($row = $res->fetchArray(SQLITE3_ASSOC)) print_r($row);
echo "</pre>";

echo "<h2>Products Table</h2>";
$res = $db->query("PRAGMA table_info(products)");
echo "<pre>";
while ($row = $res->fetchArray(SQLITE3_ASSOC)) print_r($row);
echo "</pre>";

echo "<h3>Category Count: ".$db->querySingle("SELECT COUNT(*) FROM categories")."</h3>";
echo "<h3>Product Count: ".$db->querySingle("SELECT COUNT(*) FROM products")."</h3>";
?>
