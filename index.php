

<?php

// Fallback so the app still works when the mbstring extension is disabled
if (!function_exists("mb_strlen")) {
    function mb_strlen($string)
    {
        return preg_match_all("/./us", (string) $string);
    }
}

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

// POST: validate and save
$errors = [];
$old    = ["title" => "", "date" => "", "category" => "", "mood" => "", "story" => ""];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    foreach ($old as $field => $_value) {
        $old[$field] = trim((string) ($_POST[$field] ?? ""));
    }

    if ($old["title"] === "") {
        $errors[] = "Title is required.";
    } elseif (mb_strlen($old["title"]) < 3) {
        $errors[] = "Title must be at least 3 characters.";
    }

    $date = DateTime::createFromFormat("Y-m-d", $old["date"]);
    $dateErrors = DateTime::getLastErrors();
    if ($old["date"] === "") {
        $errors[] = "Date is required.";
    } elseif (
        !$date
        || ($dateErrors !== false && ($dateErrors["warning_count"] > 0 || $dateErrors["error_count"] > 0))
        || $date->format("Y-m-d") !== $old["date"]
    ) {
        $errors[] = "Date is not a valid date.";
    }

    if (!in_array($old["category"], $categories, true)) {
        $errors[] = "Please choose a valid category.";
    }

    if (!in_array($old["mood"], $moods, true)) {
        $errors[] = "Please choose a valid mood.";
    }

    if ($old["story"] === "") {
        $errors[] = "Journal story is required.";
    } elseif (mb_strlen($old["story"]) < 10) {
        $errors[] = "Journal story must be at least 10 characters.";
    }

    if (empty($errors)) {
        $newEntry = [
            "title"    => $old["title"],
            "date"     => $old["date"],
            "category" => $old["category"],
            "mood"     => $old["mood"],
            "story"    => $old["story"],
        ];
        array_unshift($entries, $newEntry);

        $json = json_encode($entries, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        if ($json === false || file_put_contents($dataFile, $json, LOCK_EX) === false) {
            $errors[] = "Could not save your journal entry.";
            array_shift($entries);
        } else {
            header("Location: index.php?saved=1");
            exit;
        }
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

<div class="row g-4">
    <?php if (isset($_GET["saved"])): ?>
        <div class="col-12">
            <div class="alert alert-success shadow-sm">Your journal entry was saved successfully.</div>
        </div>
    <?php endif; ?>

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
                                        <?php
                                        $entryDate = DateTime::createFromFormat("Y-m-d", (string) ($entry["date"] ?? ""));
                                        $displayDate = $entryDate ? $entryDate->format("M j, Y") : (string) ($entry["date"] ?? "");
                                        ?>
                                        <small class="text-muted"><?= e($displayDate) ?></small>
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

        <!-- POST and SAVE -->
    <div class="col-lg-4">
        <div class="card shadow border-0" style="background: rgba(255,255,255,.93);">
            <div class="card-header fw-bold text-white" style="background:#165b33;">Add a Journal Entry</div>
            <div class="card-body">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="POST" action="index.php">
                    <div class="mb-3">
                        <label for="title" class="form-label">Title</label>
                        <input type="text" id="title" name="title" class="form-control" value="<?= e($old["title"]) ?>">
                    </div>
                    <div class="mb-3">
                        <label for="date" class="form-label">Date</label>
                        <input type="date" id="date" name="date" class="form-control" value="<?= e($old["date"]) ?>">
                    </div>
                    <div class="mb-3">
                        <label for="category" class="form-label">Category</label>
                        <select id="category" name="category" class="form-select">
                            <option value="">Choose a category</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= e($cat) ?>" <?= $old["category"] === $cat ? "selected" : "" ?>><?= e($cat) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="mood" class="form-label">Mood</label>
                        <select id="mood" name="mood" class="form-select">
                            <option value="">Choose a mood</option>
                            <?php foreach ($moods as $mood): ?>
                                <option value="<?= e($mood) ?>" <?= $old["mood"] === $mood ? "selected" : "" ?>><?= e($mood) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="story" class="form-label">Journal Story</label>
                        <textarea id="story" name="story" class="form-control" rows="5"><?= e($old["story"]) ?></textarea>
                    </div>
                    <button type="submit" class="btn btn-success w-100">Save Entry</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require "footer.php"; ?>
