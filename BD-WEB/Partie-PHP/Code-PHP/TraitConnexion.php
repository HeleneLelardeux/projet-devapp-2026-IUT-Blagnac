<?php
session_start();
require_once './include/connect.inc.php';

// Récup les données du form
$login = isset($_POST["login"]) ? trim($_POST["login"]) : '';
$password = isset($_POST["password"]) ? trim($_POST["password"]) : '';

if (isset($_POST['Envoi'])) {
    try {
        // Vérif si le client existe dans la BD
        $sql = "SELECT idUser, mdpUser, emailUser, roleUser FROM UTILISATEUR WHERE emailUser = :emailUser";
        $stmt = $conn->prepare($sql);
        $stmt->execute([':emailUser' => $login]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['mdpUser'])) {
            
            $_SESSION["acces"] = 'oui';
            $_SESSION["nom"] = htmlspecialchars($user['emailUser']);
            $_SESSION["role"] = $user['roleUser'];

            if (!empty($_POST['SeSouvenir'])) {
                setcookie("CookieArcania", $user['emailUser'], time() + 60 * 60, "/");
            }

            // Synchronisation du panier session vers la base si panier non vide
            if (!empty($_SESSION['panier'])) {
                // Récupérer l'idClient
                $sqlClient = "SELECT idClient FROM CLIENT WHERE idUser = :idUser";
                $stmtClient = $conn->prepare($sqlClient);
                $stmtClient->execute([':idUser' => $user['idUser']]);
                $client = $stmtClient->fetch(PDO::FETCH_ASSOC);
                if ($client) {
                    $idClient = $client['idClient'];
                    // Créer la commande
                    $sqlMaxCommande = "SELECT MAX(idCommande) as maxId FROM COMMANDE";
                    $stmtMaxCommande = $conn->prepare($sqlMaxCommande);
                    $stmtMaxCommande->execute();
                    $rowMaxCommande = $stmtMaxCommande->fetch(PDO::FETCH_ASSOC);
                    $newIdCommande = ($rowMaxCommande && $rowMaxCommande['maxId']) ? $rowMaxCommande['maxId'] + 1 : 1;
                    $sqlInsertCommande = "INSERT INTO COMMANDE (idCommande, dateCommande, statutCommande, modeLivraison, montantHT, montantTVA, montantTotal, tauxTVA, idClient) VALUES (:idCommande, NOW(), 'A payé', 'Domicile', 0, 0, 0, 0.20, :idClient)";
                    $stmtInsertCommande = $conn->prepare($sqlInsertCommande);
                    $stmtInsertCommande->execute([':idCommande' => $newIdCommande, ':idClient' => $idClient]);
                    // Créer les lignes de commande
                    $sqlMaxLigne = "SELECT MAX(idLigneCommande) as maxId FROM LIGNE_COMMANDE";
                    $stmtMaxLigne = $conn->prepare($sqlMaxLigne);
                    $stmtMaxLigne->execute();
                    $rowMaxLigne = $stmtMaxLigne->fetch(PDO::FETCH_ASSOC);
                    $nextIdLigne = ($rowMaxLigne && $rowMaxLigne['maxId']) ? $rowMaxLigne['maxId'] + 1 : 1;
                    foreach ($_SESSION['panier'] as $item) {
                        $sousTotal = $item['quantite'] * $item['prixProduit'];
                        $sqlInsertLigne = "INSERT INTO LIGNE_COMMANDE (idLigneCommande, idCommande, idProduit, quantite, prixUnitaire, sousTotal) VALUES (:idLigneCommande, :idCommande, :idProduit, :quantite, :prixUnitaire, :sousTotal)";
                        $stmtInsertLigne = $conn->prepare($sqlInsertLigne);
                        $stmtInsertLigne->execute([
                            ':idLigneCommande' => $nextIdLigne++, 
                            ':idCommande' => $newIdCommande,
                            ':idProduit' => $item['idProduit'],
                            ':quantite' => $item['quantite'],
                            ':prixUnitaire' => $item['prixProduit'],
                            ':sousTotal' => $sousTotal
                        ]);
                    }
                    // Optionnel : vider le panier session
                    // $_SESSION['panier'] = [];
                }
            }

            if ($user['roleUser'] === 'administrateur') {
                header("Location: ConsoleAdmin.php");
                exit();
            }
            
            // Redirection personnalisée si le paramètre 'redirect' est présent
            if (!empty($_POST['redirect']) && $_POST['redirect'] === 'gestionPanier') {
                header("Location: GestionPanier.php");
                exit();
            }
            
            // Redirection personnalisée si une page était demandée avant connexion
            if (!empty($_SESSION['redirect_after_login'])) {
                $redirect = $_SESSION['redirect_after_login'];
                unset($_SESSION['redirect_after_login']);
                header("Location: $redirect");
                exit();
            }
            header("Location: index.php");
            exit();
        } else {
            $message = "Erreur sur vos identifiants, veuillez réessayer.";
            header("Location: FormConnexion.php?msgErreur=" . urlencode($message));
            exit();
        }
    } catch (PDOException $e) {
        $message = "Erreur lors de la connexion : " . htmlspecialchars($e->getMessage());
        header("Location: FormConnexion.php?msgErreur=" . urlencode($message));
        exit();
    }
} else {
    header("Location: FormConnexion.php");
    exit();
}