<?php
require_once __DIR__ . '/../config/auth.php';
requireAdminPage('../login.php', '../dashboard.php');

$basePath = '../';
$pageTitle = 'Manage Categories — QuizVerse Admin';
$activePage = 'admin';
$pageScripts = ['../assets/js/admin-confirm.js', '../assets/js/admin-categories.js'];
require_once __DIR__ . '/../includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="dash-welcome">
            <div>
                <span class="pill pill-admin">Admin Console</span>
                <h1>Category Management</h1>
                <p>Add, edit, reorder, enable/disable, or delete quiz categories without losing history when disabled.</p>
            </div>
            <div class="admin-actions">
                <a href="../dashboard.php" class="btn btn-ghost btn-sm">Player View</a>
                <button type="button" class="btn btn-primary btn-sm" id="newCategoryBtn">+ Add Category</button>
            </div>
        </div>

        <nav class="admin-tabs" aria-label="Admin sections">
            <a href="index.php">Overview</a>
            <a href="categories.php" class="active">Categories</a>
            <a href="questions.php">Questions</a>
            <a href="users.php">Users</a>
            <a href="analytics.php">Analytics</a>
            <a href="reports.php">Question Reports</a>
            <a href="audit.php">Audit</a>
            <a href="exports.php">Exports</a>
            <a href="settings.php">Settings</a>
        </nav>

        <div id="catAlert" class="alert hidden" role="alert"></div>

        <div class="table-card">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Category</th>
                        <th>Slug</th>
                        <th>Questions</th>
                        <th>Attempts</th>
                        <th>Timer</th>
                        <th>Order</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="adminCategoriesBody">
                    <tr><td colspan="8" class="table-empty">Loading categories…</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</section>

<!-- Add / Edit Category Modal -->
<div class="modal-backdrop hidden" id="categoryModal" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
    <div class="modal-card">
        <div class="modal-header">
            <h2 id="modalTitle">Add Category</h2>
            <button type="button" class="modal-close" id="closeModalBtn" aria-label="Close modal">&times;</button>
        </div>

        <div id="modalAlert" class="alert alert-error hidden" role="alert"></div>

        <form id="categoryForm" class="auth-form" novalidate>
            <input type="hidden" id="catId" value="">

            <div class="form-row-2">
                <div class="form-group">
                    <label for="catName">Name</label>
                    <input type="text" id="catName" placeholder="e.g. TypeScript" maxlength="60" required>
                </div>
                <div class="form-group">
                    <label for="catSlug">Slug</label>
                    <input type="text" id="catSlug" placeholder="e.g. typescript" maxlength="40" required>
                </div>
            </div>

            <div class="form-group">
                <label for="catDescription">Description</label>
                <input type="text" id="catDescription" placeholder="Short summary shown on quiz cards" maxlength="200" required>
            </div>

            <div class="form-row-3">
                <div class="form-group">
                    <label for="catIcon">Icon Text</label>
                    <input type="text" id="catIcon" placeholder="TS" maxlength="20" required>
                </div>
                <div class="form-group">
                    <label for="catColor">Accent Color</label>
                    <div class="color-input-wrap">
                        <input type="color" id="catColorPicker" value="#6366f1" aria-label="Pick accent color">
                        <input type="text" id="catColor" value="#6366f1" maxlength="7" required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="catTimeLimit">Time Limit (sec)</label>
                    <input type="number" id="catTimeLimit" value="300" min="30" max="3600" required>
                </div>
            </div>

            <div class="form-row-2" style="align-items: center;">
                <div class="form-group">
                    <label for="catSortOrder">Sort Order</label>
                    <input type="number" id="catSortOrder" value="0" min="0" required>
                </div>
                <label class="checkbox-row">
                    <input type="checkbox" id="catIsActive" checked>
                    <span>Enabled (visible to players)</span>
                </label>
            </div>

            <div class="modal-preview">
                <span class="cat-icon" id="previewIcon" style="color:#6366f1;">TS</span>
                <div>
                    <strong id="previewName">Category Preview</strong>
                    <span class="table-sub" id="previewDesc" style="display:block;">How the badge will appear on cards.</span>
                </div>
            </div>

            <div class="modal-actions">
                <button type="button" class="btn btn-ghost" id="cancelModalBtn">Cancel</button>
                <button type="submit" class="btn btn-primary" id="saveCategoryBtn">Save Category</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
