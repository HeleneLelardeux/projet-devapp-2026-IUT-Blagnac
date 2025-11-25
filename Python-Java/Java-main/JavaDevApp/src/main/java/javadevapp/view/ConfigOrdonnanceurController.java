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
private void actionAfficherListeProcessus() {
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
                // si présente, stocker la ram (colonne 4)
                if (parts.length > 3 && parts[3] != null && !parts[3].isEmpty()) {
                    p.put("ram", parts[3]);
                }
                processus.add(p);
            }
        }

        // Lire les résultats (segments d’exécution) produits par Python
        List<String[]> segments = new ArrayList<>();
        String fichierResult;

        if (FIFO.isSelected()) {
            fichierResult = "resultat_fifo.csv";
        }else if (PRIORITE.isSelected()) {
            fichierResult = "resultat_priorite.csv";
        } else if (RR.isSelected()){
            fichierResult = "resultat_rr.csv";
        } else {
            throw new IOException("Aucun algorithme sélectionné pour afficher les processus.");
        }

        try (BufferedReader br = new BufferedReader(new FileReader(config.getFichierMetriques().replace("metriques.txt", fichierResult)))) {
            String ligne;
            while ((ligne = br.readLine()) != null) {
                String[] parts = ligne.split(";");
                segments.add(parts); // pid;debut;fin;cpu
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

        TableColumn<String[], String> colRam = new TableColumn<>("RAM nécessaire");
        colRam.setCellValueFactory(data -> {
            String pid = data.getValue()[0];
            // Cherche la RAM dans process.csv
            String ram = processus.stream()
                    .filter(p -> pid.equals(p.get("id")))
                    .map(p -> p.get("ram"))
                    .filter(r -> r != null && !r.isEmpty())
                    .findFirst().orElse(null);

            if (ram != null) {
                return new SimpleStringProperty(ram);
            }

            // fallback : utiliser la valeur du segment si présente (index 3)
            String[] row = data.getValue();
            if (row.length > 3 && row[3] != null && !row[3].isEmpty()) {
                return new SimpleStringProperty(row[3]);
            }
            return new SimpleStringProperty("?");
        });

        table.getColumns().addAll(colId, colArrivee, colDebut, colFin, colRam);
        table.getItems().addAll(segments);

        root.getChildren().add(table);

    } catch (Exception e) {
        root.getChildren().add(new Label("Erreur lors de la lecture des données : " + e.getMessage()));
        e.printStackTrace();
    }

    Scene scene = new Scene(root, 600, 400);
    infoStage.setTitle("Infos des Processus");
    infoStage.setScene(scene);
    infoStage.show();
}
    /**
     * Affiche les diagrammes de Gantt pour les algorithmes sélectionnés.
     * Pour chaque algorithme coché, cherche le CSV de résultats, génère l'image Gantt
     * correspondante et affiche toutes les images dans une seule fenêtre.
     */
    @FXML
    private void actionAfficherGantt() {
        try {
            // Liste des noms d'algorithmes et fichiers CSV associés
            List<String> algorithmes = new ArrayList<>();
            List<File> fichiersCsv = new ArrayList<>();

            // Dossier où se trouvent les résultats
            File dossier = new File(config.getFichierMetriques()).getParentFile();

            // Ajout des algorithmes sélectionnés et de leur fichier CSV
            ajouterAlgoEtCsv(FIFO, "FIFO", "resultat_fifo.csv", algorithmes, fichiersCsv, dossier);
            ajouterAlgoEtCsv(PRIORITE, "PRIORITE", "resultat_priorite.csv", algorithmes, fichiersCsv, dossier);
            ajouterAlgoEtCsv(RR, "Round Robin", "resultat_rr.csv", algorithmes, fichiersCsv, dossier);

            if (fichiersCsv.isEmpty()) {
                // Aucun résultat à afficher
                showAlert(Alert.AlertType.INFORMATION, "Pas de données pour Gantt", "Aucun fichier de résultats trouvé.\nVeuillez d'abord sauvegarder la configuration.");
                return;
            }

            // Générer les images Gantt pour chaque CSV
            List<File> imagesGantt = new ArrayList<>();
            for (File csvFile : fichiersCsv) {
                File imageGantt = genererImageGantt(csvFile);
                if (imageGantt != null && imageGantt.exists()) {
                    imagesGantt.add(imageGantt);
                }
            }

            if (imagesGantt.isEmpty()) {
                showAlert(Alert.AlertType.ERROR, "Erreur Python / Matplotlib", "Échec génération des diagrammes de Gantt.");
                return;
            }

            // Afficher toutes les images dans une seule fenêtre
            afficherImagesGanttDansStage(imagesGantt, algorithmes);

        } catch (Exception e) {
            e.printStackTrace();
            showAlert(Alert.AlertType.ERROR, "Exception lors de l'affichage Gantt", "Erreur: " + e.getMessage());
        }
    }

    /**
     * Ajoute un algorithme et son fichier CSV à la liste si la case est cochée et le fichier existe.
     */
    private void ajouterAlgoEtCsv(CheckBox box, String nomAlgo, String nomCsv, List<String> algos, List<File> csvs, File dossier) {
        if (box.isSelected()) {
            File csv = new File(dossier, nomCsv);
            if (csv.exists()) {
                algos.add(nomAlgo);
                csvs.add(csv);
            }
        }
    }

    /**
     * Affiche une alerte JavaFX simplifiée.
     */
    private void showAlert(Alert.AlertType type, String header, String content) {
        Alert a = new Alert(type, content);
        a.setHeaderText(header);
        a.show();
    }

    /**
     * Génère une image de diagramme de Gantt à partir d'un fichier CSV de résultats.
     * Si matplotlib n'est pas installé, l'installe automatiquement.
     * @param csvFile fichier CSV d'entrée
     * @return fichier image PNG généré ou null en cas d'échec
     */
    private File genererImageGantt(File csvFile) throws IOException, InterruptedException {
        // Vérifie et installe matplotlib si besoin
        verifierEtInstallerMatplotlib();

        // Prépare un dossier temporaire pour le script et la sortie
        File tempDir = Files.createTempDirectory("gantt-script").toFile();
        tempDir.deleteOnExit();

        // Extrait le script gantt.py depuis les ressources
        File scriptFile = new File(tempDir, "gantt.py");
        try (InputStream in = getClass().getClassLoader().getResourceAsStream("python/gantt.py")) {
            if (in == null) throw new IOException("Ressource python/gantt.py introuvable");
            Files.copy(in, scriptFile.toPath(), StandardCopyOption.REPLACE_EXISTING);
        }

        // Fichier de sortie image
        File outputPng = new File(tempDir, "gantt.png");

        // Lance le script Python pour générer l'image
        ProcessBuilder pb = new ProcessBuilder("python", scriptFile.getAbsolutePath(), "--file", csvFile.getAbsolutePath(), "--output", outputPng.getAbsolutePath(), "--no-show");
        pb.redirectErrorStream(true);
        Process p = pb.start();

        // Affiche la sortie du script pour debug
        try (BufferedReader br = new BufferedReader(new java.io.InputStreamReader(p.getInputStream()))) {
            String line; while ((line = br.readLine()) != null) System.out.println("[gantt] " + line);
        }

        int code = p.waitFor();
        if (code != 0 && !outputPng.exists()) {
            System.err.println("Script gantt terminé avec code " + code + " et aucun fichier PNG généré");
        }
        return outputPng.exists() ? outputPng : null;
    }

    /**
     * Affiche les images de diagrammes de Gantt dans une nouvelle fenêtre JavaFX.
     * @param imagesFiles liste des fichiers images PNG
     * @param algorithmes noms des algorithmes associés
     */
    private void afficherImagesGanttDansStage(List<File> imagesFiles, List<String> algorithmes) {
        VBox container = new VBox(20); // conteneur vertical avec espace
        container.setStyle("-fx-padding: 15; -fx-background-color: #f5f5f5;");

        for (int i = 0; i < imagesFiles.size(); i++) {
            File imageFile = imagesFiles.get(i);
            String algoName = algorithmes.get(i);

            // Titre de l'algorithme
            Label titre = new Label("Algorithme : " + algoName);
            titre.setStyle("-fx-font-size: 16px; -fx-font-weight: bold; -fx-text-fill: #2c3e50;");

            // Image du diagramme
            Image img = new Image(imageFile.toURI().toString());
            ImageView iv = new ImageView(img);
            iv.setPreserveRatio(true);
            iv.setFitWidth(850);

            // Séparateur visuel sauf après le dernier
            container.getChildren().addAll(titre, iv);
            if (i < imagesFiles.size() - 1) {
                Separator sep = new Separator();
                sep.setStyle("-fx-padding: 10 0 10 0;");
                container.getChildren().add(sep);
            }
        }

        // ScrollPane pour permettre le défilement si beaucoup d'images
        ScrollPane sp = new ScrollPane(container);
        sp.setFitToWidth(true);
        sp.setStyle("-fx-background: #f5f5f5;");

        Stage stage = new Stage();
        stage.setTitle("Diagrammes de Gantt - " + algorithmes.size() + " algorithme(s)");
        stage.setScene(new Scene(sp, 950, 700));
        stage.show();
    }

    /**
     * Vérifie si matplotlib est installé, sinon l'installe automatiquement via pip.
     * Affiche la progression dans la console Java.
     */
    private void verifierEtInstallerMatplotlib() throws IOException, InterruptedException {
        // Tente d'importer matplotlib pour vérifier la présence
        ProcessBuilder testPb = new ProcessBuilder("python", "-c", "import matplotlib");
        testPb.redirectErrorStream(true);
        Process testProc = testPb.start();
        int exitCode = testProc.waitFor();

        if (exitCode == 0) {
            System.out.println("[Gantt] matplotlib déjà installé");
            return;
        }

        // matplotlib manquant, installation automatique
        System.out.println("[Gantt] Installation de matplotlib...");
        ProcessBuilder installPb = new ProcessBuilder("python", "-m", "pip", "install", "matplotlib");
        installPb.redirectErrorStream(true);
        Process installProc = installPb.start();

        // Affiche la progression de l'installation dans la console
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
}