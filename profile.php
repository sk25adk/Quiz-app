<?php
require_once __DIR__ . '/config/auth.php';
requireLoginPage();
$user = getCurrentUser();
$pageTitle = 'Profile — QuizVerse';
$activePage = 'profile';
$pageScripts = ['assets/js/profile.js?v=6'];
require_once __DIR__ . '/includes/header.php';
?>
<section class="section">
  <div class="container">
    <div class="dash-welcome">
      <div>
        <span class="pill">Player Profile</span>
        <h1><?= e($user['username']) ?></h1>
        <p>Manage your profile, track mastery, and review missed questions.</p>
      </div>
    </div>

    <div class="profile-grid">
      <div class="profile-card">
        <h2>Profile</h2>
        <div class="avatar-preview" id="avatarPreview"></div>
        <label>Avatar URL<input type="url" id="avatarUrl" class="input-control" placeholder="https://..."><div class="field-error hidden" id="err-avatarUrl" role="alert"></div></label>
        <label>Display name<input type="text" id="displayName" class="input-control"><div class="field-error hidden" id="err-displayName" role="alert"></div></label>
        <label>Bio<textarea id="bio" class="input-control" rows="3"></textarea><div class="field-error hidden" id="err-bio" role="alert"></div></label>
        <label>Favorite category<select id="favoriteCategory" class="select-control"></select><div class="field-error hidden" id="err-favoriteCategory" role="alert"></div></label>
        <button class="btn btn-primary" id="saveProfile">Save Profile</button>
      </div>

      <div class="profile-card">
        <h2>Change Password</h2>
        <label>Current password<input type="password" id="currentPassword" class="input-control"></label>
        <label>New password<input type="password" id="newPassword" class="input-control"></label>
        <button class="btn btn-primary" id="changePassword">Update Password</button>
      </div>
    </div>

    <div class="section-head" style="margin-top:2rem;"><h2>Category Mastery</h2></div>
    <div id="masteryBars" class="mastery-grid"></div>

    <div class="section-head" style="margin-top:2rem;"><h2>Score Trend</h2></div>
    <canvas id="trendChart" height="120"></canvas>

    <div class="section-head" style="margin-top:2rem;"><h2>Bookmarked Questions</h2></div>
    <div id="bookmarks" class="bookmark-list"></div>
  </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
