<script>
    // Récupération des éléments
    const modal = document.getElementById("cookieModal");
    const btn = document.getElementById("cookieSettingsBtn");
    const span = document.getElementsByClassName("close")[0];

    // Ouvrir le modal
    btn.onclick = function() {
        modal.style.display = "block";
    }

    // Fermer le modal en cliquant sur X
    span.onclick = function() {
        modal.style.display = "none";
    }

    // Fermer le modal si on clique en dehors du contenu
    window.onclick = function(event) {
        if (event.target == modal) {
            modal.style.display = "none";
        }
    }
</script>
