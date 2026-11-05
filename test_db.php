
<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/db/db_config.php';

echo "<h2>LandIntel Database Test</h2>";
echo "<p>Database connection successful!</p>";

$result = mysqli_query($conn, "SHOW TABLES");

if ($result) {
    echo "<h3>Available tables</h3>";

    while ($row = mysqli_fetch_row($result)) {
        echo htmlspecialchars($row[0]) . "<br>";
    }
} else {
    echo "Table query failed: " . mysqli_error($conn);
}

mysqli_close($conn);
?>
