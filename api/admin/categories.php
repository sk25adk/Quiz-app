<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/db.php';

requireAdminApi();

function slugify($text) {
    $slug = strtolower(trim((string)$text));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
    $slug = trim($slug, '-');
    return substr($slug, 0, 40);
}

function validateCategoryPayload($input) {
    $name        = isset($input['name']) ? trim((string)$input['name']) : '';
    $slugRaw     = isset($input['slug']) ? trim((string)$input['slug']) : '';
    $description = isset($input['description']) ? trim((string)$input['description']) : '';
    $icon        = isset($input['icon']) ? trim((string)$input['icon']) : '';
    $accentColor = isset($input['accent_color']) ? trim((string)$input['accent_color']) : '#6366f1';
    $timeLimit   = isset($input['time_limit_seconds']) ? (int)$input['time_limit_seconds'] : 300;
    $sortOrder   = isset($input['sort_order']) ? max(0, (int)$input['sort_order']) : 0;
    $isActive    = isset($input['is_active']) ? ((int)$input['is_active'] ? 1 : 0) : 1;

    if ($name === '' || strlen($name) > 60) {
        return ['error' => 'Category name is required (max 60 characters).'];
    }

    $slug = $slugRaw !== '' ? slugify($slugRaw) : slugify($name);
    if ($slug === '' || !preg_match('/^[a-z0-9-]+$/', $slug)) {
        return ['error' => 'Slug must contain only lowercase letters, numbers, and hyphens.'];
    }

    if ($description === '' || strlen($description) > 200) {
        return ['error' => 'Description is required (max 200 characters).'];
    }

    if ($icon === '' || strlen($icon) > 20) {
        return ['error' => 'Icon text is required (max 20 characters, e.g. </> or JS).'];
    }

    if (!preg_match('/^#[0-9a-fA-F]{6}$/', $accentColor)) {
        return ['error' => 'Accent color must be a valid hex code like #6366f1.'];
    }

    if ($timeLimit < 30 || $timeLimit > 3600) {
        return ['error' => 'Time limit must be between 30 and 3600 seconds.'];
    }

    return [
        'data' => [
            'name'               => $name,
            'slug'               => $slug,
            'description'        => $description,
            'icon'               => $icon,
            'accent_color'       => strtolower($accentColor),
            'time_limit_seconds' => $timeLimit,
            'sort_order'         => $sortOrder,
            'is_active'          => $isActive,
        ],
    ];
}

try {
    $pdo = getDB();

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $stmt = $pdo->query('
            SELECT
                c.id,
                c.slug,
                c.name,
                c.description,
                c.icon,
                c.accent_color,
                c.time_limit_seconds,
                c.sort_order,
                c.is_active,
                COUNT(DISTINCT q.id) AS question_count,
                COUNT(DISTINCT a.id) AS attempts_count
            FROM categories c
            LEFT JOIN questions q ON q.category_id = c.id
            LEFT JOIN quiz_attempts a ON a.category_id = c.id
            GROUP BY c.id
            ORDER BY c.sort_order ASC, c.name ASC
        ');

        $categories = [];
        foreach ($stmt->fetchAll() as $row) {
            $categories[] = [
                'id'                 => (int)$row['id'],
                'slug'               => (string)$row['slug'],
                'name'               => (string)$row['name'],
                'description'        => (string)$row['description'],
                'icon'               => (string)$row['icon'],
                'accent_color'       => (string)$row['accent_color'],
                'time_limit_seconds' => (int)$row['time_limit_seconds'],
                'sort_order'         => (int)$row['sort_order'],
                'is_active'          => (int)$row['is_active'] === 1,
                'question_count'     => (int)$row['question_count'],
                'attempts_count'     => (int)$row['attempts_count'],
            ];
        }

        jsonResponse(['success' => true, 'categories' => $categories]);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(['success' => false, 'error' => 'Method not allowed.'], 405);
    }

    $input = getJsonInput();
    $csrf  = isset($input['csrf_token']) ? $input['csrf_token'] : null;
    if (!verifyCsrfToken($csrf)) {
        jsonResponse(['success' => false, 'error' => 'Invalid security token. Please refresh and try again.'], 403);
    }

    $action = isset($input['action']) ? trim(strtolower((string)$input['action'])) : '';

    if ($action === 'create') {
        $validated = validateCategoryPayload($input);
        if (isset($validated['error'])) {
            jsonResponse(['success' => false, 'error' => $validated['error']], 400);
        }
        $d = $validated['data'];

        $dup = $pdo->prepare('SELECT id FROM categories WHERE slug = :slug LIMIT 1');
        $dup->execute([':slug' => $d['slug']]);
        if ($dup->fetch()) {
            jsonResponse(['success' => false, 'error' => 'A category with that slug already exists.'], 409);
        }

        $stmt = $pdo->prepare('
            INSERT INTO categories (slug, name, description, icon, accent_color, time_limit_seconds, sort_order, is_active)
            VALUES (:slug, :name, :description, :icon, :accent_color, :time_limit_seconds, :sort_order, :is_active)
        ');
        $stmt->execute([
            ':slug'               => $d['slug'],
            ':name'               => $d['name'],
            ':description'        => $d['description'],
            ':icon'               => $d['icon'],
            ':accent_color'       => $d['accent_color'],
            ':time_limit_seconds' => $d['time_limit_seconds'],
            ':sort_order'         => $d['sort_order'],
            ':is_active'          => $d['is_active'],
        ]);

        jsonResponse(['success' => true, 'id' => (int)$pdo->lastInsertId()], 201);
    }

    if ($action === 'update') {
        $id = isset($input['id']) ? (int)$input['id'] : 0;
        if ($id <= 0) {
            jsonResponse(['success' => false, 'error' => 'Invalid category ID.'], 400);
        }

        $validated = validateCategoryPayload($input);
        if (isset($validated['error'])) {
            jsonResponse(['success' => false, 'error' => $validated['error']], 400);
        }
        $d = $validated['data'];

        $dup = $pdo->prepare('SELECT id FROM categories WHERE slug = :slug AND id <> :id LIMIT 1');
        $dup->execute([':slug' => $d['slug'], ':id' => $id]);
        if ($dup->fetch()) {
            jsonResponse(['success' => false, 'error' => 'Another category already uses that slug.'], 409);
        }

        $stmt = $pdo->prepare('
            UPDATE categories
            SET slug = :slug,
                name = :name,
                description = :description,
                icon = :icon,
                accent_color = :accent_color,
                time_limit_seconds = :time_limit_seconds,
                sort_order = :sort_order,
                is_active = :is_active
            WHERE id = :id
        ');
        $stmt->execute([
            ':slug'               => $d['slug'],
            ':name'               => $d['name'],
            ':description'        => $d['description'],
            ':icon'               => $d['icon'],
            ':accent_color'       => $d['accent_color'],
            ':time_limit_seconds' => $d['time_limit_seconds'],
            ':sort_order'         => $d['sort_order'],
            ':is_active'          => $d['is_active'],
            ':id'                 => $id,
        ]);

        jsonResponse(['success' => true]);
    }

    if ($action === 'toggle') {
        $id = isset($input['id']) ? (int)$input['id'] : 0;
        if ($id <= 0) {
            jsonResponse(['success' => false, 'error' => 'Invalid category ID.'], 400);
        }

        $stmt = $pdo->prepare('SELECT is_active FROM categories WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        if (!$row) {
            jsonResponse(['success' => false, 'error' => 'Category not found.'], 404);
        }

        $newState = ((int)$row['is_active'] === 1) ? 0 : 1;
        $upd = $pdo->prepare('UPDATE categories SET is_active = :active WHERE id = :id');
        $upd->execute([':active' => $newState, ':id' => $id]);

        jsonResponse(['success' => true, 'is_active' => $newState === 1]);
    }

    if ($action === 'delete') {
        $id = isset($input['id']) ? (int)$input['id'] : 0;
        if ($id <= 0) {
            jsonResponse(['success' => false, 'error' => 'Invalid category ID.'], 400);
        }

        $del = $pdo->prepare('DELETE FROM categories WHERE id = :id');
        $del->execute([':id' => $id]);

        if ($del->rowCount() === 0) {
            jsonResponse(['success' => false, 'error' => 'Category not found.'], 404);
        }

        jsonResponse(['success' => true]);
    }

    jsonResponse(['success' => false, 'error' => 'Unknown action.'], 400);
} catch (PDOException $e) {
    jsonResponse(['success' => false, 'error' => 'Database error while managing categories.'], 500);
}
