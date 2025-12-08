<?php
session_start();
// Assurez-vous que ce chemin est correct
include 'include/connect.inc.php'; 

// Vérification de la connexion et du rôle
if (!isset($_SESSION["acces"]) || $_SESSION["acces"] !== "oui" || $_SESSION["role"] !== "acheteur") {
    // Redirection si non connecté ou mauvais rôle
    header("Location: FormConnexion.php?msgErreur=" . urlencode("Accès refusé. Veuillez vous connecter en tant qu'acheteur."));
    exit();
}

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
                            $_SESSION['panier'][$idProduit] = [
                                'quantite' => $quantite,
                                'libelleProduit' => htmlspecialchars($produit['libelleProduit']),
                                'prixProduit' => $produit['prixProduit'], 
                                'photoProduit' => htmlspecialchars($produit['photoProduit'])
                            ];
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
    <title>Mon Panier - Arcania</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="CSS/general.css">
	<link rel="stylesheet" href="CSS/header.css">
    <link rel="stylesheet" href="CSS/footer.css">
    
    <style>
        .cart-container { padding: 40px 20px; max-width: 1000px; margin: 0 auto; }
        .cart-list { margin-top: 20px; }
        .cart-item { 
            display: flex; 
            align-items: center; 
            border-bottom: 1px solid  
            padding: 15px 0; 
            gap: 20px;
        }
        .cart-item:last-child { border-bottom: none; }
        .cart-item img { 
            width: 80px; 
            height: 80px; 
            object-fit: cover; 
            border-radius: 4px;
        }
        .item-details { flex-grow: 1; }
        .item-details h3 { margin: 0; font-size: 1.1em; }
        .item-price, .item-total { font-weight: 600; width: 100px; text-align: right; }
        .item-quantity { width: 100px; }
        .cart-summary { 
            margin-top: 30px; 
            border-top: 2px solid 
            padding-top: 15px; 
            text-align: right;
        }
        .cart-summary p { font-size: 1.3em; margin: 5px 0; }
        .btn-remove { 
            background: none; 
            border: none; 
            color: #6c757d; 
            cursor: pointer;  
            padding: 0;
            transition: color 0.2s ease-in-out; 
        }
        .btn-remove:hover {
            color: #dc3545; 
        }
        .btn-remove:hover svg {
            stroke: #dc3545; 
        }
        .btn-checkout {
            padding: 12px 25px;
            background-color:
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 1em;
            cursor: pointer;
            margin-top: 15px;
        }
    </style>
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
                        
                        <p class="item-price"><?php echo number_format($item['prixProduit'], 2, ',', ' '); ?> €</p>
                        
                        <form method="post" action="Panier.php" class="item-quantity">
                            <input type="hidden" name="action" value="modifier_quantite">
                            <input type="hidden" name="idProduit" value="<?php echo $idProduit; ?>">
                            <input type="number" name="quantite" value="<?php echo $item['quantite']; ?>" min="0" style="width: 50px; text-align: center;" onchange="this.form.submit()">
                        </form>

                        <p class="item-total"><?php echo number_format($sousTotal, 2, ',', ' '); ?> €</p>
                        
                        <form method="post" action="Panier.php">
                            <input type="hidden" name="action" value="supprimer">
                            <input type="hidden" name="idProduit" value="<?php echo $idProduit; ?>">
                            <button type="submit" class="btn-remove" title="Supprimer l'article">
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
                <p>Total du panier: <strong><?php echo number_format($totalGlobal, 2, ',', ' '); ?> €</strong></p>
                <button class="btn-checkout">
                    Passer la commande
                </button>
                <p style="font-size: 0.9em; margin-top: 10px;"><a href="Catalogue.php" style="color:#6c757d;">Continuer mes achats</a></p>
            </div>
        <?php endif; ?>
    </div>
    
    <?php include 'include/footer.php'; ?>
</body>
</html>