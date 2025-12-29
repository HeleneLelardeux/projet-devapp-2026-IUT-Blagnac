<!-- footer.php -->

<link rel="stylesheet" href="CSS/general.css">
<link rel="stylesheet" href="CSS/footer.css">
    
<footer class="footer-bloc">
    <div class="footer-inner">
        <p>© 2025-2026 Arcania - Produits magiques | 
            <a href="ConditionsGenerales.php">Conditions générales</a> |
            <a href="MentionsLegales.php">Mentions légales</a> | 
            <a href="PolitiqueConfidentitalite.php">Politique de confidentialité</a> |
            
            <a href="GestionCookies.php">Gestion des cookies</a>
        </p>
        <?php 
          if (isset($_SESSION["role"]) && $_SESSION["role"] === "acheteur") {
            echo '<p>
              <a href="Contact.php">Contact</a> |
              <a href="index.php">Accueil</a>
            </p>';
          }
        ?>
    </div>
</footer>
