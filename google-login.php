<?php
session_start();
require_once __DIR__ . '/includes/google-auth-config.php';

$client = getGoogleClient();

// Preserve return URL via state parameter
$return_url = isset($_GET['return']) ? $_GET['return'] : 'index.php';
$client->setState($return_url);

$auth_url = $client->createAuthUrl();
header('Location: ' . filter_var($auth_url, FILTER_SANITIZE_URL));
exit();
?>
