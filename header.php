<?php
$pageTitle = $pageTitle ?? "My Vacation Journal";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, "UTF-8") ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="styling.css">
  <link rel="icon" type="image/png" href="images/cryo.jpg">
</head>
<body class="min-vh-100 d-flex flex-column bg-cover text-light">
    <header>
       <nav class="navbar shadow" style="background:#165b33; border-bottom:4px solid #c8102e;">
  <div class="container">
    <a class="navbar-brand fw-bold fs-3 text-white" href="index.php">
      🎄 Holiday <span style="color:#fbbf24;">Journal</span>
    </a>
    <span class="navbar-text text-white-50 d-none d-sm-block">
      My Christmas Vacation Journal Log
    </span>
  </div>
</nav>
    </header>
    <main class="container flex-grow-1 py-4">
