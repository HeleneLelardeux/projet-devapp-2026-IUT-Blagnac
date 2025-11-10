package gestclub;

import java.io.IOException;

import gestclub.view.ConfigOrdonnanceurController;
import javafx.application.Application;
import javafx.fxml.FXMLLoader;
import javafx.stage.Stage;
import javafx.scene.Scene;
import javafx.scene.layout.BorderPane;

public class GestClubApp extends Application {
    
    private BorderPane rootPane;
    private Stage primaryStage;
    
    @Override
    public void start(Stage primaryStage) {
        this.primaryStage = primaryStage;
        
        try {
            FXMLLoader loader = new FXMLLoader();
            loader.setLocation(GestClubApp.class.getResource("view/ConfigOrdonnanceur.fxml"));
            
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
    
    @Override
    public void stop() throws Exception {
        this.primaryStage.close();
    }
    
    public static void main2(String[] args) {
        launch(args);
    }
}