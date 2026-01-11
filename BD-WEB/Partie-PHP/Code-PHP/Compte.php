<?php 
session_start();
include 'include/connect.inc.php';

if (isset($_POST['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit();
}

// Supprimer le compte
if (isset($_POST['delete_account'])) {
    
    // Vérifier la confirmation - la checkbox envoie 'oui' si cochée, sinon elle n'existe pas dans $_POST
    if (!isset($_POST['delete_confirm']) || $_POST['delete_confirm'] != 'oui') {
        header("Location: Compte.php?msgErreur=" . urlencode("Vous devez confirmer la suppression."));
        exit();
    }
    
    // Récupérer l'idUser
    $idUser = null;
    if (!empty($_SESSION["nom"])) {
        $sql = "SELECT idUser FROM UTILISATEUR WHERE emailUser = :email";
        $stmt = $conn->prepare($sql);
        $stmt->execute([':email' => $_SESSION["nom"]]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $idUser = $row['idUser'];
        }
    }

    if ($idUser) {
        try {
            $conn->beginTransaction();

            // Récupérer l'idClient
            $sqlClient = "SELECT idClient FROM CLIENT WHERE idUser = :idUser";
            $stmtClient = $conn->prepare($sqlClient);
            $stmtClient->execute([':idUser' => $idUser]);
            $client = $stmtClient->fetch(PDO::FETCH_ASSOC);

            if ($client) {
                $idClient = $client['idClient'];

                // Récupérer toutes les commandes avec leurs paiements
                $sqlCommandes = "SELECT idCommande, idPaiement FROM COMMANDE WHERE idClient = :idClient";
                $stmtCommandes = $conn->prepare($sqlCommandes);
                $stmtCommandes->execute([':idClient' => $idClient]);
                $commandes = $stmtCommandes->fetchAll(PDO::FETCH_ASSOC);
                
                // Vérifier s'il y a des commandes à traiter
                if (count($commandes) > 0) {
                    foreach ($commandes as $cmd) {
                        error_log("Traitement commande: " . $cmd['idCommande']);
                        
                        // 1. Supprimer les lignes de commande (si elles existent)
                        $sqlLigne = "SELECT COUNT(*) as cnt FROM LIGNE_COMMANDE WHERE idCommande = :idCommande";
                        $stmtLigne = $conn->prepare($sqlLigne);
                        $stmtLigne->execute([':idCommande' => $cmd['idCommande']]);
                        $ligneCnt = $stmtLigne->fetch(PDO::FETCH_ASSOC);
                        if ($ligneCnt['cnt'] > 0) {
                            error_log("Suppression LIGNE_COMMANDE pour commande " . $cmd['idCommande']);
                            $conn->prepare("DELETE FROM LIGNE_COMMANDE WHERE idCommande = :idCommande")
                                 ->execute([':idCommande' => $cmd['idCommande']]);
                        }
                        
                        // 2. Supprimer les LIVRAISONS (si elles existent)
                        $sqlLiv = "SELECT COUNT(*) as cnt FROM LIVRAISON WHERE idCommande = :idCommande";
                        $stmtLiv = $conn->prepare($sqlLiv);
                        $stmtLiv->execute([':idCommande' => $cmd['idCommande']]);
                        $livCnt = $stmtLiv->fetch(PDO::FETCH_ASSOC);
                        if ($livCnt['cnt'] > 0) {
                            error_log("Suppression LIVRAISON pour commande " . $cmd['idCommande']);
                            try {
                                $conn->prepare("DELETE FROM LIVRAISON WHERE idCommande = :idCommande")
                                     ->execute([':idCommande' => $cmd['idCommande']]);
                                error_log("LIVRAISON supprimée");
                            } catch (PDOException $e) {
                                error_log("ERREUR suppression LIVRAISON: " . $e->getMessage());
                                throw $e;
                            }
                        }
                    }

                    // 3. Supprimer les adresses (si elles existent)
                    error_log("Suppression ADRESSE_LIVRAISON pour client " . $idClient);
                    $sqlAddrCnt = "SELECT COUNT(*) as cnt FROM ADRESSE_LIVRAISON WHERE idClient = :idClient";
                    $stmtAddrCnt = $conn->prepare($sqlAddrCnt);
                    $stmtAddrCnt->execute([':idClient' => $idClient]);
                    $addrCnt = $stmtAddrCnt->fetch(PDO::FETCH_ASSOC);
                    if ($addrCnt['cnt'] > 0) {
                        try {
                            $conn->prepare("DELETE FROM ADRESSE_LIVRAISON WHERE idClient = :idClient")
                                 ->execute([':idClient' => $idClient]);
                            error_log("ADRESSE_LIVRAISON supprimée");
                        } catch (PDOException $e) {
                            error_log("ERREUR suppression ADRESSE_LIVRAISON: " . $e->getMessage());
                            throw $e;
                        }
                    }

                    // 4. Supprimer toutes les COMMANDES AVANT LES PAIEMENTS
                    error_log("Suppression COMMANDE pour client " . $idClient);
                    try {
                        $conn->prepare("DELETE FROM COMMANDE WHERE idClient = :idClient")
                             ->execute([':idClient' => $idClient]);
                        error_log("COMMANDE supprimée");
                    } catch (PDOException $e) {
                        error_log("ERREUR suppression COMMANDE: " . $e->getMessage());
                        throw $e;
                    }

                    // 5. MAINTENANT supprimer les paiements
                    foreach ($commandes as $cmd) {
                        if (!empty($cmd['idPaiement'])) {
                            $sqlPay = "SELECT COUNT(*) as cnt FROM PAIEMENT WHERE idPaiement = :idPaiement";
                            $stmtPay = $conn->prepare($sqlPay);
                            $stmtPay->execute([':idPaiement' => $cmd['idPaiement']]);
                            $payCnt = $stmtPay->fetch(PDO::FETCH_ASSOC);
                            if ($payCnt['cnt'] > 0) {
                                error_log("Suppression PAIEMENT: " . $cmd['idPaiement']);
                                try {
                                    $conn->prepare("DELETE FROM PAIEMENT WHERE idPaiement = :idPaiement")
                                         ->execute([':idPaiement' => $cmd['idPaiement']]);
                                    error_log("PAIEMENT supprimé");
                                } catch (PDOException $e) {
                                    error_log("ERREUR suppression PAIEMENT: " . $e->getMessage());
                                    throw $e;
                                }
                            }
                        }
                    }
                }
                
                // 6. Supprimer les avis (si elles existent)
                $sqlAvisCnt = "SELECT COUNT(*) as cnt FROM AVIS WHERE idClient = :idClient";
                $stmtAvisCnt = $conn->prepare($sqlAvisCnt);
                $stmtAvisCnt->execute([':idClient' => $idClient]);
                $avisCnt = $stmtAvisCnt->fetch(PDO::FETCH_ASSOC);
                if ($avisCnt['cnt'] > 0) {
                    error_log("Suppression AVIS pour client " . $idClient);
                    try {
                        $conn->prepare("DELETE FROM AVIS WHERE idClient = :idClient")
                             ->execute([':idClient' => $idClient]);
                        error_log("AVIS supprimés");
                    } catch (PDOException $e) {
                        error_log("ERREUR suppression AVIS: " . $e->getMessage());
                        throw $e;
                    }
                }
                
                // 7. Supprimer les cartes bancaires (si elles existent)
                $sqlCarteCnt = "SELECT COUNT(*) as cnt FROM CARTE_BANCAIRE WHERE idClient = :idClient";
                $stmtCarteCnt = $conn->prepare($sqlCarteCnt);
                $stmtCarteCnt->execute([':idClient' => $idClient]);
                $carteCnt = $stmtCarteCnt->fetch(PDO::FETCH_ASSOC);
                if ($carteCnt['cnt'] > 0) {
                    error_log("Suppression CARTE_BANCAIRE pour client " . $idClient);
                    try {
                        $conn->prepare("DELETE FROM CARTE_BANCAIRE WHERE idClient = :idClient")
                             ->execute([':idClient' => $idClient]);
                        error_log("CARTE_BANCAIRE supprimées");
                    } catch (PDOException $e) {
                        error_log("ERREUR suppression CARTE_BANCAIRE: " . $e->getMessage());
                        throw $e;
                    }
                }
                
                // 8. Supprimer le CLIENT
                error_log("Suppression CLIENT " . $idClient);
                try {
                    $conn->prepare("DELETE FROM CLIENT WHERE idClient = :idClient")
                         ->execute([':idClient' => $idClient]);
                    error_log("CLIENT supprimé");
                } catch (PDOException $e) {
                    error_log("ERREUR suppression CLIENT: " . $e->getMessage());
                    throw $e;
                }
            }

            // 9. Supprimer l'UTILISATEUR
            error_log("Suppression UTILISATEUR " . $idUser);
            try {
                $conn->prepare("DELETE FROM UTILISATEUR WHERE idUser = :idUser")
                     ->execute([':idUser' => $idUser]);
                error_log("UTILISATEUR supprimé");
            } catch (PDOException $e) {
                error_log("ERREUR suppression UTILISATEUR: " . $e->getMessage());
                throw $e;
            }

            $conn->commit();
            error_log("Transaction COMMIT réussie");

            session_destroy();
            header("Location: index.php?msg=" . urlencode("Votre compte a été supprimé avec succès."));
            exit();

        } catch (PDOException $e) {
            $conn->rollBack();
            $errorMsg = "Erreur suppression compte : " . $e->getMessage();
            error_log($errorMsg);
            error_log("Stack trace: " . $e->getTraceAsString());
            
            // Afficher l'erreur directement
            echo "<div style='background: #f8d7da; border: 1px solid #f5c6cb; padding: 15px; margin: 20px; border-radius: 5px;'>";
            echo "<h3 style='color: #721c24; margin-top: 0;'>Erreur lors de la suppression</h3>";
            echo "<p><strong>Message d'erreur :</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
            echo "</div>";
            exit();
        }
    }
}

// Vérification de la connexion et du rôle
if (!isset($_SESSION["acces"]) || $_SESSION["acces"] !== "oui" || $_SESSION["role"] !== "acheteur") {
    // Redirection si non connecté ou mauvais rôle
    header("Location: FormConnexion.php?msgErreur=" . urlencode("Veuillez vous connecter en tant qu'acheteur."));
    exit(); 
}


// Récupération de l'idUser et des données du client depuis la BD
$idUser = null;
if (!empty($_SESSION["nom"])) {
    $sql = "SELECT idUser FROM UTILISATEUR WHERE emailUser = :email";
    $stmt = $conn->prepare($sql);
    $stmt->execute([':email' => $_SESSION["nom"]]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        $idUser = $row['idUser'];
    }
}

// Récupération de la photo de profil depuis la BD
$photoProfil = 'images/Photos_Profil/default.jpg';
if ($idUser) {
    // Fonction pour charger les photos disponibles avec indices
    function getAvailablePhotos() {
        $basePath = 'images/Photos_Profil/';
        $defaultPhoto = $basePath . 'default.jpg';
        $photos = [$defaultPhoto]; // indice 0
        
        $allPhotos = array_values(array_filter(glob($basePath . '*.jpg'), 'is_file'));
        sort($allPhotos);
        
        foreach ($allPhotos as $photo) {
            if ($photo !== $defaultPhoto) {
                $photos[] = $photo;
            }
        }
        return $photos;
    }
    
    $availablePhotos = getAvailablePhotos();
    
    $photoSql = "SELECT photo_profil FROM CLIENT WHERE idUser = :idUser";
    $photoStmt = $conn->prepare($photoSql);
    $photoStmt->execute([':idUser' => $idUser]);
    $photoRow = $photoStmt->fetch(PDO::FETCH_ASSOC);
    
    if ($photoRow) {
        $photoNum = (int)$photoRow['photo_profil'];
        if ($photoNum >= 0 && $photoNum < count($availablePhotos)) {
            $photoProfil = $availablePhotos[$photoNum];
        }
    }
}

?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Arcania - Mon Compte</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">
    
	<!-- CSS pour le header -->
	<link rel="stylesheet" href="CSS/general.css">
	
	<!-- CSS pour le header -->
	<link rel="stylesheet" href="CSS/header.css">
	
	<!-- CSS pour la page index -->
	<link rel="stylesheet" href="CSS/index.css">
	
	<!-- CSS de cette page -->
	<link rel="stylesheet" href="CSS/compte.css">

	<script>
    (function() {
      var stored = null;
      try { stored = localStorage.getItem('darkMode'); } catch (e) { stored = null; }
      if (stored === 'true') {
        document.body.classList.add('dark');
      }
    })();
    </script>

</head>
<body>
<?php include 'include/header.php'; ?>

    <!-- Account Page -->
    <div class="account-container">
        <h1 class="page-title">Mon Compte</h1>

        <div class="account-grid">
            <!-- Profile Card -->
            <div class="profile-card">
                <div class="profile-avatar">
                    <img src="<?= htmlspecialchars($photoProfil) ?>" alt="Photo de profil" class="profile-photo">
                </div>
                <h2 class="profile-name"><?php echo isset($_SESSION["nom"]) ? htmlspecialchars($_SESSION["nom"]) : "Utilisateur"; ?></h2>
                <a href="Profil.php" class="btn-edit-profile">Modifier le profil</a>

                <br><br>

                <!-- Déconnexion -->
                <form method="POST" action="">
                    <button type="submit" name="logout" class="btn-edit-profile btn-logout">Déconnexion</button>
                </form>
                <?php
                if (isset($_POST['logout'])) {
                    session_destroy();
                    header("Location: index.php");
                    exit();
                }
                ?>

                <!-- Supprimer le compte -->
                <form method="POST" action="Compte.php" id="delete-account-form" style="margin-top: 15px;">
                    <button type="button" class="btn-edit-profile btn-delete-account" onclick="openDeleteConfirmation()">Supprimer le compte</button>
                    <input type="hidden" name="delete_account" value="1">
                    <input type="hidden" name="delete_confirm" id="delete-confirm-input" value="">
                </form>

                <!-- Modal de confirmation -->
                <div id="delete-modal" class="modal-overlay" style="display: none;">
                    <div class="modal-content">
                        <h2>Supprimer le compte</h2>
                        <p style="color: #dc3545; font-weight: bold;">Attention ! Cette action est irréversible.</p>
                        <p>Vous allez perdre :</p>
                        <ul>
                            <li>Vos données personnelles</li>
                            <li>Votre historique de commandes</li>
                            <li>Vos points de fidélité</li>
                            <li>Tous vos paramètres</li>
                        </ul>
                        <p>Voulez-vous vraiment supprimer votre compte ?</p>
                        
                        <div style="margin-bottom: 10px;">
                            <label style="display: flex; align-items: center; gap: 10px;">
                                <input type="checkbox" id="delete-confirm-checkbox">
                                <span>Je confirme la suppression de mon compte</span>
                            </label>
                        </div>
                        
                        <div style="display: flex; gap: 10px; justify-content: flex-end;">
                            <button type="button" class="btn-cancel-modal" onclick="closeDeleteConfirmation()">Annuler</button>
                            <button type="button" class="btn-confirm-delete" id="confirm-delete-btn" onclick="submitDeleteForm()" disabled>Supprimer</button>
                        </div>
                    </div>
                </div>

                <script>
                    document.addEventListener('DOMContentLoaded', function() {
                        console.log("DOMContentLoaded: initialisation du script de suppression");
                        
                        const deleteModal = document.getElementById('delete-modal');
                        const deleteCheckbox = document.getElementById('delete-confirm-checkbox');
                        const confirmBtn = document.getElementById('confirm-delete-btn');
                        const deleteForm = document.getElementById('delete-account-form');
                        const deleteConfirmInput = document.getElementById('delete-confirm-input');
                        
                        if (!deleteModal || !deleteCheckbox || !confirmBtn || !deleteForm) {
                            console.error("Éléments manquants:", {deleteModal, deleteCheckbox, confirmBtn, deleteForm});
                            return;
                        }
                        
                        window.openDeleteConfirmation = function() {
                            console.log("openDeleteConfirmation appelée");
                            deleteModal.style.display = 'flex';
                        };

                        window.closeDeleteConfirmation = function() {
                            console.log("closeDeleteConfirmation appelée");
                            deleteModal.style.display = 'none';
                            deleteCheckbox.checked = false;
                            confirmBtn.disabled = true;
                        };

                        window.submitDeleteForm = function() {
                            console.log("submitDeleteForm appelée");
                            console.log("Checkbox checked: " + deleteCheckbox.checked);
                            
                            if (deleteCheckbox.checked) {
                                console.log("Confirmation OK, soumission du formulaire");
                                deleteConfirmInput.value = 'oui';
                                console.log("Valeur du champ caché: " + deleteConfirmInput.value);
                                console.log("Soumission du formulaire...");
                                deleteForm.submit();
                            } else {
                                console.log("Checkbox not checked");
                                alert("Veuillez cocher la case de confirmation");
                            }
                        };

                        deleteCheckbox.addEventListener('change', function() {
                            console.log("Checkbox changed: " + this.checked);
                            confirmBtn.disabled = !this.checked;
                        });

                        // Fermer le modal en cliquant en dehors
                        deleteModal.addEventListener('click', function(e) {
                            if (e.target === this) {
                                console.log("Modal clicked outside");
                                window.closeDeleteConfirmation();
                            }
                        });
                        
                        console.log("Script de suppression initialisé avec succès");
                    });
                </script>
                
                <!-- Toggle Mode Sombre -->
                <div class="dark-toggle-container">
                    <div class="dark-toggle-title">Mode Sombre</div>
                    <div class="dark-toggle-row">
                        <label class="dark-toggle" title="Activer le mode sombre">
                            <input type="checkbox" id="darkModeCheckbox">
                            <span class="switch">
                                <span class="knob"></span>
                                <span class="state-label state-off">OFF</span>
                                <span class="state-label state-on">ON</span>
                            </span>
                        </label>
                    </div>
                </div>
                 
            </div>

            <!-- Account Sections -->
            <div class="account-sections">
                    <!-- Orders Section -->
                    <div class="account-section">
                        <div class="section-header">
                            <svg class="section-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                            </svg>
                            <h2 class="section-title">Mes dernières commandes</h2>
                        </div>

                        <?php
                        $idClient = null;
                        
                        if (isset($_SESSION['nom'])) {
                            $emailUtilisateur = $_SESSION['nom'];
                            
                            // en gros c'était chiant de passer par idUser, autant prendre direct l'email (sinon faut faire une jointure)
                            $requeteIdClient = "SELECT c.idClient FROM CLIENT c, UTILISATEUR u WHERE c.idUser = u.idUser AND u.emailUser = :emailUser";
                            $statementClient = $conn->prepare($requeteIdClient);
                            $statementClient->execute([':emailUser' => $emailUtilisateur]);
                            $donneesClient = $statementClient->fetch(PDO::FETCH_ASSOC);
                            $idClient = $donneesClient ? $donneesClient['idClient'] : null;
                        }

                        $commandes = [];
                        if ($idClient) {
                            // A voir plus tard mais je met une limite de 2 commandes sinon la page s'étire et c'est meh
                            $requeteCommandes = "SELECT idCommande, dateCommande, montantTotal, statutCommande FROM COMMANDE WHERE idClient = :idClient ORDER BY dateCommande DESC LIMIT 2";
                            $stmtCommandes = $conn->prepare($requeteCommandes);
                            $stmtCommandes->execute([':idClient' => $idClient]);
                            $toutesCommandes = $stmtCommandes->fetchAll(PDO::FETCH_ASSOC);

                            // Recup les articles des commandes
                            foreach ($toutesCommandes as $commande) {
                                // N'affiche pas les commandes en attente de paiement (À payé)
                                if (strtolower(trim($commande['statutCommande'])) === 'a payé') continue;
                                
                                $idCommande = $commande['idCommande'];
                                $commandes[$idCommande] = [
                                    'date' => $commande['dateCommande'],
                                    'montantTotal' => $commande['montantTotal'],
                                    'articles' => []
                                ];
                                
                                // Pour faire la liste des articles
                                $requeteArticles = "SELECT p.idProduit, p.libelleProduit, lc.quantite FROM LIGNE_COMMANDE lc, PRODUIT p WHERE lc.idCommande = :idCommande AND p.idProduit = lc.idProduit";
                                $stmtArticles = $conn->prepare($requeteArticles);
                                $stmtArticles->execute([':idCommande' => $idCommande]);
                                $articles = $stmtArticles->fetchAll(PDO::FETCH_ASSOC);
                                
                                $commandes[$idCommande]['articles'] = $articles;
                            }
                        }?>

                        <?php if (!empty($commandes)): 
                             foreach ($commandes as $idCommande => $commande): ?>
                                <div class="order-card">
                                    <strong>Commande #<?= htmlspecialchars($idCommande) ?></strong>
                                    <div class="order-date">Date : <?= htmlspecialchars($commande['date']) ?></div>
                                    <div class="montant-total">Montant total : <?= htmlspecialchars($commande['montantTotal']) ?> €</div>
                                    <ul class="order-items">
                                        <?php foreach ($commande['articles'] as $article): ?>
                                            <li>- <?= htmlspecialchars($article['libelleProduit']) ?> (x<?= htmlspecialchars($article['quantite']) ?>) <a href="DetailsProduit.php?idProduit=<?= htmlspecialchars($article['idProduit']) ?>" class="btn-avis">Donner un avis</a></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endforeach; ?>
                            <a href="SuiviCommande.php" class="section-link">Suivre toutes mes commandes</a>
                            
                            <!-- Si le client n'a pas d'historique -->
                            <?php else: ?>
                            <p class="section-content">Vous n'avez pas encore passé de commande avec ce compte.</p>
                            <a href="Catalogue.php" class="section-link">Découvrir nos produits</a>
                        <?php endif; ?>
                    </div>

                <!-- Settings Section -->
                <div class="account-section">
                    <div class="section-header">
                        <svg class="section-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        <h2 class="section-title">Paramètres</h2>
                    </div>

                    <div class="settings-list">
                        <div class="settings-item">
                            <h3>Informations personnelles</h3>
                            <a href="Profil.php" class="section-link">Modifier mes informations</a>
                        </div>

                        <div class="settings-item">
                            <h3>Adresses de livraison</h3>
                            <a href="adressesLivraison.php" class="section-link">Gérer mes adresses</a>
                        </div>

                        <div class="settings-item">
                            <h3>Sécurité</h3>
                            <a href="modifmdp.php" class="section-link">Modifier mon mot de passe</a>
                        </div>

                        <div class="settings-item">
                            <h3>Historique</h3>
                            <a href="Historique.php" class="section-link">Voir mon historique de consultation</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include 'include/footer.php'; ?>
    
    <!-- state label is now inside the switch; script below activates whole-page dark mode and persists preference -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        var checkbox = document.getElementById('darkModeCheckbox');
        if (!checkbox) return;

        // read preference (string 'true' or 'false')
        var stored = null;
        try { stored = localStorage.getItem('darkMode'); } catch (e) { stored = null; }
        var isDark = stored === 'true';

        // initialize checkbox and body class
        checkbox.checked = isDark;
        document.body.classList.toggle('dark', isDark);
        updateLogo(isDark);

        // change handler: toggle class + persist
        checkbox.addEventListener('change', function() {
            var on = checkbox.checked;
            document.body.classList.toggle('dark', on);
            updateLogo(on);
            try { localStorage.setItem('darkMode', on); } catch (e) { /* ignore */ }
        });
        
        // Function to update logo based on dark mode
        function updateLogo(isDark) {
            var logoImg = document.getElementById('logo-img');
            if (logoImg) {
                logoImg.src = isDark ? 'images/ArcaniaSombre.png' : 'images/Arcania.png';
            }
        }
    });
    </script>

    <!-- l'unique solution en vrai... -->
    <link rel="stylesheet" href="CSS/Footer_Bas.css">
</body>
</html>