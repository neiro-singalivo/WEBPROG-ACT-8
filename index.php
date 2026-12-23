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

// GET search + entries
$q             = trim((string) ($_GET["q"] ?? ""));
$filterCategory = (string) ($_GET["category"] ?? "");
$badge          = [
    "Casual"  => "bg-secondary",
    "Food"    => "bg-warning text-dark",
    "Travel"  => "bg-info text-dark",
    "Event"   => "bg-primary",
    "Hangout" => "bg-success",
];

$filtered = array_filter($entries, function (array $entry) use ($q, $filterCategory): bool {
    $matchesQuery = $q === "" || stripos(
        ($entry["title"] ?? "") . " " . ($entry["story"] ?? "") . " " . ($entry["mood"] ?? ""),
        $q
    ) !== false;
    $matchesCategory = $filterCategory === "" || ($entry["category"] ?? "") === $filterCategory;

    return $matchesQuery && $matchesCategory;
});

require "header.php";
?>

<div class="col-lg-8">

            <div class="card shadow border-0 mb-4" style="background: rgba(255,255,255,.93);">
                <div class="card-body">
                    <form method="GET" action="index.php" class="row g-2 align-items-center">
                        <div class="col-md-5">
                            <input type="text" name="q" class="form-control" placeholder="Search keyword (e.g. christmas)"
                                   value="<?= e($q) ?>">
                        </div>
                        <div class="col-md-3">
                            <select name="category" class="form-select">
                                <option value="">All categories</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= e($cat) ?>" <?= $filterCategory === $cat ? "selected" : "" ?>><?= e($cat) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4 d-flex gap-2">
                            <button type="submit" class="btn btn-success flex-fill">Search</button>
                            <a href="index.php" class="btn btn-outline-secondary flex-fill">Reset</a>
                        </div>
                    </form>
                </div>
            </div>

            <p class="small fw-semibold mb-3 px-2 py-1 rounded d-inline-block" style="background: rgba(255,255,255,.85);">
                Showing <span class="text-success"><?= count($filtered) ?></span> of <?= count($entries) ?> entries
            </p>

            <?php if (empty($entries)): ?>
                <div class="alert alert-light border text-center py-5 shadow-sm">
                    Your journal is empty. Log your first Christmas memory! 
                </div>
            <?php elseif (empty($filtered)): ?>
                <div class="alert alert-light border text-center py-5 shadow-sm">
                    No entries match your search. Try another keyword or category. 
                </div>
            <?php else: ?>
                <div class="row g-4">
                    <?php foreach ($filtered as $entry): ?>
                        <?php $cat = $entry["category"] ?? ""; ?>
                        <div class="col-md-6">
                            <div class="card h-100 shadow border-0" style="background: rgba(255,255,255,.93); border-top: 4px solid #165b33 !important;">
                                <div class="card-body d-flex flex-column">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="badge rounded-pill <?= e($badge[$cat] ?? "bg-secondary") ?>"><?= e($cat) ?></span>
                                        <small class="text-muted"><?= e(date("M j, Y", strtotime($entry["date"] ?? "now"))) ?></small>
                                    </div>
                                    <h3 class="h5 fw-bold" style="color:#165b33;"><?= e($entry["title"] ?? "") ?></h3>
                                    <p class="card-text flex-grow-1" style="white-space: pre-line;"><?= e($entry["story"] ?? "") ?></p>
                                    <p class="small mb-0" style="color:#c8102e;"><strong>Mood:</strong> <?= e($entry["mood"] ?? "") ?></p>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require "footer.php"; ?>
