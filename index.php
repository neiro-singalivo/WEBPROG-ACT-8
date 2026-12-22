<?php

$dataFile   = __DIR__ . "/journal.json";
$categories = ["Casual", "Food", "Travel", "Event", "Hangout"];
$moods      = ["Happy", "Grateful", "Bored", "Excited", "Nostalgic"];

// Escape helper (XSS protection)
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

// Load Data from JSON file
$entries = [];
if (file_exists($dataFile)) {
    $json    = file_get_contents($dataFile);
    $decoded = json_decode($json, true);
    if (is_array($decoded)) {
        $entries = $decoded;
    }
}

require 'header.php'; ?>
<?php require 'footer.php'; ?>
