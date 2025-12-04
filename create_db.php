<?php
$db = new SQLite3('catalog.db');
$db->exec("CREATE TABLE IF NOT EXISTS categories (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL
)");
$db->exec("CREATE TABLE IF NOT EXISTS products (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL,
  description TEXT,
  price REAL,
  category_id INTEGER
)");
echo "<h3>Database and tables created!</h3>";
?>
