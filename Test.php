<?php
// Visit http://localhost/your-folder/test.php to check everything is working
// DELETE this file when your site is ready

echo "<h2>XAMPP + DB Test</h2>";

// 1. PHP working?
echo "<p>✅ PHP is working (version " . phpversion() . ")</p>";

// 2. MySQL extension?
if (class_exists('mysqli')) {
    echo "<p>✅ mysqli extension is loaded</p>";
} else {
    echo "<p>❌ mysqli extension is NOT loaded — enable it in php.ini</p>";
}

// 3. DB connection?
$conn = @new mysqli('127.0.0.1', 'root', '', 'haruto_commissions', 3306);
if ($conn->connect_error) {
    echo "<p>❌ Cannot connect to database: " . $conn->connect_error . "</p>";
    echo "<p>→ Make sure MySQL is running in XAMPP and you ran the db_setup.sql file in phpMyAdmin</p>";
} else {
    echo "<p>✅ Connected to database <strong>haruto_commissions</strong></p>";

    // 4. Tables exist?
    $tables = ['commissions', 'service_settings', 'global_settings'];
    foreach ($tables as $t) {
        $r = $conn->query("SHOW TABLES LIKE '$t'");
        if ($r && $r->num_rows > 0) {
            echo "<p>✅ Table <strong>$t</strong> exists</p>";
        } else {
            echo "<p>❌ Table <strong>$t</strong> is MISSING — re-run db_setup.sql in phpMyAdmin</p>";
        }
    }
    $conn->close();
}

echo "<hr><p><em>Delete test.php when done.</em></p>";