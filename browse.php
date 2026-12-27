<?php
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/db.php';
requireLoginPage();

$pageTitle = 'Browse Quizzes — QuizVerse';
$activePage = 'dashboard';
$pageScripts = ['assets/js/quizzes.js?v=1'];
require_once __DIR__ . '/includes/header.php';

$pdo = getDB();

$search = trim((string)($_GET['q'] ?? ''));
$categorySlug = trim((string)($_GET['category'] ?? ''));
$difficulty = strtolower((string)($_GET['difficulty'] ?? 'all'));
$level = strtolower((string)($_GET['level'] ?? 'all'));
$tag = trim((string)($_GET['tag'] ?? ''));
$sort = strtolower((string)($_GET['sort'] ?? 'default'));

$allowedDifficulties = ['all', 'easy', 'medium', 'hard'];
$allowedLevels = ['all', 'beginner', 'intermediate', 'advanced', 'mixed'];
$allowedSorts = ['default', 'recent', 'popular', 'hardest'];

if (!in_array($difficulty, $allowedDifficulties, true)) {
    $difficulty = 'all';
}
if (!in_array($level, $allowedLevels, true)) {
    $level = 'all';
}
if (!in_array($sort, $allowedSorts, true)) {
    $sort = 'default';
}

try {
    $categories = $pdo->query(
        "SELECT id, slug, name FROM categories WHERE is_active = 1 ORDER BY sort_order ASC, name ASC"
    )->fetchAll();

    $tagRows = $pdo->query(
        "SELECT tags FROM quizzes WHERE is_active = 1 AND tags <> ''"
    )->fetchAll();

    $tagMap = [];
    foreach ($tagRows as $row) {
        foreach (explode(',', (string)$row['tags']) as $rawTag) {
            $clean = strtolower(trim($rawTag));
            if ($clean === '') {
                continue;
            }
            $tagMap[$clean] = $clean === 'all' ? 'mixed' : $clean;
        }
    }
    $tags = array_values($tagMap);

    $where = ['q.is_active = 1'];
    $params = [];

    if ($search !== '') {
        $where[] = "CONCAT(q.title, ' ', q.description, ' ', c.name, ' ', q.tags) LIKE :search";
        $params[':search'] = '%' . $search . '%';
    }
    if ($categorySlug !== '') {
        $where[] = 'c.slug = :category';
        $params[':category'] = $categorySlug;
    }
    if ($difficulty !== 'all') {
        $where[] = 'q.difficulty = :difficulty';
        $params[':difficulty'] = $difficulty;
    }
    if ($level !== 'all') {
        $where[] = 'q.level = :level';
        $params[':level'] = $level;
    }
    if ($tag !== '') {
        $where[] = "FIND_IN_SET(:tag, REPLACE(q.tags, ' ', '')) > 0";
        $params[':tag'] = strtolower($tag);
    }

    $whereSql = implode(' AND ', $where);

    switch ($sort) {
        case 'recent':
            $orderBy = 'q.created_at DESC, q.sort_order ASC';
            break;
        case 'popular':
            $orderBy = 'COUNT(DISTINCT a.id) DESC, q.created_at DESC';
            break;
        case 'hardest':
            $orderBy = "CASE q.difficulty WHEN 'hard' THEN 3 WHEN 'medium' THEN 2 WHEN 'easy' THEN 1 ELSE 0 END DESC, q.created_at DESC";
            break;
        default:
            $orderBy = 'q.sort_order ASC, c.sort_order ASC, q.title ASC';
    }

    $sql = "
        SELECT
            q.id,
            q.title,
            q.description,
            q.difficulty,
            q.level,
            q.tags,
            q.created_at,
            c.id AS category_id,
            c.slug AS category_slug,
            c.name AS category_name,
            c.icon,
            c.accent_color,
            COUNT(DISTINCT ques.id) AS question_count,
            COUNT(DISTINCT a.id) AS attempts_count,
            COALESCE(MAX(a.percentage), 0) AS best_percentage
        FROM quizzes q
        INNER JOIN categories c ON c.id = q.category_id
        LEFT JOIN questions ques
            ON ques.category_id = q.category_id
           AND (q.difficulty = 'all' OR ques.difficulty = q.difficulty)
        LEFT JOIN quiz_attempts a ON a.category_id = q.category_id
        WHERE {$whereSql}
        GROUP BY
            q.id, q.title, q.description, q.difficulty, q.level, q.tags, q.created_at,
            c.id, c.slug, c.name, c.icon, c.accent_color
        ORDER BY {$orderBy}
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $quizzes = $stmt->fetchAll();
} catch (PDOException $e) {
    $quizzes = [];
    $queryError = true;
}

$difficultyLabels = [
    'all' => 'Mixed',
    'easy' => 'Easy',
    'medium' => 'Medium',
    'hard' => 'Hard',
];
$levelLabels = [
    'all' => 'All Levels',
    'beginner' => 'Beginner',
    'intermediate' => 'Intermediate',
    'advanced' => 'Advanced',
    'mixed' => 'Mixed',
];
$sortLabels = [
    'default' => 'Recommended',
    'recent' => 'Recently Added',
    'popular' => 'Most Popular',
    'hardest' => 'Hardest First',
];
?>

<section class="section">
    <div class="container">
        <div class="section-head">
            <div>
                <h2>Quiz Library</h2>
                <p>Search by title, tag, category, difficulty, or level. Sort by recency, popularity, or difficulty.</p>
            </div>
        </div>

        <form class="filter-bar" method="get" action="browse.php" role="search">
            <input
                type="search"
                name="q"
                class="filter-search"
                value="<?= e($search) ?>"
                placeholder="Search quizzes, tags, or categories..."
                aria-label="Search quizzes"
                autocomplete="off"
            >

            <select name="category" class="filter-select" aria-label="Filter by category">
                <option value="">All Categories</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= e($category['slug']) ?>" <?= $categorySlug === $category['slug'] ? 'selected' : '' ?>>
                        <?= e($category['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="difficulty" class="filter-select" aria-label="Filter by difficulty">
                <?php foreach ($difficultyLabels as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= $difficulty === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>

            <select name="level" class="filter-select" aria-label="Filter by level">
                <?php foreach ($levelLabels as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= $level === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>

            <input
                type="text"
                name="tag"
                class="filter-select"
                value="<?= e($tag) ?>"
                list="tagOptions"
                placeholder="Tag (e.g. html)"
                aria-label="Filter by tag"
            >
            <datalist id="tagOptions">
                <?php foreach ($tags as $tagOption): ?>
                    <option value="<?= e($tagOption) ?>"></option>
                <?php endforeach; ?>
            </datalist>

            <select name="sort" class="filter-select" aria-label="Sort quizzes">
                <?php foreach ($sortLabels as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= $sort === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>

            <button type="submit" class="btn btn-primary">Apply Filters</button>
            <a href="browse.php" class="btn btn-ghost">Reset</a>
        </form>

        <div class="quiz-library-head">
            <p class="quiz-result-count">
                <?php if (isset($queryError)): ?>
                    Could not load quizzes. Please try again.
                <?php else: ?>
                    <?= count($quizzes) ?> quiz<?= count($quizzes) === 1 ? '' : 'zes' ?> found
                <?php endif; ?>
            </p>
            <span class="text-muted"><?= e($search !== '' ? "“{$search}”" : 'All active quizzes') ?></span>
        </div>

        <?php if (isset($queryError)): ?>
            <div class="quiz-empty">
                <h3>Unable to load the quiz library</h3>
                <p>Please refresh the page or try again shortly.</p>
            </div>
        <?php elseif (empty($quizzes)): ?>
            <div class="quiz-empty">
                <h3>No quizzes match those filters</h3>
                <p>Try clearing a filter or searching for a broader term.</p>
                <a href="browse.php" class="btn btn-primary btn-sm">Reset filters</a>
            </div>
        <?php else: ?>
            <div class="quiz-grid">
                <?php foreach ($quizzes as $quiz): ?>
                    <?php
                        $accent = preg_match('/^#[0-9a-fA-F]{6}$/', (string)$quiz['accent_color'])
                            ? $quiz['accent_color']
                            : '#6366f1';
                        $tags = array_values(array_filter(array_map(
                            function ($rawTag) {
                                $clean = strtolower(trim($rawTag));
                                return $clean === '' ? '' : ($clean === 'all' ? 'mixed' : $clean);
                            },
                            explode(',', (string)$quiz['tags'])
                        )));
                    ?>
                    <article class="quiz-card" style="--quiz-accent: <?= e($accent) ?>;">
                        <div class="quiz-top">
                            <span class="quiz-icon" aria-hidden="true"><?= e($quiz['icon']) ?></span>
                            <span class="diff-pill diff-<?= e($quiz['difficulty']) ?>">
                                <?= e($difficultyLabels[$quiz['difficulty']] ?? ucfirst($quiz['difficulty'])) ?>
                            </span>
                        </div>
                        <h3><?= e($quiz['title']) ?></h3>
                        <p class="text-muted"><?= e($quiz['description']) ?></p>

                        <div class="quiz-badges">
                            <span class="pill"><?= e($levelLabels[$quiz['level']] ?? ucfirst($quiz['level'])) ?> Level</span>
                            <?php foreach (array_slice($tags, 0, 3) as $tag): ?>
                                <span class="tag">#<?= e($tag) ?></span>
                            <?php endforeach; ?>
                        </div>

                        <div class="quiz-stats">
                            <span><?= (int)$quiz['question_count'] ?> questions</span>
                            <span><?= (int)$quiz['attempts_count'] ?> attempts</span>
                            <?php if ((int)$quiz['attempts_count'] > 0): ?>
                                <span>Best <?= (int)round((float)$quiz['best_percentage']) ?>%</span>
                            <?php endif; ?>
                        </div>

                        <a
                            class="btn btn-primary btn-sm"
                            href="quiz.php?category=<?= e(rawurlencode((string)$quiz['category_slug'])) ?>&amp;difficulty=<?= e(rawurlencode((string)$quiz['difficulty'])) ?>"
                        >
                            Start quiz
                        </a>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>