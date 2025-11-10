package gestclub.view;

import java.io.File;
import java.net.URL;
import java.util.ResourceBundle;

import gestclub.model.ConfigOrdonnanceur;
import javafx.fxml.FXML;
import javafx.fxml.Initializable;
import javafx.scene.control.Alert;
import javafx.scene.control.Alert.AlertType;
import javafx.scene.control.CheckBox;
import javafx.scene.control.Label;
import javafx.scene.control.TextField;
import javafx.stage.FileChooser;

public class ConfigOrdonnanceurController implements Initializable {
    
    @FXML
    private Label cheminProcess;
    @FXML
    private Label cheminDescProcess;
    @FXML
    private Label cheminResult;
    @FXML
    private Label cheminBackupMetrique;
    
    @FXML
    private CheckBox temp1;
    @FXML
    private CheckBox temp2;
    @FXML
    private CheckBox temp3;
    @FXML
    private CheckBox temp4;
    
    @FXML
    private TextField txtQuantum;
    
    private ConfigOrdonnanceur config;
    
    public ConfigOrdonnanceurController() {
        this.config = new ConfigOrdonnanceur();
    }
    
    @Override
    public void initialize(URL location, ResourceBundle resources) {
        cheminProcess.setText("Aucun fichier sélectionné");
        cheminDescProcess.setText("Aucun fichier sélectionné");
        cheminResult.setText("Aucun fichier sélectionné");
        cheminBackupMetrique.setText("Aucun fichier sélectionné");
        
        txtQuantum.setDisable(true);
        
        temp4.selectedProperty().addListener((obs, oldVal, newVal) -> {
            txtQuantum.setDisable(!newVal);
            if (!newVal) {
                txtQuantum.clear();
            }
        });
    }
    
    @FXML
    private void actionChoisirProcessus() {
        FileChooser fileChooser = new FileChooser();
        fileChooser.setTitle("Sélectionner le fichier des processus");
        fileChooser.getExtensionFilters().add(
            new FileChooser.ExtensionFilter("Fichiers CSV", "*.csv")
        );
        
        File file = fileChooser.showOpenDialog(cheminProcess.getScene().getWindow());
        if (file != null) {
            config.setFichierProcessus(file.getAbsolutePath());
            cheminProcess.setText(file.getAbsolutePath());
        }
    }
    
    @FXML
    private void actionChoisirRessources() {
        FileChooser fileChooser = new FileChooser();
        fileChooser.setTitle("Sélectionner le fichier des ressources");
        fileChooser.getExtensionFilters().add(
            new FileChooser.ExtensionFilter("Fichiers texte", "*.txt", "*.csv")
        );
        
        File file = fileChooser.showOpenDialog(cheminDescProcess.getScene().getWindow());
        if (file != null) {
            config.setFichierRessources(file.getAbsolutePath());
            cheminDescProcess.setText(file.getAbsolutePath());
        }
    }
    
    @FXML
    private void actionChoisirResultats() {
        FileChooser fileChooser = new FileChooser();
        fileChooser.setTitle("Sélectionner le fichier de sortie des résultats");
        fileChooser.getExtensionFilters().add(
            new FileChooser.ExtensionFilter("Fichiers texte", "*.txt", "*.csv")
        );
        
        File file = fileChooser.showSaveDialog(cheminResult.getScene().getWindow());
        if (file != null) {
            config.setFichierResultats(file.getAbsolutePath());
            cheminResult.setText(file.getAbsolutePath());
        }
    }
    
    @FXML
    private void actionChoisirMetriques() {
        FileChooser fileChooser = new FileChooser();
        fileChooser.setTitle("Sélectionner le fichier de sortie des métriques");
        fileChooser.getExtensionFilters().add(
            new FileChooser.ExtensionFilter("Fichiers texte", "*.txt", "*.csv")
        );
        
        File file = fileChooser.showSaveDialog(cheminBackupMetrique.getScene().getWindow());
        if (file != null) {
            config.setFichierMetriques(file.getAbsolutePath());
            cheminBackupMetrique.setText(file.getAbsolutePath());
        }
    }
    
    @FXML
    private void actionSauvegarder() {
        String erreurs = validerConfiguration();
        
        if (!erreurs.isEmpty()) {
            Alert alert = new Alert(AlertType.ERROR);
            alert.setTitle("Configuration incomplète");
            alert.setHeaderText("Veuillez corriger les erreurs suivantes :");
            alert.setContentText(erreurs);
            alert.showAndWait();
        } else {
            // Construire la chaîne des algorithmes sélectionnés
            StringBuilder algos = new StringBuilder();
            if (temp1.isSelected()) algos.append("placeholder1,");
            if (temp2.isSelected()) algos.append("placeholder2,");
            if (temp3.isSelected()) algos.append("placeholder3,");
            if (temp4.isSelected()) algos.append("placeholder4,");
            
            if (algos.length() > 0) {
                algos.setLength(algos.length() - 1); // Supprimer la dernière virgule
                config.setAlgorithme(algos.toString());
            }
            
            // Gérer le quantum
            if (temp4.isSelected() && !txtQuantum.getText().isEmpty()) {
                try {
                    config.setQuantum(Integer.parseInt(txtQuantum.getText()));
                } catch (NumberFormatException e) {
                    config.setQuantum(null);
                }
            }
            
            Alert alert = new Alert(AlertType.INFORMATION);
            alert.setTitle("Configuration enregistrée");
            alert.setHeaderText("La configuration a été enregistrée avec succès");
            alert.setContentText(
                "Fichier processus : " + config.getFichierProcessus() + "\n" +
                "Fichier ressources : " + config.getFichierRessources() + "\n" +
                "Fichier résultats : " + config.getFichierResultats() + "\n" +
                "Fichier métriques : " + config.getFichierMetriques() + "\n" +
                "Algorithmes : " + config.getAlgorithme() + "\n" +
                (config.getQuantum() != null ? "Quantum : " + config.getQuantum() : "")
            );
            alert.showAndWait();
        }
    }
    
    private String validerConfiguration() {
        StringBuilder erreurs = new StringBuilder();
        
        if (config.getFichierProcessus().isEmpty()) {
            erreurs.append("- Veuillez sélectionner le fichier des processus\n");
        }
        
        if (config.getFichierRessources().isEmpty()) {
            erreurs.append("- Veuillez sélectionner le fichier des ressources\n");
        }
        
        if (config.getFichierResultats().isEmpty()) {
            erreurs.append("- Veuillez sélectionner le fichier de sortie des résultats\n");
        }
        
        if (config.getFichierMetriques().isEmpty()) {
            erreurs.append("- Veuillez sélectionner le fichier de sortie des métriques\n");
        }
        
        if (!temp1.isSelected() && !temp2.isSelected() && 
            !temp3.isSelected() && !temp4.isSelected()) {
            erreurs.append("- Veuillez sélectionner au moins un algorithme d'ordonnancement\n");
        }
        
        if (temp4.isSelected()) {
            if (txtQuantum.getText().isEmpty()) {
                erreurs.append("- Veuillez spécifier un quantum pour l'algorithme palceholder4 (le round robin(?))\n");
            } else {
                try {
                    int quantum = Integer.parseInt(txtQuantum.getText());
                    if (quantum <= 0) {
                        erreurs.append("- Le quantum doit être un entier positif\n");
                    }
                } catch (NumberFormatException e) {
                    erreurs.append("- Le quantum doit être un nombre entier valide\n");
                }
            }
        }
        
        return erreurs.toString();
    }
    
    public ConfigOrdonnanceur getConfig() {
        return config;
    }
}
