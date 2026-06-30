<?php
/**
 * includes/header.php
 * Expects: $pageTitle (string), optional $pageEyebrow
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'DevTrack') ?> · DevTrack</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
