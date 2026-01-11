<?php
    $host = "localhost";
    try {
        // Connexion pour l'IUT
        $testConn = new PDO(
            "mysql:host=$host;dbname=R2025MYSAE3011;charset=UTF8", 
            'R2025MYSAE3011', 
            'nujXd8tM83G45J!', 
            [PDO::ATTR_ERRMODE=> PDO::ERRMODE_EXCEPTION]
        );
        $testConn = null;
    } catch (PDOException $e) {
        $host = "db";
    }

    // Connexion en local
    try {
        $conn = new PDO(
            "mysql:host=$host;dbname=R2025MYSAE3011;charset=UTF8", 
            'R2025MYSAE3011', 
            'nujXd8tM83G45J!', 
            [PDO::ATTR_ERRMODE=> PDO::ERRMODE_EXCEPTION]);
        }
    catch (PDOException $e) { 
        echo "Erreur: ".$e->getMessage()."<br>" ;
        die() ;
    }

    // Reconnexion automatique via cookie "Se souvenir de moi"
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!isset($_SESSION['nom']) && isset($_COOKIE['CookieArcania'])) {
        $emailCookie = $_COOKIE['CookieArcania'];
        $sqlCookie = "SELECT emailUser, roleUser FROM UTILISATEUR WHERE emailUser = :email";
        $stmtCookie = $conn->prepare($sqlCookie);
        $stmtCookie->execute([':email' => $emailCookie]);
        $userCookie = $stmtCookie->fetch(PDO::FETCH_ASSOC);
        if ($userCookie) {
            $_SESSION["acces"] = 'oui';
            $_SESSION["nom"] = htmlspecialchars($userCookie['emailUser']);
            $_SESSION["role"] = $userCookie['roleUser'];
        }
    }
?>
