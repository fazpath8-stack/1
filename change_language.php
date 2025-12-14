<?php
require_once 'config.php';

// Get the requested language
$lang = $_GET['lang'] ?? 'ar';

// Validate language
if (!in_array($lang, ['ar', 'en'])) {
    $lang = 'ar';
}

// Set the language in session
setLanguage($lang);

// Get the redirect URL or default to index
$redirect = $_GET['redirect'] ?? 'index.php';

// Sanitize redirect URL to prevent open redirect vulnerability
$redirect = basename($redirect);
if (!preg_match('/\.php$/', $redirect)) {
    $redirect = 'index.php';
}

// Redirect back to the previous page
header("Location: " . $redirect);
exit;
