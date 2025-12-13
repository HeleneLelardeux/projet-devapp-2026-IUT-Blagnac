package javadevapp;

import java.io.IOException;
// import javadevapp.view.ConfigOrdonnanceurController;
import javafx.application.Application;
import javafx.fxml.FXMLLoader;
import javafx.stage.Stage;
import javafx.scene.Scene;
import javafx.scene.layout.BorderPane;

/**
 * ═══════════════════════════════════════════════════════════════════
 * APPLICATION JAVAFX PRINCIPALE
 * ═══════════════════════════════════════════════════════════════════
 * 
 * Fichier: JavaDevApp.java
 * Rôle: Classe principale JavaFX qui initialise l'interface graphique
 * 
 * DESCRIPTION:
 * Cette classe hérite de Application JavaFX et orchestre le démarrage
 * de l'interface utilisateur. Elle charge le fichier FXML qui définit
 * la structure visuelle et crée la fenêtre principale.
 * 
 * FLUX DE DÉMARRAGE:
 * 1. main() lance l'application JavaFX
 * 2. start() est appelé automatiquement par JavaFX
 * 3. Chargement de ConfigOrdonnanceur.fxml
 * 4. Création de la Scene et affichage de la Stage
 * 
 * FICHIERS CHARGÉS:
 * - ConfigOrdonnanceur.fxml (structure UI)
 * - ConfigOrdonnanceurController.java (logique UI, lié automatiquement)
 * 
 * INTERACTION:
 * Main.main() → launch() → start() → charge FXML → affiche fenêtre
 * 
 * ═══════════════════════════════════════════════════════════════════
 */
public class JavaDevApp extends Application {
    
    private BorderPane rootPane;
    private Stage primaryStage;
    
    /**
     * Démarre et charge l'interface graphique de l'application
     * 
     * @param primaryStage fenêtre principale de l'app
     */
    @Override
    public void start(Stage primaryStage) {
        this.primaryStage = primaryStage;
        
        try {
            FXMLLoader loader = new FXMLLoader();
            loader.setLocation(JavaDevApp.class.getResource("view/ConfigOrdonnanceur.fxml"));
            
            this.rootPane = loader.load();
            
            Scene scene = new Scene(rootPane);
            
            primaryStage.setTitle("Configuration Ordonnanceur de Processus");
            primaryStage.setScene(scene);
            primaryStage.show();
            
        } catch (IOException e) {
            System.out.println("Erreur de chargement de l'interface : " + e.getMessage());
            e.printStackTrace();
            System.exit(1);
        }
    }
    
    /**
     * Ferme proprement l'app
     * 
     * @throws Exception si une erreur apparaît lors de la fermeture
     */
    @Override
    public void stop() throws Exception {
        this.primaryStage.close();
    }
    
    /**
     * Démarrage de l'application
     * 
     * @param args les arguments de ligne de commande
     */
    public static void main(String[] args) {
        launch(args);
    }
}