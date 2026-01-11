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

// Récupérer tous les produits
try {
    $sqlProduits = "SELECT idProduit, libelleProduit, prixProduit FROM PRODUIT ORDER BY libelleProduit";
    $stmtProduits = $conn->query($sqlProduits);
    $produits = $stmtProduits->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $erreur = "Erreur lors de la récupération des produits : " . htmlspecialchars($e->getMessage());
}

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajouter'])) {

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
            // Vérifier si le pack existe déjà
            $sqlCheck = "SELECT idProduitParent FROM COMPOSITION_PRODUIT 
                        WHERE idProduitParent = :idParent AND idProduitEnfant = :idEnfant";
            $stmtCheck = $conn->prepare($sqlCheck);
            $stmtCheck->execute([
                ':idParent' => $idProduitParent,
                ':idEnfant' => $idProduitEnfant
            ]);
            $packExistant = $stmtCheck->fetch(PDO::FETCH_ASSOC);
            
            if ($packExistant) {
                $erreur = "Ce pack existe déjà.";
            } else {
                // Requête d'insertion
                $sql = "INSERT INTO COMPOSITION_PRODUIT (idProduitParent, idProduitEnfant, quantiteComposition) 
                    VALUES (:idProduitParent, :idProduitEnfant, :quantiteComposition)";

                $stmt = $conn->prepare($sql);
                $stmt->execute([
                    ':idProduitParent' => $idProduitParent,
                    ':idProduitEnfant' => $idProduitEnfant,
                    ':quantiteComposition' => 1
                ]);

                $message = "Pack ajouté avec succès !";

                // Réinitialiser le formulaire
                $_POST = array();
            }

        } catch (PDOException $e) {
            $erreur = "Erreur lors de l'ajout du pack : " . htmlspecialchars($e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajouter un Pack</title>
    <!-- CSS pour les formulaires -->
    <link rel="stylesheet" href="CSS/fonctionAdmin.css">
    
    <script>
    (function() {
      var stored = null;
      try { stored = localStorage.getItem('darkMode'); } catch (e) { stored = null; }
      if (stored === 'true') {
        document.documentElement.classList.add('dark');
      }
    })();
    </script>
    
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background-color: #f4f4f4; padding: 20px; }
        .container {
            max-width: 800px; margin: 0 auto; background: white; padding: 30px;
            border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 { color: #333; margin-bottom: 10px; }
        .nav-links { margin-bottom: 20px; }
        .nav-links a {
            color: #007bff; text-decoration: none; margin-right: 15px;
        }
        .nav-links a:hover { text-decoration: underline; }
        .message { padding: 10px; margin-bottom: 20px; border-radius: 4px; }
        .success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 5px; color: #555; font-weight: bold; }
        input[type="text"], input[type="number"], textarea, select {
            width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;
        }
        textarea { resize: vertical; min-height: 100px; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        button {
            background-color: #28a745; color: white; padding: 12px 30px;
            border: none; border-radius: 4px; cursor: pointer; font-size: 16px;
        }
        button:hover { background-color: #218838; }
        .required { color: red; }
        .pack-preview {
            background: #f9f9f9; border: 1px solid #ddd; border-radius: 8px; padding: 15px;
            margin-top: 20px; display: none;
        }
        .pack-preview.active { display: block; }
        .product-info {
            display: flex; justify-content: space-between; align-items: center;
            padding: 10px; background: white; border-radius: 4px; margin-bottom: 10px;
            border: 1px solid #eee;
        }
        .product-info .name { font-weight: 600; }
        .product-info .price { color: #7cbfda; font-weight: 600; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Ajouter un Pack</h1>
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

        <form method="POST" action="">

            <div class="form-group">
                <label for="idProduitParent">Produit parent <span class="required">*</span></label>
                <select id="idProduitParent" name="idProduitParent" required onchange="updatePreview()">
                    <option value="">-- Sélectionner un produit --</option>
                    <?php foreach ($produits as $produit): ?>
                        <option value="<?= $produit['idProduit'] ?>" data-prix="<?= $produit['prixProduit'] ?>" data-nom="<?= htmlspecialchars($produit['libelleProduit']) ?>"
                            <?= (isset($_POST['idProduitParent']) && $_POST['idProduitParent'] == $produit['idProduit']) ? 'selected' : '' ?>>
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
                            <?= (isset($_POST['idProduitEnfant']) && $_POST['idProduitEnfant'] == $produit['idProduit']) ? 'selected' : '' ?>>
                            <?= $produit['idProduit'] ?> - <?= htmlspecialchars($produit['libelleProduit']) ?> (<?= number_format($produit['prixProduit'], 2, ',', ' ') ?> €)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="pack-preview" id="packPreview">
                <h3>Aperçu du pack</h3>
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
                <div style="margin-top: 15px; padding-top: 15px; border-top: 2px solid #ddd; background: #fff9e6; padding: 10px; border-radius: 4px;">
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

            <button type="submit" name="ajouter" style="margin-top: 30px;">Ajouter le pack</button>
        </form>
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
