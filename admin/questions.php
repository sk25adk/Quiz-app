<?php
require_once __DIR__ . '/../config/auth.php';
requireAdminPage('../login.php', '../dashboard.php');

$basePath = '../';
$pageTitle = 'Question Bank — QuizVerse Admin';
$activePage = 'admin';
$pageScripts = ['../assets/js/admin-confirm.js', '../assets/js/admin-questions.js?v=8'];
require_once __DIR__ . '/../includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="dash-welcome">
            <div>
                <span class="pill pill-admin">Admin Console</span>
                <h1>Question Bank</h1>
                <p>Create, edit, search, filter, import, and export questions across every quiz category.</p>
            </div>
            <div class="admin-actions">
                <button type="button" class="btn btn-secondary btn-sm" id="importBtn">Bulk Import</button>
                <button type="button" class="btn btn-primary btn-sm" id="newQuestionBtn">+ Add Question</button>
            </div>
        </div>

        <nav class="admin-tabs" aria-label="Admin sections">
            <a href="index.php">Overview</a>
            <a href="categories.php">Categories</a>
            <a href="questions.php" class="active">Questions</a>
            <a href="users.php">Users</a>
            <a href="analytics.php">Analytics</a>
            <a href="reports.php">Question Reports</a>
            <a href="audit.php">Audit</a>
            <a href="exports.php">Exports</a>
            <a href="settings.php">Settings</a>
        </nav>

        <div id="qAlert" class="alert hidden" role="alert"></div>

        <!-- Filter & Export Toolbar -->
        <div class="filter-toolbar">
            <div class="filter-group">
                <input type="search" id="searchInput" class="select-control" placeholder="Search question, option, or explanation…">
                <select id="filterCategory" class="select-control">
                    <option value="0">All Categories</option>
                </select>
                <select id="filterDifficulty" class="select-control">
                    <option value="all">All Difficulties</option>
                    <option value="easy">Easy</option>
                    <option value="medium">Medium</option>
                    <option value="hard">Hard</option>
                </select>
            </div>
            <div class="export-group">
                <span class="toolbar-count" id="questionCountLabel">0 questions</span>
                <a href="../api/admin/questions.php?export=csv" class="btn btn-ghost btn-sm" id="exportCsvBtn">Export CSV</a>
                <a href="../api/admin/questions.php?export=json" class="btn btn-ghost btn-sm" id="exportJsonBtn">Export JSON</a>
            </div>
        </div>

        <div class="bulk-bar">
            <label for="bulkAction">Bulk actions</label>
            <select id="bulkAction" class="select-control">
                <option value="delete">Delete selected</option>
                <option value="duplicate">Duplicate selected</option>
            </select>
            <button type="button" class="btn btn-danger btn-sm" id="bulkBtn">Apply</button>
            <span class="table-sub" id="bulkSelected">0 selected</span>
        </div>

        <div class="table-card">
            <table class="data-table">
                <thead>
                    <tr>
                        <th><input type="checkbox" id="pickAll" aria-label="Select all questions on this page"></th>
                        <th>Question</th>
                        <th>Category</th>
                        <th>Difficulty</th>
                        <th>Answer</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="adminQuestionsBody">
                    <tr><td colspan="6" class="table-empty">Loading questions…</td></tr>
                </tbody>
            </table>
        </div>

        <div id="questionsPagination" class="pagination"></div>
    </div>
</section>

<!-- Add / Edit Question Modal -->
<div class="modal-backdrop hidden" id="questionModal" role="dialog" aria-modal="true" aria-labelledby="qModalTitle">
    <div class="modal-card modal-card-lg">
        <div class="modal-header">
            <h2 id="qModalTitle">Add Question</h2>
            <button type="button" class="modal-close" id="closeQModalBtn" aria-label="Close modal">&times;</button>
        </div>

        <div id="qModalAlert" class="alert alert-error hidden" role="alert"></div>

        <form id="questionForm" class="auth-form" novalidate>
            <input type="hidden" id="qId" value="">

            <div class="form-row-3">
                <div class="form-group">
                    <label for="qCategory">Category</label>
                    <select id="qCategory" class="select-control" required></select>
                </div>
                <div class="form-group">
                    <label for="qDifficulty">Difficulty</label>
                    <select id="qDifficulty" class="select-control" required>
                        <option value="easy">Easy</option>
                        <option value="medium">Medium</option>
                        <option value="hard">Hard</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="qType">Question Type</label>
                    <select id="qType" class="select-control" required>
                        <option value="mcq">Single Choice (A–D)</option>
                        <option value="multi">Multi-Select</option>
                        <option value="true_false">True / False</option>
                        <option value="short_answer">Fill-in / Short Answer</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="qText">Question Text</label>
                <textarea id="qText" class="textarea-control" rows="2" placeholder="Enter the quiz question…" required></textarea>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label for="qCodeLang">Code Language <span class="table-sub">(optional)</span></label>
                    <select id="qCodeLang" class="select-control">
                        <option value="javascript">JavaScript</option>
                        <option value="html">HTML</option>
                        <option value="css">CSS</option>
                        <option value="php">PHP</option>
                        <option value="sql">SQL</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="qMediaType">Media Attachment <span class="table-sub">(optional)</span></label>
                    <select id="qMediaType" class="select-control">
                        <option value="none">None</option>
                        <option value="image">Image URL (PNG/JPG/GIF/WebP)</option>
                        <option value="video">Video URL (MP4/WebM)</option>
                        <option value="audio">Audio URL (MP3/WAV/OGG)</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="qCodeSnippet">Code Snippet <span class="table-sub">(optional, syntax highlighted)</span></label>
                <textarea id="qCodeSnippet" class="textarea-control mono-area" rows="3" placeholder="Paste code snippet here…"></textarea>
            </div>

            <div class="form-group">
                <label for="qMathLatex">Math (LaTeX) <span class="table-sub">(optional, e.g. fractions or x^2 + y^2)</span></label>
                <textarea id="qMathLatex" class="textarea-control mono-area" rows="2" placeholder="Paste LaTeX math…"></textarea>
            </div>

            <div class="form-group hidden" id="qMediaUrlGroup">
                <label for="qMediaUrl">Image / Video / Audio URL</label>
                <input type="text" id="qMediaUrl" placeholder="https://example.com/diagram.png or assets/media/demo.mp3" maxlength="500">
                <span class="table-sub">Use a direct file URL with a supported extension.</span>
            </div>

            <div class="form-group">
                <label for="qMediaAlt">Media alt text / fallback <span class="table-sub">(optional)</span></label>
                <input type="text" id="qMediaAlt" maxlength="255" placeholder="Describes the image, audio, video, or math">
            </div>

            <div id="qOptionsBlock" class="form-row-2">
                <div class="form-group">
                    <label for="qOptA">Option A</label>
                    <input type="text" id="qOptA" placeholder="Answer choice A" maxlength="255">
                </div>
                <div class="form-group">
                    <label for="qOptB">Option B</label>
                    <input type="text" id="qOptB" placeholder="Answer choice B" maxlength="255">
                </div>
                <div class="form-group">
                    <label for="qOptC">Option C</label>
                    <input type="text" id="qOptC" placeholder="Answer choice C" maxlength="255">
                </div>
                <div class="form-group">
                    <label for="qOptD">Option D</label>
                    <input type="text" id="qOptD" placeholder="Answer choice D" maxlength="255">
                </div>
            </div>

            <div class="form-group" id="qCorrectMcqGroup">
                <label for="qCorrect">Correct Answer</label>
                <select id="qCorrect" class="select-control">
                    <option value="A">Option A</option>
                    <option value="B">Option B</option>
                    <option value="C">Option C</option>
                    <option value="D">Option D</option>
                </select>
            </div>

            <div class="form-group hidden" id="qCorrectMultiGroup">
                <label>Correct Answers <span class="table-sub">(check all that apply)</span></label>
                <div class="cat-check-grid">
                    <label class="cat-check-chip"><input type="checkbox" name="qMultiCor" value="A"><span>A</span></label>
                    <label class="cat-check-chip"><input type="checkbox" name="qMultiCor" value="B"><span>B</span></label>
                    <label class="cat-check-chip"><input type="checkbox" name="qMultiCor" value="C"><span>C</span></label>
                    <label class="cat-check-chip"><input type="checkbox" name="qMultiCor" value="D"><span>D</span></label>
                </div>
            </div>

            <div class="form-group hidden" id="qCorrectTfGroup">
                <label for="qCorrectTf">Correct Answer</label>
                <select id="qCorrectTf" class="select-control">
                    <option value="TRUE">True</option>
                    <option value="FALSE">False</option>
                </select>
            </div>

            <div class="form-group hidden" id="qCorrectShortGroup">
                <label for="qCorrectShort">Expected Answer <span class="table-sub">(separate alternates with | e.g. object|"object")</span></label>
                <input type="text" id="qCorrectShort" class="mono-input" placeholder='e.g. object|"object"' maxlength="255">
            </div>

            <div class="form-group">
                <label for="qExplanation">Explanation <span class="table-sub">(optional, shown in review)</span></label>
                <textarea id="qExplanation" class="textarea-control" rows="2" maxlength="400" placeholder="Briefly explain why the answer is correct…"></textarea>
            </div>

            <div class="modal-actions">
                <button type="button" class="btn btn-ghost" id="cancelQModalBtn">Cancel</button>
                <button type="submit" class="btn btn-primary" id="saveQuestionBtn">Save Question</button>
            </div>
        </form>
    </div>
</div>

<!-- Bulk Import Modal -->
<div class="modal-backdrop hidden" id="importModal" role="dialog" aria-modal="true" aria-labelledby="importModalTitle">
    <div class="modal-card modal-card-lg">
        <div class="modal-header">
            <h2 id="importModalTitle">Bulk Import Questions (CSV or JSON)</h2>
            <button type="button" class="modal-close" id="closeImportModalBtn" aria-label="Close modal">&times;</button>
        </div>

        <div id="importAlert" class="alert hidden" role="alert"></div>

        <form id="importForm" class="auth-form" novalidate>
            <div class="form-row-2">
                <div class="form-group">
                    <label for="importFormat">Format</label>
                    <select id="importFormat" class="select-control">
                        <option value="csv">CSV</option>
                        <option value="json">JSON</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="importFile">Upload File (.csv / .json)</label>
                    <input type="file" id="importFile" accept=".csv,.json,text/csv,application/json">
                </div>
            </div>

            <div class="form-group">
                <label for="importContent">Or Paste Content Directly</label>
                <textarea id="importContent" class="textarea-control mono-area" rows="7" placeholder="category_slug,difficulty,question_text,option_a,option_b,option_c,option_d,correct_option,explanation"></textarea>
            </div>

            <div class="import-hint">
                <strong>Required columns/keys:</strong>
                <code>category_slug</code>, <code>difficulty</code>, <code>question_text</code>,
                <code>option_a</code>, <code>option_b</code>, <code>option_c</code>, <code>option_d</code>,
                <code>correct_option</code> (A–D), <code>explanation</code> (optional).
                Tip: Export existing questions to get a ready-to-edit template.
            </div>

            <div class="modal-actions">
                <button type="button" class="btn btn-ghost" id="cancelImportModalBtn">Close</button>
                <button type="submit" class="btn btn-primary" id="runImportBtn">Import Questions</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
