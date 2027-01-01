<?php
$host = 'localhost';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);

    $sql = file_get_contents(__DIR__ . '/database.sql');
    if ($sql === false) {
        throw new RuntimeException('Unable to read database.sql.');
    }

    // Execute the schema and seed file one statement at a time so setup.php
    // remains safe to run more than once.
    foreach (explode(';', $sql) as $statement) {
        $statement = trim($statement);
        if ($statement === '') {
            continue;
        }

        try {
            $pdo->exec($statement);
        } catch (PDOException $e) {
            // Ignore duplicate seed rows on repeated setup runs.
            if ($e->errorInfo[1] !== 1062) {
                throw $e;
            }
        }
    }

    $pdo->exec("USE ecommerce_db");

    $insertUser = $pdo->prepare(
        "INSERT IGNORE INTO users (name, email, password, role) VALUES (?, ?, ?, ?)"
    );
    $insertUser->execute([
        'Store Admin',
        'admin@shop.com',
        password_hash('admin123', PASSWORD_BCRYPT),
        'admin'
    ]);
    $insertUser->execute([
        'Demo Customer',
        'user@shop.com',
        password_hash('user123', PASSWORD_BCRYPT),
        'user'
    ]);

    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE email = ?");
    $stmt->execute([password_hash('admin123', PASSWORD_BCRYPT), 'admin@shop.com']);
    $stmt->execute([password_hash('user123', PASSWORD_BCRYPT), 'user@shop.com']);

    echo "<div style='font-family:sans-serif;max-width:600px;margin:50px auto;padding:30px;border:1px solid #ddd;border-radius:10px;'>";
    echo "<h2 style='color:#16a34a;'>Database Setup Complete!</h2>";
    echo "<p>Database <strong>ecommerce_db</strong>, tables, and sample products are ready.</p>";
    echo "<ul>";
    echo "<li><strong>Admin Login:</strong> <code>admin@shop.com</code> / <code>admin123</code></li>";
    echo "<li><strong>Customer Login:</strong> <code>user@shop.com</code> / <code>user123</code></li>";
    echo "</ul>";
    echo "<a href='index.php' style='display:inline-block;margin-top:15px;padding:10px 20px;background:#2563eb;color:#fff;text-decoration:none;border-radius:6px;'>Go to Storefront &rarr;</a>";
    echo "</div>";
} catch (Throwable $e) {
    echo "Setup Error: " . htmlspecialchars($e->getMessage());
}
?>
