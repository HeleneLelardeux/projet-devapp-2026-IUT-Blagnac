package javadevapp.view;

import javadevapp.model.ConfigOrdonnanceur;
import javadevapp.model.Metrique;
import javadevapp.service.ConfigValidator;
import javadevapp.service.MetriqueService;
import javadevapp.service.EcrivainFichierConfig;
import javafx.beans.property.SimpleStringProperty;
import javafx.fxml.FXML;
import javafx.fxml.Initializable;
import javafx.scene.Scene;
import javafx.scene.chart.BarChart;
import javafx.scene.layout.GridPane;
import javafx.scene.layout.VBox;
import javafx.scene.control.*;
import javafx.scene.image.Image;
import javafx.scene.image.ImageView;
import javafx.stage.FileChooser;
import javafx.stage.Stage;

import java.io.BufferedReader;
import java.io.File;
import java.io.FileReader;
import java.io.IOException;
import java.io.InputStream;
import java.io.OutputStream;
import java.io.PrintWriter;
import java.net.URL;
import java.nio.file.Files;
import java.nio.file.Path;
import java.nio.file.StandardCopyOption;
import java.util.ArrayList;
import java.util.HashMap;
import java.util.List;
import java.util.Map;
import java.util.ResourceBundle;

/**
 * Contrôleur principal de l'interface de configuration de l'ordonnanceur.
 * <p>
 * Responsabilités :
 * <ul>
 * <li>Gestion des sélecteurs de fichiers</li>
 * <li>Validation de la configuration via {@link ConfigValidator}</li>
 * <li>Création du fichier config.txt via {@link EcrivainFichierConfig}</li>
 * <li>Exécution du script Python via {@link ExecuteurPython}</li>
 * <li>Lecture et affichage des métriques via {@link MetriqueService}</li>
 * </ul>
 */
public class ConfigOrdonnanceurController implements Initializable {

    @FXML
    private Label cheminProcess;
    @FXML
    private VBox graphiqueBox;
    @FXML
    private Label cheminRessources;
    @FXML
    private Label cheminBackupMetrique;
    @FXML
    private CheckBox FIFO;
    @FXML
    private CheckBox PRIORITE;
    @FXML
    private CheckBox RR;
    @FXML
    private TextField txtQuantum;

    @FXML
    private Button btnListeProcessus;
    @FXML
    private Button btnInfoProcessus;
    @FXML
    private Button btnDiagrammeGantt;
    @FXML
    private Button btnTemps;
    @FXML
    private Button btnProcesseur;
    @FXML
    private Button btnMetriques;

    private ConfigOrdonnanceur config;

    private Stage metriqueStage;
    private VBox metriqueRoot;

    public ConfigOrdonnanceurController() {
        this.config = new ConfigOrdonnanceur();
    }

    @Override
    public void initialize(URL location, ResourceBundle resources) {
        cheminProcess.setText("Aucun fichier sélectionné");
        cheminRessources.setText("Aucun fichier sélectionné");
        cheminBackupMetrique.setText("Aucun fichier sélectionné");
        txtQuantum.setDisable(true);

        RR.selectedProperty().addListener((obs, oldVal, newVal) -> {
            txtQuantum.setDisable(!newVal);
            if (!newVal)
                txtQuantum.clear();
        });
    }

    @FXML
    private void actionChoisirProcessus() {
        FileChooser choixProcess = new FileChooser();
        choixProcess.setTitle("Sélectionner le fichier des processus");
        choixProcess.getExtensionFilters().add(
                new FileChooser.ExtensionFilter("Fichiers CSV", "*.csv"));
        File process = choixProcess.showOpenDialog(cheminProcess.getScene().getWindow());
        if (process != null) {
            config.setFichierProcessus(process.getAbsolutePath());
            cheminProcess.setText(process.getAbsolutePath());
        }
    }

    @FXML
    private void actionChoisirRessources() {
        FileChooser choixRessources = new FileChooser();
        choixRessources.setTitle("Sélectionner le fichier des ressources");
        choixRessources.getExtensionFilters().add(
                new FileChooser.ExtensionFilter("Fichiers texte", "*.txt"));
        File ressources = choixRessources.showOpenDialog(cheminRessources.getScene().getWindow());
        if (ressources != null) {
            config.setFichierRessources(ressources.getAbsolutePath());
            cheminRessources.setText(ressources.getAbsolutePath());
        }
    }

    @FXML
    private void actionChoisirMetriques() {
        FileChooser choixMetriques = new FileChooser();
        choixMetriques.setTitle("Sélectionner le fichier de sortie des métriques");
        choixMetriques.getExtensionFilters().add(
                new FileChooser.ExtensionFilter("Fichiers texte", "*.txt"));
        File metriques = choixMetriques.showSaveDialog(cheminBackupMetrique.getScene().getWindow());
        if (metriques != null) {
            config.setFichierMetriques(metriques.getAbsolutePath());
            cheminBackupMetrique.setText(metriques.getAbsolutePath());
        }
    }

    @FXML
    private void actionSauvegarder() {
        ConfigValidator validator = new ConfigValidator();
        String erreurs = validator.validerConfiguration(
                config,
                FIFO.isSelected(),
                PRIORITE.isSelected(),
                RR.isSelected(),
                txtQuantum.getText());

        if (!erreurs.isEmpty()) {
            Alert alert = new Alert(Alert.AlertType.ERROR);
            alert.setTitle("Configuration incomplète");
            alert.setHeaderText("Veuillez corriger les erreurs suivantes :");
            alert.setContentText(erreurs);
            alert.showAndWait();
            return;
        }

        StringBuilder algos = new StringBuilder();
        if (FIFO.isSelected())
            algos.append("FIFO,");
        if (PRIORITE.isSelected())
            algos.append("PRIORITE,");
        if (RR.isSelected())
            algos.append("RR,");
        if (algos.length() > 0) {
            algos.setLength(algos.length() - 1);
            config.setAlgorithme(algos.toString());
        }

        if (RR.isSelected() && !txtQuantum.getText().isEmpty()) {
            try {
                config.setQuantum(Integer.parseInt(txtQuantum.getText()));
            } catch (NumberFormatException e) {
                config.setQuantum(2);
            }
        }

        try {
            EcrivainFichierConfig.creerFichierConfig(config);

            try (PrintWriter pw = new PrintWriter(config.getFichierMetriques())) {
            }

            new Thread(() -> {
                try {
                    executerPython(); // attend la fin du script Python
                    MetriqueService metriqueService = new MetriqueService();
                    List<Metrique> metriques = metriqueService.lireMetriquesDepuisFichier(config.getFichierMetriques());
                    BarChart<String, Number> chart = metriqueService.creerDiagramme(metriques);

                    javafx.application.Platform.runLater(() -> {
                        // si la fenêtre métriques est ouverte, rafraîchir
                        if (metriqueStage != null && metriqueStage.isShowing()) {
                            metriqueRoot.getChildren().setAll(chart);
                        }
                    });
                } catch (IOException | InterruptedException e) {
                    e.printStackTrace();
                }
            }).start();

            btnListeProcessus.setDisable(false);
            btnInfoProcessus.setDisable(false);
            btnDiagrammeGantt.setDisable(false);
            btnTemps.setDisable(false);
            btnProcesseur.setDisable(false);
            btnMetriques.setDisable(false);

        } catch (

        IOException e) {
            System.err.println("Erreur : " + e.getMessage());
        }
    }

    /**
     * Exécute le script Python main.py
     * Extrait les ressources Python du .JAR dans un répertoire temporaire
     * 
     * @throws IOException s'il y a une erreur lors de l'exécution
     */
    private void executerPython() throws IOException, InterruptedException {
        // Récupère le script 'python/main.py' depuis les ressources
        try (InputStream inputStream = getClass().getClassLoader().getResourceAsStream("python/main.py")) {
            if (inputStream == null) {
                throw new IOException("Impossible de trouver main.py dans les ressources.");
            }

            // Vérifier qu'au moins un algorithme est sélectionné
            boolean algoSelected = FIFO.isSelected() || PRIORITE.isSelected() || RR.isSelected();
            if (!algoSelected) {
                return;
            }

            // Créer le processus Python
            ProcessBuilder pb = new ProcessBuilder("python", "-");
            Process process = pb.start();

            // Thread pour lire stdout
            Thread stdoutReader = new Thread(() -> {
                try (InputStream is = process.getInputStream()) {
                    byte[] buf = new byte[8192];
                    int r;
                    while ((r = is.read(buf)) != -1) {
                        System.out.write(buf, 0, r);
                    }
                } catch (IOException ignored) {
                }
            }, "python-stdout-reader");
            stdoutReader.setDaemon(true);
            stdoutReader.start();

            // Thread pour lire stderr (important pour voir les erreurs Python)
            Thread stderrReader = new Thread(() -> {
                try (InputStream es = process.getErrorStream()) {
                    byte[] buf = new byte[8192];
                    int r;
                    while ((r = es.read(buf)) != -1) {
                        System.err.write(buf, 0, r);
                    }
                } catch (IOException ignored) {
                }
            }, "python-stderr-reader");
            stderrReader.setDaemon(true);
            stderrReader.start();

            // Créer un répertoire temporaire pour les modules Python
            Path tempPython = Files.createTempDirectory("python-modules");
            tempPython.toFile().deleteOnExit();

            // Extraire les modules Python du JAR
            String[] modulesPython = {
                    "python/entre_sortie.py",
                    "python/ordonnanceurs.py",
                    "python/metrique.py"
            };

            for (String cheminPython : modulesPython) {
                try (InputStream res = getClass().getClassLoader().getResourceAsStream(cheminPython)) {
                    if (res != null) {
                        String fileName = cheminPython.substring(cheminPython.lastIndexOf('/') + 1);
                        Path targetFile = tempPython.resolve(fileName);
                        Files.copy(res, targetFile, StandardCopyOption.REPLACE_EXISTING);
                    }
                }
            }

            // Copier aussi le fichier config.txt créé dynamiquement
            String configConfig = System.getProperty("python.config.path");
            if (configConfig != null) {
                Path sourceConfig = Path.of(configConfig);
                Path targetConfig = tempPython.resolve("config.txt");
                Files.copy(sourceConfig, targetConfig, StandardCopyOption.REPLACE_EXISTING);
            }

            // Envoyer le contenu du script dans stdin du process
            try (OutputStream procIn = process.getOutputStream()) {
                // Injecter du code Python pour configurer sys.path
                String setupCode = String.format(
                        "import sys%nsys.path.insert(0, '%s')%n",
                        tempPython.toString().replace("\\", "\\\\"));
                procIn.write(setupCode.getBytes());
                procIn.flush();

                // Puis envoyer le contenu du script main.py
                byte[] buffer = new byte[8192];
                int len;
                while ((len = inputStream.read(buffer)) != -1) {
                    procIn.write(buffer, 0, len);
                }
                procIn.flush();
            }

            // Attendre la fin du processus Python
            int exitCode = process.waitFor();
            System.out.println("Python terminé avec code " + exitCode);
        }

    }

    @FXML
    private void actionAfficherMetriques() {
        if (metriqueStage == null) {
            metriqueStage = new Stage();
            metriqueRoot = new VBox();
            Scene scene = new Scene(metriqueRoot, 600, 400);
            metriqueStage.setTitle("Métriques");
            metriqueStage.setScene(scene);
        }
        rafraichirMetriques(); // 🔑 recharge les données
        metriqueStage.show();
    }

    private void rafraichirMetriques() {
        try {
            MetriqueService metriqueService = new MetriqueService();
            List<Metrique> metriques = metriqueService.lireMetriquesDepuisFichier(config.getFichierMetriques());

            if (metriques.isEmpty()) {
                Label vide = new Label("Aucune métrique disponible pour l'instant.");
                metriqueRoot.getChildren().setAll(vide);
                return;
            }

            BarChart<String, Number> chart = metriqueService.creerDiagramme(metriques);
            metriqueRoot.getChildren().setAll(chart);

        } catch (Exception e) {
            e.printStackTrace();
        }
    }

    @FXML
    private void actionAfficherInfoProcessus() {
        Stage infoStage = new Stage();
        VBox root = new VBox(10);
        root.setStyle("-fx-padding: 15;");

        try {
            // Lire les processus depuis le fichier CSV
            List<Map<String, String>> processus = new ArrayList<>();
            try (BufferedReader br = new BufferedReader(new FileReader(config.getFichierProcessus()))) {
                String ligne;
                boolean first = true;
                while ((ligne = br.readLine()) != null) {
                    if (first) { // ignorer l'en-tête
                        first = false;
                        continue;
                    }
                    String[] parts = ligne.split(",");
                    if (parts.length < 1) continue;
                    Map<String, String> p = new HashMap<>();
                    p.put("id", parts[0]);
                    if (parts.length > 1) p.put("arrivee", parts[1]);
                    if (parts.length > 2) p.put("duree", parts[2]);
                    processus.add(p);
                }
            }

            // Lire les résultats (segments d’exécution) produits par Python
            String fichierResult;

            if (FIFO.isSelected()) {
                fichierResult = "resultat_fifo.csv";
                construireTableauProcessus(root, processus, fichierResult);
            }
            if (PRIORITE.isSelected()) {
                fichierResult = "resultat_priorite.csv";
                construireTableauProcessus(root, processus, fichierResult);

            }
            if (RR.isSelected()){
                fichierResult = "resultat_rr.csv";
                construireTableauProcessus(root, processus, fichierResult);

            }

        } catch (Exception e) {
            root.getChildren().add(new Label("Erreur lors de la lecture des données : " + e.getMessage()));
            e.printStackTrace();
        }

        Scene scene = new Scene(root, 600, 400);
        infoStage.setTitle("Infos des Processus");
        infoStage.setScene(scene);
        infoStage.show();
    }

    private void construireTableauProcessus(VBox root, List<Map<String, String>> processus, String fichierResult) throws IOException {
        List<String[]> segments = new ArrayList<>();
        try (BufferedReader br = new BufferedReader(new FileReader(config.getFichierMetriques().replace("metriques.txt", fichierResult)))) {
            String ligne;
            while ((ligne = br.readLine()) != null) {
                String[] parts = ligne.split(";");
                segments.add(parts);
            }
        }

        // Construire un tableau
        TableView<String[]> table = new TableView<>();
        TableColumn<String[], String> colId = new TableColumn<>("Processus");
        colId.setCellValueFactory(data -> new SimpleStringProperty(data.getValue()[0]));

        TableColumn<String[], String> colArrivee = new TableColumn<>("Soumission");
        colArrivee.setCellValueFactory(data -> {
            String pid = data.getValue()[0];
            String arrivee = processus.stream()
                    .filter(p -> pid.equals(p.get("id")))
                    .map(p -> p.get("arrivee"))
                    .findFirst().orElse("?");
            return new SimpleStringProperty(arrivee);
        });

        TableColumn<String[], String> colDebut = new TableColumn<>("Début");
        colDebut.setCellValueFactory(data -> new SimpleStringProperty(data.getValue()[1]));

        TableColumn<String[], String> colFin = new TableColumn<>("Fin");
        colFin.setCellValueFactory(data -> new SimpleStringProperty(data.getValue()[2]));

        table.getColumns().addAll(colId, colArrivee, colDebut, colFin);
        table.getItems().addAll(segments);

        root.getChildren().add(table);
    }

    @FXML
    private void actionAfficherListeProcessus() {
        Stage listStage = new Stage();
        VBox root = new VBox(10);
        root.setStyle("-fx-padding: 10;");

        try {
            List<String[]> processus = new ArrayList<>();
            try (BufferedReader br = new BufferedReader(new FileReader(config.getFichierProcessus()))) {
                String ligne;
                boolean first = true;
                while ((ligne = br.readLine()) != null) {
                    if (first) { // ignorer l'en-tête
                        first = false;
                        continue;
                    }
                    if (ligne.trim().isEmpty()) continue;
                    String[] parts = ligne.split(",");
                    // Normaliser la longueur pour éviter IndexOutOfBounds
                    if (parts.length < 4) {
                        String[] ext = new String[4];
                        for (int i = 0; i < 4; i++) {
                            ext[i] = i < parts.length ? parts[i] : "";
                        }
                        processus.add(ext);
                    } else {
                        processus.add(parts);
                    }
                }
            }

            TableView<String[]> table = new TableView<>();

            TableColumn<String[], String> colId = new TableColumn<>("Processus");
            colId.setCellValueFactory(data -> new SimpleStringProperty(
                    data.getValue() != null && data.getValue().length > 0 ? data.getValue()[0] : ""));

            TableColumn<String[], String> colArrivee = new TableColumn<>("Soumission");
            colArrivee.setCellValueFactory(data -> new SimpleStringProperty(
                    data.getValue() != null && data.getValue().length > 1 ? data.getValue()[1] : ""));

            TableColumn<String[], String> colDuree = new TableColumn<>("Durée");
            colDuree.setCellValueFactory(data -> new SimpleStringProperty(
                    data.getValue() != null && data.getValue().length > 2 ? data.getValue()[2] : ""));

            TableColumn<String[], String> colRam = new TableColumn<>("RAM");
            colRam.setCellValueFactory(data -> new SimpleStringProperty(
                    data.getValue() != null && data.getValue().length > 3 ? data.getValue()[3] : ""));

            table.getColumns().addAll(colId, colArrivee, colDuree, colRam);

            table.getItems().addAll(processus);

            root.getChildren().add(table);

        } catch (Exception e) {
            root.getChildren().add(new Label("Erreur lors de la lecture du fichier : " + e.getMessage()));
            e.printStackTrace();
        }

        Scene scene = new Scene(root, 600, 400);
        listStage.setTitle("Liste des processus");
        listStage.setScene(scene);
        listStage.show();
    }

    @FXML
    private void actionAfficherGantt() {
        try {
            // Collecter tous les algorithmes cochés et leurs fichiers CSV
            List<String> algorithmes = new ArrayList<>();
            List<File> fichiersCsv = new ArrayList<>();
            
            File metriquesFile = new File(config.getFichierMetriques());
            File dossier = metriquesFile.getParentFile();
            
            if (FIFO.isSelected()) {
                File csvFifo = new File(dossier, "resultat_fifo.csv");
                if (csvFifo.exists()) {
                    algorithmes.add("FIFO");
                    fichiersCsv.add(csvFifo);
                }
            }
            
            if (PRIORITE.isSelected()) {
                File csvPriorite = new File(dossier, "resultat_priorite.csv");
                if (csvPriorite.exists()) {
                    algorithmes.add("PRIORITE");
                    fichiersCsv.add(csvPriorite);
                }
            }
            
            if (RR.isSelected()) {
                File csvRR = new File(dossier, "resultat_rr.csv");
                if (csvRR.exists()) {
                    algorithmes.add("Round Robin");
                    fichiersCsv.add(csvRR);
                }
            }
            
            if (fichiersCsv.isEmpty()) {
                Alert a = new Alert(Alert.AlertType.INFORMATION, "Aucun fichier de résultats trouvé.\nVeuillez d'abord sauvegarder la configuration.");
                a.setHeaderText("Pas de données pour Gantt");
                a.show();
                return;
            }

            // Générer toutes les images Gantt
            List<File> imagesGantt = new ArrayList<>();
            for (File csvFile : fichiersCsv) {
                File imageGantt = genererImageGantt(csvFile);
                if (imageGantt != null && imageGantt.exists()) {
                    imagesGantt.add(imageGantt);
                }
            }
            
            if (imagesGantt.isEmpty()) {
                Alert a = new Alert(Alert.AlertType.ERROR, "Échec génération des diagrammes de Gantt.");
                a.setHeaderText("Erreur Python / Matplotlib");
                a.show();
                return;
            }

            // Afficher toutes les images dans une seule fenêtre
            afficherImagesGanttDansStage(imagesGantt, algorithmes);
            
        } catch (Exception e) {
            e.printStackTrace();
            Alert a = new Alert(Alert.AlertType.ERROR, "Erreur: " + e.getMessage());
            a.setHeaderText("Exception lors de l'affichage Gantt");
            a.show();
        }
    }

    private File genererImageGantt(File csvFile) throws IOException, InterruptedException {
        // Vérifier et installer matplotlib si nécessaire
        verifierEtInstallerMatplotlib();
        
        // Extraire le script gantt.py des ressources vers un fichier temporaire
        File tempDir = Files.createTempDirectory("gantt-script").toFile();
        tempDir.deleteOnExit();
        File scriptFile = new File(tempDir, "gantt.py");
        try (InputStream in = getClass().getClassLoader().getResourceAsStream("python/gantt.py")) {
            if (in == null) {
                throw new IOException("Ressource python/gantt.py introuvable");
            }
            Files.copy(in, scriptFile.toPath(), StandardCopyOption.REPLACE_EXISTING);
        }

        File outputPng = new File(tempDir, "gantt.png");

        ProcessBuilder pb = new ProcessBuilder("python", scriptFile.getAbsolutePath(), "--file", csvFile.getAbsolutePath(), "--output", outputPng.getAbsolutePath(), "--no-show");
        pb.redirectErrorStream(true);
        Process p = pb.start();

        // Lire la sortie pour debug (optionnel)
        new Thread(() -> {
            try (BufferedReader br = new BufferedReader(new java.io.InputStreamReader(p.getInputStream()))) {
                String line; while ((line = br.readLine()) != null) System.out.println("[gantt] " + line);
            } catch (IOException ignored) {}
        }).start();

        int code = p.waitFor();
        if (code != 0 && !outputPng.exists()) {
            // N'afficher l'erreur que si le PNG n'a pas été généré
            System.err.println("Script gantt terminé avec code " + code + " et aucun fichier PNG généré");
        }
        return outputPng.exists() ? outputPng : null;
    }

    private void afficherImagesGanttDansStage(List<File> imagesFiles, List<String> algorithmes) throws IOException {
        VBox container = new VBox(20);
        container.setStyle("-fx-padding: 15; -fx-background-color: #f5f5f5;");
        
        for (int i = 0; i < imagesFiles.size(); i++) {
            File imageFile = imagesFiles.get(i);
            String algoName = algorithmes.get(i);
            
            // Titre de l'algorithme
            Label titre = new Label("Algorithme : " + algoName);
            titre.setStyle("-fx-font-size: 16px; -fx-font-weight: bold; -fx-text-fill: #2c3e50;");
            
            // Image du Gantt
            Image img = new Image(imageFile.toURI().toString());
            ImageView iv = new ImageView(img);
            iv.setPreserveRatio(true);
            iv.setFitWidth(850);
            
            // Séparateur visuel
            Separator sep = new Separator();
            sep.setStyle("-fx-padding: 10 0 10 0;");
            
            container.getChildren().addAll(titre, iv);
            if (i < imagesFiles.size() - 1) {
                container.getChildren().add(sep);
            }
        }
        
        ScrollPane sp = new ScrollPane(container);
        sp.setFitToWidth(true);
        sp.setStyle("-fx-background: #f5f5f5;");
        
        Stage stage = new Stage();
        stage.setTitle("Diagrammes de Gantt - " + algorithmes.size() + " algorithme(s)");
        stage.setScene(new Scene(sp, 950, 700));
        stage.show();
    }

    /**
     * Vérifie si matplotlib est installé et l'installe automatiquement si nécessaire
     */
    private void verifierEtInstallerMatplotlib() throws IOException, InterruptedException {
        // Test rapide : essayer d'importer matplotlib
        ProcessBuilder testPb = new ProcessBuilder("python", "-c", "import matplotlib");
        testPb.redirectErrorStream(true);
        Process testProc = testPb.start();
        int exitCode = testProc.waitFor();
        
        if (exitCode == 0) {
            System.out.println("[Gantt] matplotlib déjà installé");
            return;
        }
        
        // matplotlib manquant, installer via pip
        System.out.println("[Gantt] Installation de matplotlib...");
        ProcessBuilder installPb = new ProcessBuilder("python", "-m", "pip", "install", "matplotlib");
        installPb.redirectErrorStream(true);
        Process installProc = installPb.start();
        
        // Afficher la progression dans la console
        try (BufferedReader br = new BufferedReader(new java.io.InputStreamReader(installProc.getInputStream()))) {
            String line;
            while ((line = br.readLine()) != null) {
                System.out.println("[pip] " + line);
            }
        }
        
        int installCode = installProc.waitFor();
        if (installCode == 0) {
            System.out.println("[Gantt] matplotlib installé avec succès");
        } else {
            throw new IOException("Échec installation matplotlib (code " + installCode + ")");
        }
    }

    @FXML
    private void actionAfficherTempsProcesseur() {
        Stage fenetreSaisie = new Stage();
        fenetreSaisie.setTitle("Intervalle de Temps");
        
        VBox racineSaisie = new VBox(15);
        racineSaisie.setStyle("-fx-padding: 20;");
        
        GridPane grille = new GridPane();
        grille.setHgap(10);
        grille.setVgap(10);

        TextField champDebut = new TextField("0");
        TextField champFin = new TextField();
        champFin.setPromptText("Max"); 

        grille.add(new Label("Début (t) :"), 0, 0);
        grille.add(champDebut, 1, 0);
        grille.add(new Label("Fin (t) :"), 0, 1);
        grille.add(champFin, 1, 1);
        
        Button boutonAfficher = new Button("Afficher l'Exécution");
        
        boutonAfficher.setOnAction(evenement -> {
            try {
                int debut = Integer.parseInt(champDebut.getText());
                int fin = champFin.getText().isEmpty() ? Integer.MAX_VALUE : Integer.parseInt(champFin.getText());

                if (debut < 0 || debut >= fin) {
                    new Alert(Alert.AlertType.ERROR, "Intervalle invalide.").showAndWait();
                    return;
                }

                fenetreSaisie.close();
                creerEtAfficherTableaux(debut, fin); 
                
            } catch (NumberFormatException e) {
                new Alert(Alert.AlertType.ERROR, "Les temps doivent être des entiers.").showAndWait();
            }
        });
        
        racineSaisie.getChildren().addAll(grille, boutonAfficher);
        fenetreSaisie.setScene(new Scene(racineSaisie, 300, 150));
        fenetreSaisie.show();
    }

    private void creerEtAfficherTableaux(int debutTemps, int finTemps) {
        String fichierResultat;
        String nomAlgo;
        
        if (FIFO.isSelected()) {
            fichierResultat = "resultat_fifo.csv";
            nomAlgo = "FIFO";
        } else if (PRIORITE.isSelected()) {
            fichierResultat = "resultat_priorite.csv";
            nomAlgo = "Priorité";
        } else if (RR.isSelected()) {
            fichierResultat = "resultat_rr.csv";
            nomAlgo = "Round Robin";
        } else {
            new Alert(Alert.AlertType.WARNING, "Sélectionnez un algorithme !").showAndWait();
            return;
        }

        Stage fenetreResultat = new Stage(); 
        VBox racineResultat = new VBox(10);
        racineResultat.setStyle("-fx-padding: 15;");

        Map<String, List<String[]>> segmentsParProcesseur = new HashMap<>();
        String cheminFichierResultat = config.getFichierMetriques().replace("metriques.txt", fichierResultat);

        try (BufferedReader lecteur = new BufferedReader(new FileReader(cheminFichierResultat))) {
            String ligne;
            while ((ligne = lecteur.readLine()) != null) {
                String[] parties = ligne.split(";");
                if (parties.length >= 4) {
                    int debutSegment = Integer.parseInt(parties[1]); 
                    int finSegment = Integer.parseInt(parties[2]);
                    
                    if (debutSegment < finTemps && finSegment > debutTemps) { 
                        String processeur = "Processeur " + parties[3];
                        segmentsParProcesseur.computeIfAbsent(processeur, k -> new ArrayList<>()).add(parties);
                    }
                }
            }
        } catch (Exception e) {
            new Alert(Alert.AlertType.ERROR, "Erreur de lecture du fichier : " + e.getMessage()).showAndWait();
            return;
        }

        Label titre = new Label(String.format("Exécution de %s sur [%d - %d]", nomAlgo, debutTemps, finTemps));
        titre.setStyle("-fx-font-weight: bold; -fx-font-size: 14pt;");
        racineResultat.getChildren().add(titre);

        if (segmentsParProcesseur.isEmpty()) {
            racineResultat.getChildren().add(new Label("Aucune activité trouvée."));
        } else {
            for (Map.Entry<String, List<String[]>> entree : segmentsParProcesseur.entrySet()) {
                String nomProcesseur = entree.getKey();
                List<String[]> segments = entree.getValue();

                Label etiquetteProcesseur = new Label(nomProcesseur);
                etiquetteProcesseur.setStyle("-fx-font-weight: bold; -fx-padding: 5 0 0 0;");
                racineResultat.getChildren().add(etiquetteProcesseur);

                TableView<String[]> tableau = new TableView<>();
                tableau.setPrefHeight(Math.min(250, 30 + segments.size() * 30)); 
                
                TableColumn<String[], String> colId = new TableColumn<>("PID");
                colId.setCellValueFactory(data -> new SimpleStringProperty(data.getValue()[0]));

                TableColumn<String[], String> colDebut = new TableColumn<>("Début");
                colDebut.setCellValueFactory(data -> new SimpleStringProperty(data.getValue()[1]));

                TableColumn<String[], String> colFin = new TableColumn<>("Fin");
                colFin.setCellValueFactory(data -> new SimpleStringProperty(data.getValue()[2]));

                tableau.getColumns().addAll(colId, colDebut, colFin);
                tableau.getItems().addAll(segments);
                racineResultat.getChildren().add(tableau);
            }
        }

        fenetreResultat.setScene(new Scene(racineResultat, 650, 700));
        fenetreResultat.setTitle("Détails d'Exécution Filtrée");
        fenetreResultat.show();
    }
}