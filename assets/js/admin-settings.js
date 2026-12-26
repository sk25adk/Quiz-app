(function () {
    var alertBox = document.getElementById('settingsAlert');
    var form = document.getElementById('settingsForm');
    var saveBtn = document.getElementById('saveSettingsBtn');

    var inpCount = document.getElementById('defaultQuestionCount');
    var inpTime = document.getElementById('defaultTimeLimit');
    var inpRegOpen = document.getElementById('registrationOpen');
    var inpLbVisible = document.getElementById('leaderboardVisible');

    var inpAnnEnabled = document.getElementById('announcementEnabled');
    var inpAnnType = document.getElementById('announcementType');
    var inpAnnText = document.getElementById('announcementText');
    var bannerPreview = document.getElementById('bannerPreview');
    var maintStatus = document.getElementById('maintenanceStatus');
    var maintBtn = document.getElementById('toggleMaintenanceBtn');
    var maintOn = false;

    function showAlert(msg, type) {
        if (window.showToast) { window.showToast(msg, type); return; }
        alertBox.textContent = msg;
        alertBox.className = 'alert ' + (type === 'success' ? 'alert-success' : 'alert-error');
    }

    function hideAlert() {
        alertBox.className = 'alert hidden';
        alertBox.textContent = '';
    }

    function updatePreview() {
        var type = inpAnnType.value || 'info';
        bannerPreview.className = 'site-banner banner-' + type;
        bannerPreview.textContent = inpAnnText.value.trim() || 'Your announcement message will appear here.';
        bannerPreview.style.opacity = inpAnnEnabled.checked ? '1' : '0.45';
    }

    function loadSettings() {
        QuizAPI.get('../api/admin/settings.php')
            .then(function (res) {
                var s = res.settings || {};
                inpCount.value = s.default_question_count != null ? s.default_question_count : 10;
                inpTime.value = s.default_time_limit_seconds != null ? s.default_time_limit_seconds : 300;
                inpRegOpen.checked = s.registration_open !== false;
                inpLbVisible.checked = s.leaderboard_visible !== false;
                inpAnnEnabled.checked = !!s.announcement_enabled;
                inpAnnType.value = s.announcement_type || 'info';
                inpAnnText.value = s.announcement_text || '';
                updatePreview();
                maintOn = !!(s.maintenance_mode);
                renderMaintenance();
            })
            .catch(function (err) {
                showAlert(err.message, 'error');
            });
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        hideAlert();

        saveBtn.disabled = true;
        saveBtn.textContent = 'Saving…';

        var payload = {
            default_question_count: parseInt(inpCount.value, 10) || 10,
            default_time_limit_seconds: parseInt(inpTime.value, 10) || 300,
            registration_open: inpRegOpen.checked ? 1 : 0,
            leaderboard_visible: inpLbVisible.checked ? 1 : 0,
            announcement_enabled: inpAnnEnabled.checked ? 1 : 0,
            announcement_type: inpAnnType.value,
            announcement_text: inpAnnText.value.trim(),
        };

        QuizAPI.post('../api/admin/settings.php', payload)
            .then(function () {
                showAlert('App settings saved successfully!', 'success');
                updatePreview();
            })
            .catch(function (err) {
                showAlert(err.message, 'error');
            })
            .finally(function () {
                saveBtn.disabled = false;
                saveBtn.textContent = 'Save Settings';
            });
    });

    inpAnnEnabled.addEventListener('change', updatePreview);
    inpAnnType.addEventListener('change', updatePreview);
    inpAnnText.addEventListener('input', updatePreview);

    function renderMaintenance() {
        if (!maintStatus) return;
        maintStatus.textContent = maintOn
            ? 'Maintenance mode is ON. Players see the maintenance page; admins keep access.'
            : 'Maintenance mode is OFF. The site is publicly available.';
        if (maintBtn) {
            maintBtn.textContent = maintOn ? 'Disable Maintenance Mode' : 'Enable Maintenance Mode';
            maintBtn.className = maintOn ? 'btn btn-secondary' : 'btn btn-danger';
        }
    }

    if (maintBtn) {
        maintBtn.addEventListener('click', function () {
            maintBtn.disabled = true;
            QuizAPI.post('../api/admin/maintenance.php', { value: maintOn ? 0 : 1 })
                .then(function (res) {
                    maintOn = !!(res && res.maintenance);
                    renderMaintenance();
                    showAlert(maintOn ? 'Maintenance mode enabled. Players will be redirected.' : 'Maintenance mode disabled.', 'success');
                })
                .catch(function (err) { showAlert(err.message, 'error'); })
                .finally(function () { maintBtn.disabled = false; });
        });
    }

    loadSettings();
})();
