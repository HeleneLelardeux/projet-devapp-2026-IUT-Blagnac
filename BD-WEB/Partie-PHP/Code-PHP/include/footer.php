<!-- footer.php -->

<link rel="stylesheet" href="CSS/general.css">
	
<footer class="footer-bloc">
  <div class="container">
    <p>© 2025-2026 Arcania - Produits magiques</p>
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
