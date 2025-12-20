document.addEventListener("DOMContentLoaded", function () {

    const modal = document.getElementById("cookieModal");
    const btn = document.getElementById("cookieSettingsBtn");
    const closeBtn = document.querySelector(".close");
    const form = document.getElementById("cookiePreferencesForm");
    const acceptAllBtn = document.getElementById("acceptAllBtn");
    const rejectAllBtn = document.getElementById("rejectAllBtn");
    const saveBtn = document.getElementById("savePreferencesBtn");

    if (!modal || !btn || !closeBtn || !form) return;

    // Helpers cookie
    function setCookie(name, value, days) {
        let expires = "";
        if (days) {
            const date = new Date();
            date.setTime(date.getTime() + (days * 24 * 60 * 60 * 1000));
            expires = "; expires=" + date.toUTCString();
        }
        document.cookie = name + "=" + value + expires + "; path=/; SameSite=Lax";
    }

    function getCookie(name) {
        const v = document.cookie.match('(^|;)\\s*' + name + '\\s*=\\s*([^;]+)');
        return v ? v.pop() : null;
    }

    function getConsent() {
        const c = getCookie('arcania_cookies');
        if (!c) return null;
        try {
            return JSON.parse(decodeURIComponent(c));
        } catch (e) {
            return null;
        }
    }

    function saveConsent(obj) {
        setCookie('arcania_cookies', encodeURIComponent(JSON.stringify(obj)), 365);
        // Ici on pourrait déclencher le chargement/déchargement d'outils (analytics, pubs...) selon obj
        // Par exemple : if (!obj.analytics) window['disableAnalytics']=true;
    }

    function populateForm(consent) {
        if (!consent) return;
        if (form.elements['ads']) form.elements['ads'].checked = !!consent.ads;
        if (form.elements['analytics']) form.elements['analytics'].checked = !!consent.analytics;
        if (form.elements['personalization']) form.elements['personalization'].checked = !!consent.personalization;
    }

    // Pré-remplir le formulaire si un consentement existe. Ne PAS afficher automatiquement la modal.
    const existing = getConsent();
    if (existing) {
        populateForm(existing);
    }

    // Ouvrir la popup via le bouton
    btn.addEventListener('click', function () {
        modal.style.display = 'block';
        document.body.style.overflow = 'hidden';
        const c = getConsent(); if (c) populateForm(c);
    });

    // Fermer avec la croix
    closeBtn.addEventListener('click', function () {
        modal.style.display = 'none';
        document.body.style.overflow = 'auto';
    });

    // Fermer en cliquant en dehors
    window.addEventListener('click', function (event) {
        if (event.target === modal) {
            modal.style.display = 'none';
            document.body.style.overflow = 'auto';
        }
    });

    // Tout accepter
    acceptAllBtn.addEventListener('click', function () {
        const obj = { necessary: true, ads: true, analytics: true, personalization: true };
        saveConsent(obj);
        populateForm(obj);
        modal.style.display = 'none';
        document.body.style.overflow = 'auto';
    });

    // Tout refuser (sauf nécessaire)
    rejectAllBtn.addEventListener('click', function () {
        const obj = { necessary: true, ads: false, analytics: false, personalization: false };
        saveConsent(obj);
        populateForm(obj);
        modal.style.display = 'none';
        document.body.style.overflow = 'auto';
    });

    // Enregistrer préférences
    saveBtn.addEventListener('click', function () {
        const obj = {
            necessary: true,
            ads: !!form.elements['ads'].checked,
            analytics: !!form.elements['analytics'].checked,
            personalization: !!form.elements['personalization'].checked
        };
        saveConsent(obj);
        modal.style.display = 'none';
        document.body.style.overflow = 'auto';
    });

});
