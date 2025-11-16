<?php
// config/db.php

// This ensures a session is started on any page that includes this file.
// It's crucial for tracking login status.
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// --- Database Connection ---

// These are the default credentials for Laragon.
const DB_HOST = 'localhost';
const DB_USER = 'root';
const DB_PASS = ''; // Laragon's default password is empty
const DB_NAME = 'enrollment'; // The database you created

try {
    // Create the database connection object ($pdo)
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME;
    $pdo = new PDO($dsn, DB_USER, DB_PASS);

    // Set PDO to throw exceptions on error, which makes debugging easier.
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Optional: Set default fetch mode to associative array.
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

} catch(PDOException $e) {
    // If connection fails, stop the script and show the error.
    // In a real production app, you'd log this error, not show it to the user.
    die("ERROR: Could not connect to database. " . $e->getMessage());
}
?>