<?php
session_start();
// Assurez-vous que ce chemin est correct
include 'include/connect.inc.php'; 

if (!isset($_SESSION['panier'])) {
    $_SESSION['panier'] = array(); 
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $idProduit = isset($_POST['idProduit']) ? intval($_POST['idProduit']) : 0;

    switch ($action) {
        case 'ajouter':
            $quantite = isset($_POST['quantite']) ? intval($_POST['quantite']) : 1;
            
            if ($idProduit > 0 && $quantite > 0) {
                
                if (array_key_exists($idProduit, $_SESSION['panier'])) {
                    $_SESSION['panier'][$idProduit]['quantite'] += $quantite;
                } else {
                    try {
                        $sql = "SELECT libelleProduit, prixProduit, photoProduit FROM PRODUIT WHERE idProduit = :idProduit";
                        $pdostat = $conn->prepare($sql);
                        $pdostat->bindParam(':idProduit', $idProduit, PDO::PARAM_INT);
                        $pdostat->execute();
                        
                        if ($produit = $pdostat->fetch(PDO::FETCH_ASSOC)) {
                            $_SESSION['panier'][$idProduit] = ['quantite' => $quantite, 'libelleProduit' => $produit['libelleProduit'], 'prixProduit' => $produit['prixProduit'], 'photoProduit' => $produit['photoProduit']];
                        }
                    } catch (PDOException $e) {
                    }
                }
                
                header('Location: Panier.php');
                exit;
            }
            break;

        case 'supprimer':
            if ($idProduit > 0 && array_key_exists($idProduit, $_SESSION['panier'])) {
                unset($_SESSION['panier'][$idProduit]);
            }
            header('Location: Panier.php');
            exit;
            break;

        case 'modifier_quantite':
            $nouvelleQuantite = isset($_POST['quantite']) ? intval($_POST['quantite']) : 1;
            
            if ($idProduit > 0 && array_key_exists($idProduit, $_SESSION['panier'])) {
                if ($nouvelleQuantite > 0) {
                    $_SESSION['panier'][$idProduit]['quantite'] = $nouvelleQuantite;
                } else {
                    unset($_SESSION['panier'][$idProduit]);
                }
            }
            header('Location: Panier.php');
            exit;
            break;
    }
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Arcania - Mon Panier</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="CSS/general.css">
	<link rel="stylesheet" href="CSS/header.css">
    <link rel="stylesheet" href="CSS/footer.css">
    <link rel="stylesheet" href="CSS/panier.css">
</head>
<body>
    <?php include 'include/header.php'; ?>
    
    <div class="cart-container">
        <h1>Votre Panier</h1>

        <?php if (empty($_SESSION['panier'])): ?>
            <p>Votre panier est vide. <a href="Catalogue.php" style="color:#007bff;">Parcourir le catalogue</a>.</p>
        <?php else: ?>
            <div class="cart-list">
                <?php
                $totalGlobal = 0;
                foreach ($_SESSION['panier'] as $idProduit => $item):
                    $sousTotal = $item['quantite'] * $item['prixProduit'];
                    $totalGlobal += $sousTotal;
                ?>
                    <div class="cart-item">
                        <a href="DetailsProduit.php?idProduit=<?php echo $idProduit; ?>">
                            <img src="<?php echo $item['photoProduit']; ?>" alt="Image <?php echo $item['libelleProduit']; ?>">
                        </a>
                        <div class="item-details">
                            <h3><a href="DetailsProduit.php?idProduit=<?php echo $idProduit; ?>" style="text-decoration: none; color: inherit;"><?php echo $item['libelleProduit']; ?></a></h3>
                        </div>
                        
                        <div class="item-price"><span class="price-label">Prix unitaire </span><span class="price-value"><?php echo number_format($item['prixProduit'], 2, ',', ' '); ?> €</span></div>
                        
                        <form method="post" action="Panier.php" class="item-quantity">
                            <input type="hidden" name="action" value="modifier_quantite">
                            <input type="hidden" name="idProduit" value="<?php echo $idProduit; ?>">
                            <input type="number" name="quantite" value="<?php echo $item['quantite']; ?>" min="0" style="width: 50px; text-align: center;" onchange="this.form.submit()">
                        </form>

                        <div class="item-total"><span class="price-label">Prix total</span><span class="price-value"><?php echo number_format($sousTotal, 2, ',', ' '); ?> €</span></div>
                        
                        <form method="post" action="Panier.php">
                            <input type="hidden" name="action" value="supprimer">
                            <input type="hidden" name="idProduit" value="<?php echo $idProduit; ?>">
                            <!-- Confirmation inline (progressive enhancement) -->
                            <button type="submit" class="btn-remove" title="Supprimer l'article" onclick="return confirm('Voulez-vous vraiment supprimer cet article du panier ?');">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" style="width: 24px; height: 24px;">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16">
                            </path>
                            </svg>
                            </button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="cart-summary">
                <h2>Total</h2>
                <p>Sous-total : <strong><?php echo number_format($totalGlobal, 2, ',', ' '); ?> €</strong></p>
                </br>
                <a class="btn-checkout" href="GestionPanier.php">Passer la commande</a>
                </br></br></br></br>
                <a href="Catalogue.php">Continuer mes achats →</a>
            </div>
        <?php endif; ?>
    </div>

</body>

<script>
// Intercepter les formulaires de suppression et afficher une confirmation détaillée
document.addEventListener('DOMContentLoaded', function () {
    // Sélectionner tous les forms qui contiennent action=supprimer
    var forms = document.querySelectorAll('form');
    forms.forEach(function(form) {
        var actionInput = form.querySelector('input[name="action"][value="supprimer"]');
        if (!actionInput) return;

        form.addEventListener('submit', function (e) {
            // Tenter de récupérer le nom du produit depuis l'élément parent .cart-item
            var cartItem = form.closest('.cart-item');
            var produitNom = '';
            if (cartItem) {
                var titre = cartItem.querySelector('.item-details h3');
                if (titre) produitNom = titre.textContent.trim();
            }

            var message = 'Voulez-vous vraiment supprimer cet article du panier ?';
            if (produitNom) message = 'Voulez-vous vraiment supprimer "' + produitNom + '" du panier ?';

            if (!confirm(message)) {
                e.preventDefault();
            }
        });
    });
});
</script>
<?php include 'include/footer.php'; ?>

</html>
