<?php
session_start();
require_once './include/connect.inc.php';

// Vérifier si l'utilisateur est connecté et administrateur
if (!isset($_SESSION['acces']) || $_SESSION['acces'] !== 'oui' || $_SESSION['role'] !== 'administrateur') {
    header("Location: FormConnexion.php?msgErreur=" . urlencode("Accès refusé. Veuillez vous connecter en tant qu'administrateur."));
    exit();
}

$message = '';
$erreur = '';
$produits = [];
$pack = null;
$idParent = isset($_GET['idParent']) ? intval($_GET['idParent']) : 0;
$idEnfant = isset($_GET['idEnfant']) ? intval($_GET['idEnfant']) : 0;

// Récupérer tous les produits
try {
    $sqlProduits = "SELECT idProduit, libelleProduit, prixProduit FROM PRODUIT ORDER BY libelleProduit";
    $stmtProduits = $conn->query($sqlProduits);
    $produits = $stmtProduits->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $erreur = "Erreur lors de la récupération des produits : " . htmlspecialchars($e->getMessage());
}

// Récupérer le pack à modifier
if ($idParent > 0 && $idEnfant > 0) {
    try {
        $sqlPack = "SELECT cp.idProduitParent, cp.idProduitEnfant,
                    pp.libelleProduit AS libelleProduitParent, pp.prixProduit AS prixParent,
                    pe.libelleProduit AS libelleProduitEnfant, pe.prixProduit AS prixEnfant
                    FROM COMPOSITION_PRODUIT cp
                    LEFT JOIN PRODUIT pp ON cp.idProduitParent = pp.idProduit
                    LEFT JOIN PRODUIT pe ON cp.idProduitEnfant = pe.idProduit
                    WHERE cp.idProduitParent = :idParent AND cp.idProduitEnfant = :idEnfant";
        $stmtPack = $conn->prepare($sqlPack);
        $stmtPack->execute([':idParent' => $idParent, ':idEnfant' => $idEnfant]);
        $pack = $stmtPack->fetch(PDO::FETCH_ASSOC);
        
        if (!$pack) {
            $erreur = "Pack introuvable.";
        }
    } catch (PDOException $e) {
        $erreur = "Erreur lors de la récupération du pack : " . htmlspecialchars($e->getMessage());
    }
} else {
    $erreur = "Données de pack invalides.";
}

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['modifier'])) {

    // Récupération des données
    $idProduitParent = intval($_POST['idProduitParent']);
    $idProduitEnfant = intval($_POST['idProduitEnfant']);

    // Validation minimale
    if ($idProduitParent <= 0 || $idProduitEnfant <= 0) {
        $erreur = "Veuillez sélectionner deux produits différents.";
    } elseif ($idProduitParent === $idProduitEnfant) {
        $erreur = "Le produit parent et le produit enfant doivent être différents.";
    } else {
        try {
            // Vérifier si un autre pack avec la même composition existe
            $sqlCheck = "SELECT idProduitParent FROM COMPOSITION_PRODUIT 
                        WHERE idProduitParent = :idParent AND idProduitEnfant = :idEnfant
                        AND (idProduitParent != :oldParent OR idProduitEnfant != :oldEnfant)";
            $stmtCheck = $conn->prepare($sqlCheck);
            $stmtCheck->execute([
                ':idParent' => $idProduitParent,
                ':idEnfant' => $idProduitEnfant,
                ':oldParent' => $idParent,
                ':oldEnfant' => $idEnfant
            ]);
            $packExistant = $stmtCheck->fetch(PDO::FETCH_ASSOC);
            
            if ($packExistant) {
                $erreur = "Ce pack existe déjà.";
            } else {
                // Supprimer l'ancien pack et insérer le nouveau
                $sqlDelete = "DELETE FROM COMPOSITION_PRODUIT 
                             WHERE idProduitParent = :oldParent AND idProduitEnfant = :oldEnfant";
                $stmtDelete = $conn->prepare($sqlDelete);
                $stmtDelete->execute([':oldParent' => $idParent, ':oldEnfant' => $idEnfant]);

                $sqlInsert = "INSERT INTO COMPOSITION_PRODUIT (idProduitParent, idProduitEnfant, quantiteComposition) 
                             VALUES (:idProduitParent, :idProduitEnfant, :quantiteComposition)";
                $stmt = $conn->prepare($sqlInsert);
                $stmt->execute([
                    ':idProduitParent' => $idProduitParent,
                    ':idProduitEnfant' => $idProduitEnfant,
                    ':quantiteComposition' => 1
                ]);

                $message = "Pack modifié avec succès !";

                // Recharger le pack modifié
                try {
                    $sqlPack = "SELECT cp.idProduitParent, cp.idProduitEnfant,
                                pp.libelleProduit AS libelleProduitParent, pp.prixProduit AS prixParent,
                                pe.libelleProduit AS libelleProduitEnfant, pe.prixProduit AS prixEnfant
                                FROM COMPOSITION_PRODUIT cp
                                LEFT JOIN PRODUIT pp ON cp.idProduitParent = pp.idProduit
                                LEFT JOIN PRODUIT pe ON cp.idProduitEnfant = pe.idProduit
                                WHERE cp.idProduitParent = :idParent AND cp.idProduitEnfant = :idEnfant";
                    $stmtPack = $conn->prepare($sqlPack);
                    $stmtPack->execute([':idParent' => $idProduitParent, ':idEnfant' => $idProduitEnfant]);
                    $pack = $stmtPack->fetch(PDO::FETCH_ASSOC);
                } catch (PDOException $e) {}
            }

        } catch (PDOException $e) {
            $erreur = "Erreur lors de la modification du pack : " . htmlspecialchars($e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier un Pack</title>
    <!-- CSS pour les formulaires -->
    <link rel="stylesheet" href="CSS/fonctionAdmin.css">
    
    <!-- CSS pour modifier pack -->
    <link rel="stylesheet" href="CSS/modifierPack.css">
    
    <script>
    (function() {
      var stored = null;
      try { stored = localStorage.getItem('darkMode'); } catch (e) { stored = null; }
      if (stored === 'true') {
        document.documentElement.classList.add('dark');
      }
    })();
    </script>
    
</head>
<body>
    <div class="container">
        <h1>Modifier un Pack</h1>
        </br>
        <div class="nav-links">
            <a href="ConsoleAdmin.php">← Retour à la console</a> 
            <a href="gestionPack.php">Gestion des packs →</a>
        </div>

        <?php if ($message): ?>
            <div class="message success"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <?php if ($erreur): ?>
            <div class="message error"><?= htmlspecialchars($erreur) ?></div>
        <?php endif; ?>

        <?php if ($pack): ?>
            <form method="POST" action="">

                <div class="form-group">
                    <label for="idProduitParent">Produit parent <span class="required">*</span></label>
                    <select id="idProduitParent" name="idProduitParent" required onchange="updatePreview()">
                        <option value="">-- Sélectionner un produit --</option>
                        <?php foreach ($produits as $produit): ?>
                            <option value="<?= $produit['idProduit'] ?>" data-prix="<?= $produit['prixProduit'] ?>" data-nom="<?= htmlspecialchars($produit['libelleProduit']) ?>"
                                <?= $pack['idProduitParent'] == $produit['idProduit'] ? 'selected' : '' ?>>
                                <?= $produit['idProduit'] ?> - <?= htmlspecialchars($produit['libelleProduit']) ?> (<?= number_format($produit['prixProduit'], 2, ',', ' ') ?> €)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="idProduitEnfant">Produit enfant <span class="required">*</span></label>
                    <select id="idProduitEnfant" name="idProduitEnfant" required onchange="updatePreview()">
                        <option value="">-- Sélectionner un produit --</option>
                        <?php foreach ($produits as $produit): ?>
                            <option value="<?= $produit['idProduit'] ?>" data-prix="<?= $produit['prixProduit'] ?>" data-nom="<?= htmlspecialchars($produit['libelleProduit']) ?>"
                                <?= $pack['idProduitEnfant'] == $produit['idProduit'] ? 'selected' : '' ?>>
                                <?= $produit['idProduit'] ?> - <?= htmlspecialchars($produit['libelleProduit']) ?> (<?= number_format($produit['prixProduit'], 2, ',', ' ') ?> €)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="pack-preview" id="packPreview">
                    <h3>Aperçu du pack</h3>
                        </br>
                    <div class="product-info">
                        <div>
                            <div class="name" id="previewParentName"></div>
                            <div style="font-size: 0.9em; color: #888;">Produit parent</div>
                        </div>
                        <div class="price" id="previewParentPrice"></div>
                    </div>
                    <div class="product-info">
                        <div>
                            <div class="name" id="previewEnfantName"></div>
                            <div style="font-size: 0.9em; color: #888;">Produit enfant</div>
                        </div>
                        <div class="price" id="previewEnfantPrice"></div>
                    </div>
                    <div class="pack-summary">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                            <span style="color: #666;">Somme des prix :</span>
                            <span id="previewSomme" style="font-weight: 600; color: #333;"></span>
                        </div>
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                            <span style="color: #666;">Remise -5% :</span>
                            <span id="previewRemise" style="font-weight: 600; color: #d00;"></span>
                        </div>
                        <div style="display: flex; justify-content: space-between; align-items: center; padding-top: 8px; border-top: 1px solid #ddd;">
                            <span style="color: #333; font-weight: 600;">Prix final du pack :</span>
                            <span id="previewFinal" style="font-weight: 700; color: #2d8659; font-size: 1.2em;"></span>
                        </div>
                    </div>
                </div>

                <button type="submit" name="modifier" style="margin-top: 30px;">Modifier le pack</button>
            </form>
        <?php endif; ?>
    </div>

    <script>
        function updatePreview() {
            const parentSelect = document.getElementById('idProduitParent');
            const enfantSelect = document.getElementById('idProduitEnfant');
            const preview = document.getElementById('packPreview');

            const parentOption = parentSelect.options[parentSelect.selectedIndex];
            const enfantOption = enfantSelect.options[enfantSelect.selectedIndex];

            if (parentOption.value && enfantOption.value && parentOption.value !== enfantOption.value) {
                const parentNom = parentOption.getAttribute('data-nom');
                const parentPrix = parseFloat(parentOption.getAttribute('data-prix'));
                const enfantNom = enfantOption.getAttribute('data-nom');
                const enfantPrix = parseFloat(enfantOption.getAttribute('data-prix'));

                document.getElementById('previewParentName').textContent = parentNom;
                document.getElementById('previewParentPrice').textContent = parentPrix.toFixed(2).replace('.', ',') + ' €';
                document.getElementById('previewEnfantName').textContent = enfantNom;
                document.getElementById('previewEnfantPrice').textContent = enfantPrix.toFixed(2).replace('.', ',') + ' €';

                const somme = parentPrix + enfantPrix;
                const remise = somme * 0.05;
                const prixFinal = somme * 0.95;

                document.getElementById('previewSomme').textContent = somme.toFixed(2).replace('.', ',') + ' €';
                document.getElementById('previewRemise').textContent = '-' + remise.toFixed(2).replace('.', ',') + ' €';
                document.getElementById('previewFinal').textContent = prixFinal.toFixed(2).replace('.', ',') + ' €';

                preview.classList.add('active');
            } else {
                preview.classList.remove('active');
            }
        }

        // Initialiser l'aperçu au chargement de la page
        document.addEventListener('DOMContentLoaded', updatePreview);
    </script>
</body>
</html>
