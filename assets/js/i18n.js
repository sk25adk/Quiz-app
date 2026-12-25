(function () {
    var translations = {
        en: {
            "nav.home": "Home",
            "nav.quizzes": "Quizzes",
            "nav.leaderboard": "Leaderboard",
            "nav.profile": "Profile",
            "nav.admin": "Admin",
            "nav.login": "Log In",
            "nav.register": "Create Account",
            "nav.logout": "Log Out",
            "theme.toggle": "Theme",
            "hero.badge": "Interactive Web Dev Quizzes",
            "hero.title": "Master HTML, CSS, JavaScript & PHP",
            "hero.subtitle": "Test your skills with timed quizzes, track your progress, and compete on the leaderboard.",
            "hero.cta": "Start a Quiz",
            "dashboard.ready": "Ready for a quiz, {name}?",
            "dashboard.subtitle": "Choose a category and difficulty below to start a new timed challenge.",
            "profile.title": "Player Profile",
            "profile.subtitle": "Manage your profile, track mastery, and review missed questions.",
            "language.label": "Language"
        },
        ne: {
            "nav.home": "गृहपृष्ठ",
            "nav.quizzes": "प्रश्नसङ्ग्रह",
            "nav.leaderboard": "लिऑर्डबोर्ड",
            "nav.profile": "प्रोफाइल",
            "nav.admin": "प्रशासक",
            "nav.login": "लॉग इन",
            "nav.register": "खाता सिर्जना गर्नुहोस्",
            "nav.logout": "लगआउट",
            "theme.toggle": "थीम",
            "hero.badge": "प्रयोगकारी-मैत्री वेब डेभलपमेन्ट क्विज",
            "hero.title": "HTML, CSS, JavaScript र PHP मा महन्त बन्नुहोस्",
            "hero.subtitle": "समयसीमित क्विजहरूले स्किल परीक्षण गर्नुहोस्, आफ्नो प्रगति ट्र्याक गर्नुहोस् र लिऑर्डबोर्डमा प्रतिस्पर्धा गर्नुहोस्।",
            "hero.cta": "क्विज सुरु गर्नुहोस्",
            "dashboard.ready": "क्विजका लागि तयार, {name}?",
            "dashboard.subtitle": "नयाँ समयसीमित चुनौती सुरु गर्न तल क्याटेगोरी र कठिनाई छान्नुहोस्।",
            "profile.title": "प्लेयर प्रोफाइल",
            "profile.subtitle": "आफ्नो प्रोफाइल व्यवस्थापन गर्नुहोस्, महिल्यता ट्र्याक गर्नुहोस् र भोल्ने प्रश्नहरू अवलोकन गर्नुहोस्।",
            "language.label": "भाषा"
        },
        hi: {
            "nav.home": "होम",
            "nav.quizzes": "क्विज़",
            "nav.leaderboard": "लीडरबोर्ड",
            "nav.profile": "प्रोफ़ाइल",
            "nav.admin": "प्रशासक",
            "nav.login": "लॉग इन",
            "nav.register": "खाता बनाएं",
            "nav.logout": "लॉग आउट",
            "theme.toggle": "थीम",
            "hero.badge": "इंटरैक्टिव वेब डेवलपमेंट क्विज़",
            "hero.title": "HTML, CSS, JavaScript और PHP में महसूल बनें",
            "hero.subtitle": "समय-समयपूर्व क्विज़ द्वारा आपके स्किल का परीक्षण करें, प्रगति ट्रैक करें और लीडरबोर्ड पर प्रतिस्पर्धा करें।",
            "hero.cta": "क्विज़ शुरू करें",
            "dashboard.ready": "क्विज़ के लिए तैयार, {name}?",
            "dashboard.subtitle": "नया समय-सीमित चुनौती शुरू करने के लिए नीचे श्रेणी और कठिनाई चुनें।",
            "profile.title": "प्लेयर प्रोफ़ाइल",
            "profile.subtitle": "अपनी प्रोफ़ाइल प्रबंधित करें, महानता ट्रैक करें और छूटे प्रश्नों का समीक्षा करें।",
            "language.label": "भाषा"
        },
        es: {
            "nav.home": "Inicio",
            "nav.quizzes": "Cuestionarios",
            "nav.leaderboard": "Tabla de líderes",
            "nav.profile": "Perfil",
            "nav.admin": "Admin",
            "nav.login": "Iniciar sesión",
            "nav.register": "Crear cuenta",
            "nav.logout": "Cerrar sesión",
            "theme.toggle": "Tema",
            "hero.badge": "Cuestionarios interactivos de desarrollo web",
            "hero.title": "Domina HTML, CSS, JavaScript y PHP",
            "hero.subtitle": "Pruébate con cuestionarios cronometrados, sigue tu progreso y compite en la tabla de líderes.",
            "hero.cta": "Empezar un cuestionario",
            "dashboard.ready": "¿Listo para un cuestionario, {name}?",
            "dashboard.subtitle": "Elige una categoría y dificultad para iniciar un nuevo desafío cronometrado.",
            "profile.title": "Perfil de jugador",
            "profile.subtitle": "Gestiona tu perfil, sigue el dominio y revisa las preguntas que te perdiste.",
            "language.label": "Idioma"
        }
    };

    var supported = Object.keys(translations);
    var current = 'en';
    try {
        var saved = localStorage.getItem('qv_lang');
        if (saved && translations[saved]) current = saved;
    } catch (e) {}

    function t(key, vars) {
        var dict = translations[current] || translations.en;
        var str = dict[key] || translations.en[key] || key;
        if (vars) {
            Object.keys(vars).forEach(function (k) {
                str = str.replace('{' + k + '}', vars[k]);
            });
        }
        return str;
    }

    function apply() {
        document.querySelectorAll('[data-i18n]').forEach(function (el) {
            el.textContent = t(el.getAttribute('data-i18n'));
        });
        document.querySelectorAll('[data-i18n-placeholder]').forEach(function (el) {
            el.setAttribute('placeholder', t(el.getAttribute('data-i18n-placeholder')));
        });
        var sel = document.getElementById('languageSelect');
        if (sel) sel.value = current;
    }

    window.QuizI18n = {
        t: t,
        get current() { return current; },
        set: function (lang) {
            if (!translations[lang]) return;
            current = lang;
            try { localStorage.setItem('qv_lang', lang); } catch (e) {}
            apply();
        }
    };

    document.addEventListener('DOMContentLoaded', apply);
})();
