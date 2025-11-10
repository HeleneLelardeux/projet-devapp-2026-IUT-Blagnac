package javadevapp.view;

import java.awt.Desktop;
import java.io.BufferedReader;
import java.io.BufferedWriter;
import java.io.File;
import java.io.IOException;
import java.io.InputStream;
import java.net.URISyntaxException;
import java.net.URL;
import java.nio.charset.StandardCharsets;
import java.nio.file.Files;
import java.nio.file.Path;
import java.nio.file.Paths;
import java.nio.file.StandardCopyOption;
import java.nio.file.StandardOpenOption;
import java.util.ResourceBundle;

import javadevapp.model.ConfigOrdonnanceur;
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
            new FileChooser.ExtensionFilter("Fichiers CSV", "*.csv")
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
    private void actionSauvegarder() throws URISyntaxException {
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
                algos.setLength(algos.length() - 1);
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
            
            // Créer le fichier resultat.csv avec les données du processus
            try {
                creerFichierResultat();
            } catch (IOException e) {
                Alert alert = new Alert(AlertType.ERROR);
                alert.setTitle("Erreur");
                alert.setHeaderText("Erreur lors de la création du fichier résultat");
                alert.setContentText(e.getMessage());
                alert.showAndWait();
                return;
            }
            
            // Ouvrir les fichiers
            ouvrirFichiers();
            
            Alert alert = new Alert(AlertType.INFORMATION);
            alert.setTitle("Configuration enregistrée");
            alert.setHeaderText("La configuration a été enregistrée avec succès");
            alert.setContentText(
                "Fichier processus : " + config.getFichierProcessus() + "\n" +
                "Fichier ressources : " + config.getFichierRessources() + "\n" +
                "Fichier résultats : " + config.getFichierResultats() + "\n" +
                "Fichier métriques : " + config.getFichierMetriques() + "\n" +
                "Algorithmes : " + config.getAlgorithme() + "\n" +
                (config.getQuantum() != null ? "Quantum : " + config.getQuantum() : "") + "\n\n" +
                "Les fichiers ont été ouverts automatiquement."
            );
            alert.showAndWait();
        }
    }
    
    private void creerFichierResultat() throws IOException {
        Path fichierResultat = Paths.get(config.getFichierResultats());
        Path fichierProcessus = Paths.get(config.getFichierProcessus());
        
        // Vérifier que le fichier processus existe
        if (!Files.exists(fichierProcessus)) {
            throw new IOException("Le fichier des processus n'existe pas : " + fichierProcessus);
        }
        
        // Créer le répertoire parent si nécessaire
        if (fichierResultat.getParent() != null) {
            Files.createDirectories(fichierResultat.getParent());
        }
        
        // Lire le fichier processus et copier dans resultat
        try (BufferedReader reader = Files.newBufferedReader(fichierProcessus, StandardCharsets.UTF_8);
             BufferedWriter writer = Files.newBufferedWriter(fichierResultat, StandardCharsets.UTF_8,
                     StandardOpenOption.CREATE, StandardOpenOption.TRUNCATE_EXISTING)) {
            
            String line;
            while ((line = reader.readLine()) != null) {
                writer.write(line);
                writer.newLine();
            }
        }
    }
    
    private void ouvrirFichiers() throws URISyntaxException {
        Desktop desktop = Desktop.getDesktop();
        
        // Ouvrir le fichier resultat.csv (pas forcement nécessaire mais autant le laisser pour l'instant)
        try {
            File fichierResultat = new File(config.getFichierResultats());
            if (fichierResultat.exists()) {
                desktop.open(fichierResultat);
            }
        } catch (IOException e) {
            System.err.println("Erreur lors de l'ouverture du fichier résultat : " + e.getMessage());
        }
        
        // Exec le prgm.py avec le paramètre
        try {
            executerPython();
        } catch (IOException e) {
            System.err.println("Erreur lors de l'exécution de prgm.py : " + e.getMessage());
        }
    }
    
    private void executerPython() throws IOException {
        // Charger le fichier prgm.py depuis les ressources (mettre le vrai prgm python ici ?)
        InputStream inputStream = getClass().getClassLoader().getResourceAsStream("python/prgm.py");
        if (inputStream == null) {
            throw new IOException("Impossible de trouver prgm.py dans les ressources.");
        }

        // Copier dans un fichier temporaire
        Path tempScript = Files.createTempFile("prgm", ".py");
        Files.copy(inputStream, tempScript, StandardCopyOption.REPLACE_EXISTING);

        // Récupérer le paramètre
        String algorithme = "";
        if (temp1.isSelected()) algorithme = "placeholder1";
        else if (temp2.isSelected()) algorithme = "placeholder2";
        else if (temp3.isSelected()) algorithme = "placeholder3";
        else if (temp4.isSelected()) algorithme = "placeholder4";

        if (!algorithme.isEmpty()) {
            // Ouverture du cmd pour executer le prgm python
            String command = String.format("cmd /c start cmd /k python \"%s\" %s", tempScript.toString(), algorithme);
            ProcessBuilder pb = new ProcessBuilder("cmd", "/c", command);
            pb.start();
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
                erreurs.append("- Veuillez spécifier un quantum pour l'algorithme placeholder4\n");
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