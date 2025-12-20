<?php
session_start();
require_once './include/connect.inc.php';

// Vérifier si l'utilisateur est connecté et administrateur
if (!isset($_SESSION['acces']) || $_SESSION['acces'] !== 'oui' || $_SESSION['role'] !== 'administrateur') {
    header("Location: FormConnexion.php");
    exit();
}

$message = '';
$erreur = '';

// Récupérer les catégories
try {
    $sqlCategories = "SELECT idCategorie, libelleCate FROM CATEGORIE ORDER BY libelleCate";
    $stmtCategories = $conn->query($sqlCategories);
    $categories = $stmtCategories->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $erreur = "Erreur lors de la récupération des catégories : " . htmlspecialchars($e->getMessage());
}

// Récupérer les regroupements (pour le champ Regroupement du formulaire)
$regroupements = [];
try {
    $sqlRegroup = "SELECT idRegroupement, libelleRegroup FROM REGROUPEMENT ORDER BY libelleRegroup";
    $stmtRegroup = $conn->query($sqlRegroup);
    $regroupements = $stmtRegroup->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Ne pas écraser les autres erreurs, ajouter un message mais continuer
    $erreur = $erreur ? $erreur . ' ' : '';
    $erreur .= "Erreur lors de la récupération des regroupements : " . htmlspecialchars($e->getMessage());
}

// Traitement du formulaire de modification
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['modifier'])) {
    $idProduit = intval($_POST['idProduit']);
    $libelleProduit = trim($_POST['libelleProduit']);
    $descriptionProduit = trim($_POST['descriptionProduit']);
    $prixProduit = floatval($_POST['prixProduit']);
    $stockProduit = intval($_POST['stockProduit']);
    $poidsProduit = floatval($_POST['poidsProduit']);
    $tailleProduit = trim($_POST['tailleProduit']);
    $regionOrigine = trim($_POST['regionOrigine']);
    $photoProduit = trim($_POST['photoProduit']);
    $idCategorie = intval($_POST['idCategorie']);
    $idRegroupement = isset($_POST['idRegroupement']) ? intval($_POST['idRegroupement']) : 0;

    if (empty($libelleProduit) || empty($descriptionProduit) || $prixProduit <= 0 || $idCategorie <= 0 || $idRegroupement <= 0) {
        $erreur = "Veuillez remplir tous les champs obligatoires correctement.";
    } else {
        try {
            $sql = "UPDATE PRODUIT SET 
                    libelleProduit = :libelleProduit,
                    descriptionProduit = :descriptionProduit,
                    prixProduit = :prixProduit,
                    stockProduit = :stockProduit,
                    poidsProduit = :poidsProduit,
                    tailleProduit = :tailleProduit,
                    regionOrigine = :regionOrigine,
                    photoProduit = :photoProduit,
                    idCategorie = :idCategorie,
                    idRegroupement = :idRegroupement
                    WHERE idProduit = :idProduit";
            
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                ':libelleProduit' => $libelleProduit,
                ':descriptionProduit' => $descriptionProduit,
                ':prixProduit' => $prixProduit,
                ':stockProduit' => $stockProduit,
                ':poidsProduit' => $poidsProduit,
                ':tailleProduit' => $tailleProduit,
                ':regionOrigine' => $regionOrigine,
                ':photoProduit' => $photoProduit,
                ':idCategorie' => $idCategorie,
                ':idProduit' => $idProduit,
                ':idRegroupement' => $idRegroupement
            ]);
            
            $message = "Produit modifié avec succès !";
        } catch (PDOException $e) {
            $erreur = "Erreur lors de la modification du produit : " . htmlspecialchars($e->getMessage());
        }
    }
}

// Vérifier si l'ID du produit est passé dans l'URL
if (isset($_GET['idProduit'])) {
    $idProduit = intval($_GET['idProduit']);

    // Requête pour récupérer les détails du produit
    $sql = "SELECT p.*, 
                   c.libelleCate AS sousLibelleCate, 
                   pc.libelleCate AS parentLibelleCate
            FROM PRODUIT p
            LEFT JOIN CATEGORIE c ON p.idCategorie = c.idCategorie
            LEFT JOIN CATEGORIE pc ON c.idCategorieParent = pc.idCategorie
            WHERE p.idProduit = :idProduit";
    
    $pdostat = $conn->prepare($sql);
    $pdostat->bindParam(':idProduit', $idProduit, PDO::PARAM_INT);
    $pdostat->execute();

    // Vérifier si le produit existe
    if ($ligne = $pdostat->fetch()) {
        // Récupérer les informations du produit
        $libelleProduit = htmlspecialchars($ligne['libelleProduit']);
        $descriptionProduit = htmlspecialchars($ligne['descriptionProduit']);
        $prixProduit = $ligne['prixProduit'];
        $stockProduit = $ligne['stockProduit'];
        $photoProduit = htmlspecialchars($ligne['photoProduit']);
        $idCategorie = $ligne['idCategorie'];
        $tailleProduit = htmlspecialchars($ligne['tailleProduit']);
        $poidsProduit = $ligne['poidsProduit'];
        $regionOrigine = htmlspecialchars($ligne['regionOrigine']);
        $categorie = htmlspecialchars($ligne['sousLibelleCate']);
        $idRegroupement = $ligne['idRegroupement'];
        
    } else {
        // Si le produit n'existe pas
        echo "<p>Produit non trouvé.</p>";
        exit;
    }
} else {
    // Si l'ID n'est pas défini dans l'URL
    echo "<p>Produit non défini.</p>";
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier un Produit</title>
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
            background-color: #007bff; color: white; padding: 12px 30px;
            border: none; border-radius: 4px; cursor: pointer; font-size: 16px;
        }
        button:hover { background-color: #0056b3; }
        .required { color: red; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Modifier un Produit</h1>
        <div class="nav-links">
            <a href="ConsoleAdmin.php">← Retour à la console</a> 
            <a href="gestionProduit.php">Gestion des produits →</a>
        </div>

        <?php if ($message): ?>
            <div class="message success"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <?php if ($erreur): ?>
            <div class="message error"><?= htmlspecialchars($erreur) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <input type="hidden" name="idProduit" value="<?= $idProduit ?>">

            <div class="form-group">
                <label for="libelleProduit">Nom du produit <span class="required">*</span></label>
                <input type="text" id="libelleProduit" name="libelleProduit" required 
                    value="<?= $libelleProduit ?>">
            </div>

            <div class="form-group">
                <label for="descriptionProduit">Description <span class="required">*</span></label>
                <textarea id="descriptionProduit" name="descriptionProduit" required><?= $descriptionProduit ?></textarea>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="prixProduit">Prix (€) <span class="required">*</span></label>
                    <input type="number" step="0.01" id="prixProduit" name="prixProduit" required 
                        value="<?= $prixProduit ?>">
                </div>

                <div class="form-group">
                    <label for="stockProduit">Stock</label>
                    <input type="number" id="stockProduit" name="stockProduit" 
                        value="<?= $stockProduit ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="poidsProduit">Poids (kg)</label>
                    <input type="number" step="0.01" id="poidsProduit" name="poidsProduit" 
                        value="<?= $poidsProduit ?>">
                </div>

                <div class="form-group">
                    <label for="tailleProduit">Taille</label>
                    <input type="text" id="tailleProduit" name="tailleProduit" 
                        value="<?= $tailleProduit ?>">
                </div>
            </div>

            <div class="form-group">
                <label for="regionOrigine">Région d'origine</label>
                <input type="text" id="regionOrigine" name="regionOrigine" 
                    value="<?= $regionOrigine ?>">
            </div>

            <div class="form-group">
                <label for="photoProduit">Photo (URL ou nom du fichier)</label>
                <input type="text" id="photoProduit" name="photoProduit" 
                    value="<?= $photoProduit ?>">
            </div>

            <div class="form-group">
                <label for="idCategorie">Catégorie <span class="required">*</span></label>
                <select id="idCategorie" name="idCategorie" required>
                    <option value="">-- Sélectionner --</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['idCategorie'] ?>" 
                            <?= ($idCategorie == $cat['idCategorie']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['libelleCate']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="idRegroupement">Regroupement <span class="required">*</span></label>
                    <select id="idRegroupement" name="idRegroupement" required>
                        <option value="">-- Sélectionner --</option>
                        <?php foreach ($regroupements as $rg): ?>
                            <option value="<?= $rg['idRegroupement'] ?>" 
                                <?= ($idRegroupement == $rg['idRegroupement']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($rg['libelleRegroup']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <button type="submit" name="modifier">Modifier le produit</button>
        </form>
    </div>
</body>
</html>