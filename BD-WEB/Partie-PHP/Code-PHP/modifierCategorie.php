<?php
session_start();
require_once './include/connect.inc.php';

if (!isset($_SESSION['acces']) || $_SESSION['acces'] !== 'oui' || $_SESSION['role'] !== 'administrateur') {
    header("Location: FormConnexion.php?msgErreur=" . urlencode("Accès refusé. Veuillez vous connecter en tant qu'administrateur."));
    exit();
}

if (!isset($_GET['idCategorie']) || !is_numeric($_GET['idCategorie'])) {
    header("Location: gestionCategorie.php");
    exit();
}

$idCategorie = intval($_GET['idCategorie']);
$message = '';
$erreur = '';

// Récupérer la catégorie à modifier
try {
    $stmt = $conn->prepare("SELECT * FROM CATEGORIE WHERE idCategorie = :idCategorie");
    $stmt->execute([':idCategorie' => $idCategorie]);
    $categorie = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$categorie) {
        header("Location: gestionCategorie.php");
        exit();
    }
} catch (PDOException $e) {
    $erreur = "Erreur lors de la récupération : " . htmlspecialchars($e->getMessage());
}

// Récupérer les catégories existantes pour le parent (hors celle en cours d'édition)
try {
    $stmt = $conn->prepare("SELECT idCategorie, libelleCate FROM CATEGORIE WHERE idCategorie != :idCategorie ORDER BY libelleCate");
    $stmt->execute([':idCategorie' => $idCategorie]);
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $categories = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $libelleCate = trim($_POST['libelleCate'] ?? '');
    $descriptionCate = trim($_POST['descriptionCate'] ?? '');
    $idCategorieParent = !empty($_POST['idCategorieParent']) ? intval($_POST['idCategorieParent']) : null;
    $ancienParent = $categorie['idCategorieParent'];
    $ancienId = $categorie['idCategorie'];

    if ($libelleCate === '') {
        $erreur = "Le nom de la catégorie est obligatoire.";
    } else {
        try {
            $idCategorie = $ancienId;
            $parentChange = ($idCategorieParent != $ancienParent);
            if ($parentChange) {
                // Détermination du nouvel idCategorie selon la règle métier
                if (empty($idCategorieParent)) {
                    // Catégorie racine : id <= 1000
                    $sql = "SELECT MIN(t.id) AS nextId FROM (SELECT n AS id FROM (
                        SELECT 1000 - ROW_NUMBER() OVER (ORDER BY n) + 1 AS n FROM (
                            SELECT 1 AS n UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9 UNION ALL SELECT 10
                            UNION ALL SELECT 11 UNION ALL SELECT 12 UNION ALL SELECT 13 UNION ALL SELECT 14 UNION ALL SELECT 15 UNION ALL SELECT 16 UNION ALL SELECT 17 UNION ALL SELECT 18 UNION ALL SELECT 19 UNION ALL SELECT 20
                            UNION ALL SELECT 21 UNION ALL SELECT 22 UNION ALL SELECT 23 UNION ALL SELECT 24 UNION ALL SELECT 25 UNION ALL SELECT 26 UNION ALL SELECT 27 UNION ALL SELECT 28 UNION ALL SELECT 29 UNION ALL SELECT 30
                            UNION ALL SELECT 31 UNION ALL SELECT 32 UNION ALL SELECT 33 UNION ALL SELECT 34 UNION ALL SELECT 35 UNION ALL SELECT 36 UNION ALL SELECT 37 UNION ALL SELECT 38 UNION ALL SELECT 39 UNION ALL SELECT 40
                            UNION ALL SELECT 41 UNION ALL SELECT 42 UNION ALL SELECT 43 UNION ALL SELECT 44 UNION ALL SELECT 45 UNION ALL SELECT 46 UNION ALL SELECT 47 UNION ALL SELECT 48 UNION ALL SELECT 49 UNION ALL SELECT 50
                            UNION ALL SELECT 51 UNION ALL SELECT 52 UNION ALL SELECT 53 UNION ALL SELECT 54 UNION ALL SELECT 55 UNION ALL SELECT 56 UNION ALL SELECT 57 UNION ALL SELECT 58 UNION ALL SELECT 59 UNION ALL SELECT 60
                            UNION ALL SELECT 61 UNION ALL SELECT 62 UNION ALL SELECT 63 UNION ALL SELECT 64 UNION ALL SELECT 65 UNION ALL SELECT 66 UNION ALL SELECT 67 UNION ALL SELECT 68 UNION ALL SELECT 69 UNION ALL SELECT 70
                            UNION ALL SELECT 71 UNION ALL SELECT 72 UNION ALL SELECT 73 UNION ALL SELECT 74 UNION ALL SELECT 75 UNION ALL SELECT 76 UNION ALL SELECT 77 UNION ALL SELECT 78 UNION ALL SELECT 79 UNION ALL SELECT 80
                            UNION ALL SELECT 81 UNION ALL SELECT 82 UNION ALL SELECT 83 UNION ALL SELECT 84 UNION ALL SELECT 85 UNION ALL SELECT 86 UNION ALL SELECT 87 UNION ALL SELECT 88 UNION ALL SELECT 89 UNION ALL SELECT 90
                            UNION ALL SELECT 91 UNION ALL SELECT 92 UNION ALL SELECT 93 UNION ALL SELECT 94 UNION ALL SELECT 95 UNION ALL SELECT 96 UNION ALL SELECT 97 UNION ALL SELECT 98 UNION ALL SELECT 99 UNION ALL SELECT 100
                        ) AS numbers
                    ) AS seq
                    WHERE n BETWEEN 1 AND 1000
                    ) t
                    LEFT JOIN CATEGORIE c ON t.id = c.idCategorie
                    WHERE c.idCategorie IS NULL";
                    $stmt = $conn->query($sql);
                    $row = $stmt->fetch(PDO::FETCH_ASSOC);
                    $idCategorie = $row['nextId'] ?? null;
                } else if ($idCategorieParent <= 1000) {
                    // Catégorie de niveau 2 : 1001 <= id <= 1100
                    $sql = "SELECT MIN(t.id) AS nextId FROM (SELECT n AS id FROM (
                        SELECT 1100 - ROW_NUMBER() OVER (ORDER BY n) + 1 AS n FROM (
                            SELECT 1 AS n UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9 UNION ALL SELECT 10
                            UNION ALL SELECT 11 UNION ALL SELECT 12 UNION ALL SELECT 13 UNION ALL SELECT 14 UNION ALL SELECT 15 UNION ALL SELECT 16 UNION ALL SELECT 17 UNION ALL SELECT 18 UNION ALL SELECT 19 UNION ALL SELECT 20
                            UNION ALL SELECT 21 UNION ALL SELECT 22 UNION ALL SELECT 23 UNION ALL SELECT 24 UNION ALL SELECT 25 UNION ALL SELECT 26 UNION ALL SELECT 27 UNION ALL SELECT 28 UNION ALL SELECT 29 UNION ALL SELECT 30
                            UNION ALL SELECT 31 UNION ALL SELECT 32 UNION ALL SELECT 33 UNION ALL SELECT 34 UNION ALL SELECT 35 UNION ALL SELECT 36 UNION ALL SELECT 37 UNION ALL SELECT 38 UNION ALL SELECT 39 UNION ALL SELECT 40
                            UNION ALL SELECT 41 UNION ALL SELECT 42 UNION ALL SELECT 43 UNION ALL SELECT 44 UNION ALL SELECT 45 UNION ALL SELECT 46 UNION ALL SELECT 47 UNION ALL SELECT 48 UNION ALL SELECT 49 UNION ALL SELECT 50
                            UNION ALL SELECT 51 UNION ALL SELECT 52 UNION ALL SELECT 53 UNION ALL SELECT 54 UNION ALL SELECT 55 UNION ALL SELECT 56 UNION ALL SELECT 57 UNION ALL SELECT 58 UNION ALL SELECT 59 UNION ALL SELECT 60
                            UNION ALL SELECT 61 UNION ALL SELECT 62 UNION ALL SELECT 63 UNION ALL SELECT 64 UNION ALL SELECT 65 UNION ALL SELECT 66 UNION ALL SELECT 67 UNION ALL SELECT 68 UNION ALL SELECT 69 UNION ALL SELECT 70
                            UNION ALL SELECT 71 UNION ALL SELECT 72 UNION ALL SELECT 73 UNION ALL SELECT 74 UNION ALL SELECT 75 UNION ALL SELECT 76 UNION ALL SELECT 77 UNION ALL SELECT 78 UNION ALL SELECT 79 UNION ALL SELECT 80
                            UNION ALL SELECT 81 UNION ALL SELECT 82 UNION ALL SELECT 83 UNION ALL SELECT 84 UNION ALL SELECT 85 UNION ALL SELECT 86 UNION ALL SELECT 87 UNION ALL SELECT 88 UNION ALL SELECT 89 UNION ALL SELECT 90
                            UNION ALL SELECT 91 UNION ALL SELECT 92 UNION ALL SELECT 93 UNION ALL SELECT 94 UNION ALL SELECT 95 UNION ALL SELECT 96 UNION ALL SELECT 97 UNION ALL SELECT 98 UNION ALL SELECT 99 UNION ALL SELECT 100
                        ) AS numbers
                    ) AS seq
                    WHERE n BETWEEN 1001 AND 1100
                    ) t
                    LEFT JOIN CATEGORIE c ON t.id = c.idCategorie
                    WHERE c.idCategorie IS NULL";
                    $stmt = $conn->query($sql);
                    $row = $stmt->fetch(PDO::FETCH_ASSOC);
                    $idCategorie = $row['nextId'] ?? null;
                } else if ($idCategorieParent >= 1001 && $idCategorieParent <= 1100) {
                    // Catégorie de niveau 3 : id > 1100
                    $sql = "SELECT COALESCE(MAX(idCategorie), 1100) + 1 AS nextId FROM CATEGORIE WHERE idCategorie > 1100";
                    $stmt = $conn->query($sql);
                    $row = $stmt->fetch(PDO::FETCH_ASSOC);
                    $idCategorie = $row['nextId'] ?? 1101;
                } else {
                    $idCategorie = null;
                }
            }
            if (!$idCategorie) {
                $erreur = "Impossible de déterminer un nouvel ID pour la catégorie (plage épuisée ?).";
            } else {
                // Si l'id change, il faut supprimer l'ancienne entrée et en créer une nouvelle
                if ($parentChange && $idCategorie != $ancienId) {
                    $sql = "DELETE FROM CATEGORIE WHERE idCategorie = :ancienId";
                    $stmt = $conn->prepare($sql);
                    $stmt->execute([':ancienId' => $ancienId]);
                    $sql = "INSERT INTO CATEGORIE (idCategorie, libelleCate, descriptionCate, idCategorieParent) VALUES (:idCategorie, :libelleCate, :descriptionCate, :idCategorieParent)";
                    $stmt = $conn->prepare($sql);
                    $stmt->execute([
                        ':idCategorie' => $idCategorie,
                        ':libelleCate' => $libelleCate,
                        ':descriptionCate' => $descriptionCate,
                        ':idCategorieParent' => $idCategorieParent
                    ]);
                } else {
                    $sql = "UPDATE CATEGORIE SET libelleCate = :libelleCate, descriptionCate = :descriptionCate, idCategorieParent = :idCategorieParent WHERE idCategorie = :idCategorie";
                    $stmt = $conn->prepare($sql);
                    $stmt->execute([
                        ':libelleCate' => $libelleCate,
                        ':descriptionCate' => $descriptionCate,
                        ':idCategorieParent' => $idCategorieParent,
                        ':idCategorie' => $idCategorie
                    ]);
                }
                $message = "Catégorie modifiée avec succès ! (ID : $idCategorie)";
                // Recharger la catégorie
                $stmt = $conn->prepare("SELECT * FROM CATEGORIE WHERE idCategorie = :idCategorie");
                $stmt->execute([':idCategorie' => $idCategorie]);
                $categorie = $stmt->fetch(PDO::FETCH_ASSOC);
            }
        } catch (PDOException $e) {
            $erreur = "Erreur lors de la modification : " . htmlspecialchars($e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier une Catégorie</title>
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
        input[type="text"], textarea, select {
            width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;
        }
        textarea { resize: vertical; min-height: 100px; }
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
        <h1>Modifier une Catégorie</h1>
        <div class="nav-links">
            <a href="ConsoleAdmin.php">← Retour à la console</a>
            <a href="gestionCategorie.php">Gestion des catégories →</a>
        </div>

        <?php if ($message): ?>
            <div class="message success"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <?php if ($erreur): ?>
            <div class="message error"><?= htmlspecialchars($erreur) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label for="libelleCate">Nom de la catégorie <span class="required">*</span></label>
                <input type="text" name="libelleCate" id="libelleCate" required value="<?= htmlspecialchars($categorie['libelleCate']) ?>">
            </div>
            <div class="form-group">
                <label for="descriptionCate">Description</label>
                <textarea name="descriptionCate" id="descriptionCate"><?= htmlspecialchars($categorie['descriptionCate']) ?></textarea>
            </div>
            <div class="form-group">
                <label for="idCategorieParent">Catégorie parente</label>
                <select name="idCategorieParent" id="idCategorieParent">
                    <option value="">Aucune</option>
                    <?php foreach ($categories as $cat): ?>
                        <?php if ($cat['idCategorie'] <= 1100): ?>
                            <option value="<?= $cat['idCategorie'] ?>" <?= ($categorie['idCategorieParent'] == $cat['idCategorie']) ? 'selected' : '' ?>><?= htmlspecialchars($cat['libelleCate']) ?></option>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn-modifier">Enregistrer</button>
        </form>
    </div>
</body>
</html>
