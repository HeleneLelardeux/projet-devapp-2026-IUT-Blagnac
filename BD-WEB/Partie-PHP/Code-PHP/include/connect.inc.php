<?php
    try {
        $conn = new PDO(
            'mysql:host=localhost;dbname=R2025MYSAE3011;charset=UTF8', 
            'R2025MYSAE3011', 
            'nujXd8tM83G45J!', 
            [PDO::ATTR_ERRMODE=> PDO::ERRMODE_EXCEPTION]);
        }
    catch (PDOException $e) { 
        echo "Erreur: ".$e->getMessage()."<br>" ;
        die() ;
    }
?>
