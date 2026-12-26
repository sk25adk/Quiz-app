<?php
require_once __DIR__ . '/config/auth.php';
requireLoginPage();
$user = getCurrentUser();
$pageTitle = 'Profile — QuizVerse';
$activePage = 'profile';
$pageScripts = ['assets/js/profile.js?v=9'];
require_once __DIR__ . '/includes/header.php';
?>
<section class="section">
  <div class="container">
    <div class="dash-welcome">
      <div>
        <span class="pill" data-i18n="profile.title">Player Profile</span>
        <h1><?= e($user['username']) ?></h1>
        <p data-i18n="profile.subtitle">Manage your profile, track mastery, and review missed questions.</p>
      </div>
    </div>

    <div class="profile-grid">
      <div class="profile-card">
        <h2>Profile</h2>
        <div class="avatar-preview" id="avatarPreview"></div>
        <label>Avatar URL<input type="url" id="avatarUrl" class="input-control" placeholder="https://..." autocomplete="off" aria-describedby="err-avatarUrl"><div class="field-error hidden" id="err-avatarUrl" role="alert"></div></label>
        <label>Display name<input type="text" id="displayName" class="input-control" autocomplete="name" aria-describedby="err-displayName"><div class="field-error hidden" id="err-displayName" role="alert"></div></label>
        <label>Bio<textarea id="bio" class="input-control" rows="3" maxlength="300" autocomplete="off" aria-describedby="err-bio"></textarea><div class="field-error hidden" id="err-bio" role="alert"></div></label>
        <label>Favorite category<select id="favoriteCategory" class="select-control" autocomplete="off" aria-describedby="err-favoriteCategory"></select><div class="field-error hidden" id="err-favoriteCategory" role="alert"></div></label>
        <button class="btn btn-primary" id="saveProfile" data-i18n="profile.save_profile">Save Profile</button>
      </div>

      <div class="profile-card">
        <h2 data-i18n="profile.change_password">Change Password</h2>
        <label><span data-i18n="profile.current_password">Current password</span><input type="password" id="currentPassword" class="input-control" autocomplete="current-password" aria-describedby="err-currentPassword"><div class="field-error hidden" id="err-currentPassword" role="alert"></div></label>
        <label><span data-i18n="profile.new_password">New password</span><input type="password" id="newPassword" class="input-control" autocomplete="new-password" aria-describedby="err-newPassword"><div class="field-error hidden" id="err-newPassword" role="alert"></div></label>
        <button class="btn btn-primary" id="changePassword" data-i18n="profile.update_password">Update Password</button>
      </div>

      <div class="profile-card">
        <h2 data-i18n="profile.data_privacy">Data &amp; Privacy</h2>
        <p class="text-muted">Download a copy of your data or delete your account and all associated data.</p>
        <div style="display:flex;gap:0.6rem;flex-wrap:wrap;margin:0.75rem 0;">
          <button type="button" class="btn btn-secondary" id="exportJsonBtn" data-i18n="profile.export_json">Export JSON</button>
          <button type="button" class="btn btn-secondary" id="exportCsvBtn" data-i18n="profile.export_csv">Export CSV</button>
        </div>
        <button type="button" class="btn btn-danger" id="deleteAccountBtn" data-i18n="profile.delete_account">Delete my account</button>
      </div>
    </div>

    <div id="deleteAccountModal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="deleteAccountTitle">
      <div class="modal-card">
        <div class="modal-header"><h3 id="deleteAccountTitle" data-i18n="profile.delete_title">Delete your account?</h3></div>
        <div style="padding:1rem 1.25rem;">
          <p class="text-muted" data-i18n="profile.delete_text">This permanently deletes your account and all associated data, including quiz attempts, scores, bookmarks, badges, and challenge/contest activity. This cannot be undone.</p>
          <label for="deletePassword" data-i18n="profile.delete_password_label">Current password</label>
          <input type="password" id="deletePassword" class="input-control" autocomplete="current-password" aria-describedby="err-deletePassword">
          <div class="field-error hidden" id="err-deletePassword" role="alert"></div>
          <div style="margin-top:0.75rem;">
            <label for="deleteConfirm" data-i18n="profile.delete_confirm_label">Type DELETE to confirm</label>
            <input type="text" id="deleteConfirm" class="input-control" placeholder="DELETE" autocomplete="off" aria-describedby="err-deleteConfirm">
            <div class="field-error hidden" id="err-deleteConfirm" role="alert"></div>
          </div>
          <div id="deleteAccountAlert" class="alert alert-error hidden" role="alert" style="margin-top:0.75rem;"></div>
        </div>
        <div class="modal-actions">
          <button type="button" class="btn btn-ghost" id="deleteAccountCancel" data-i18n="profile.cancel">Cancel</button>
          <button type="button" class="btn btn-danger" id="deleteAccountConfirm" data-i18n="profile.delete_confirm">Delete my account</button>
        </div>
      </div>
    </div>

    <div class="section-head" style="margin-top:2rem;"><h2>Category Mastery</h2></div>
    <div id="masteryBars" class="mastery-grid"></div>

    <div class="section-head" style="margin-top:2rem;"><h2>Score Trend</h2></div>
    <canvas id="trendChart" height="120"></canvas>

    <div class="section-head" style="margin-top:2rem;"><h2 id="bookmarksTitle">Bookmarked Questions</h2></div>
    <div id="bookmarks" class="bookmark-list"></div>
  </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
