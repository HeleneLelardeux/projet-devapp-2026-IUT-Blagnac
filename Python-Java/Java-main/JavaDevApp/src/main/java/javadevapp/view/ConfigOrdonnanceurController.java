package javadevapp.view;

import javadevapp.model.ConfigOrdonnanceur;
import javadevapp.model.Metrique;
import javadevapp.service.ConfigValidator;
import javadevapp.service.MetriqueService;
import javadevapp.service.EcrivainFichierConfig;
import javadevapp.service.ProcessusService;
import javadevapp.service.SegmentService;
import javadevapp.service.TempsProcesseurService;
import javadevapp.service.VisualisationTemporelleService;
import javafx.beans.property.SimpleStringProperty;
import javafx.fxml.FXML;
import javafx.fxml.Initializable;
import javafx.scene.Scene;
import javafx.scene.chart.BarChart;
import javafx.scene.layout.GridPane;
import javafx.scene.layout.VBox;
import javafx.scene.control.*;
import javafx.stage.FileChooser;
import javafx.stage.Stage;
import javafx.application.Platform;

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
    // PS : Le rendu Gantt est pris en charge par `GanttView` (JavaFX)

    /**
     * Constructeur du contrôleur (config) pour l'ordonnanceur
     */
    public ConfigOrdonnanceurController() {
        this.config = new ConfigOrdonnanceur();
    }

    /**
     * Initialise le contrôleur après le chargement de la vue FXML 
     * 
     * ... puis définit les valeurs par défaut des champs (aucun fichier sélectionné),
     * désactive le champ quantum et ajoute un listener sur la case Round Robin
     * pour activer/désactiver la saisie du quantum
     *
     * @param location  emplacement utilisé pour résoudre les chemins relatifs
     * @param resources ressources utilisées pour la localisation
     */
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

    /**
     * Ouvre une boîte de dialogue (explorateur de dossiers) pour sélectionner le fichier processus
     */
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

    /**
     * Ouvre une boîte de dialogue (explorateur de dossiers) pour sélectionner/créer le fichier contenant les ressources (nbr de processeurs et RAM)
     */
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

    /**
     * Ouvre une boîte de dialogue (explorateur de dossiers) pour choisir/créer le fichier de sortie des métriques
     */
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

    /**
     * Sauvegarde la configuration et lance le programme Python pour calculer les métriques 
     * puis active les choix de visualisation
     */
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

        } catch (IOException e) {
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

            String pythonCmd = System.getProperty("python.exec");
            final java.util.concurrent.atomic.AtomicReference<Process> processRef =
                    new java.util.concurrent.atomic.AtomicReference<>(null);
            IOException lastIOException = null;
            if (pythonCmd != null && !pythonCmd.isEmpty()) {
                try {
                    processRef.set(new ProcessBuilder(pythonCmd, "-").start());
                } catch (IOException ex) {
                    lastIOException = ex;
                }
            }

            if (processRef.get() == null) {
                try {
                    processRef.set(new ProcessBuilder("python3", "-").start());
                    pythonCmd = "python3";
                } catch (IOException ex) {
                    lastIOException = ex;
                }
            }

            if (processRef.get() == null) {
                final String message = "Impossible de lancer Python3 ";
                Platform.runLater(() -> showAlert(Alert.AlertType.ERROR, "Python introuvable", message));
                if (lastIOException != null) {
                    throw lastIOException;
                } else {
                    throw new IOException("Executable Python introuvable");
                }
            }

            // Thread pour lire stdout
            Thread stdoutReader = new Thread(() -> {
                try (InputStream is = processRef.get().getInputStream()) {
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
                try (InputStream es = processRef.get().getErrorStream()) {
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
            try (OutputStream procIn = processRef.get().getOutputStream()) {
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
            int exitCode = processRef.get().waitFor();
            System.out.println("Python terminé avec code " + exitCode);
        }

    }

    /**
     * Affiche une fenêtre contenant les métriques (et fait appel à rafraichirMetriques)
     */
    @FXML
    private void actionAfficherMetriques() {
        if (metriqueStage == null) {
            metriqueStage = new Stage();
            metriqueRoot = new VBox();
            Scene scene = new Scene(metriqueRoot, 600, 400);
            metriqueStage.setTitle("Métriques");
            metriqueStage.setScene(scene);
        }
        rafraichirMetriques(); // recharge les données
        metriqueStage.show();
    }

    /**
     * Recharge les données de métriques et met à jour l'affichage
     */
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

    /**
     * Affiche une fenêtre contenant le résultat du process après le passage du python
     *
     * et retourne un message d'erreur dans l'interface si la lecture échoue
     */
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
            String methode;

            if (FIFO.isSelected()) {
                fichierResult = "resultat_fifo.csv";
                methode = "FIFO";
                construireTableauProcessus(root, processus, fichierResult, methode);
            }
            if (PRIORITE.isSelected()) {
                fichierResult = "resultat_priorite.csv";
                methode = "Priorité";
                construireTableauProcessus(root, processus, fichierResult, methode);

            }
            if (RR.isSelected()){
                fichierResult = "resultat_rr.csv";
                methode = "Round Robin";
                construireTableauProcessus(root, processus, fichierResult, methode);

            }

        } catch (Exception e) {
            root.getChildren().add(new Label("Erreur lors de la lecture des données : " + e.getMessage()));
            e.printStackTrace();
        }

        Scene scene = new Scene(root, 800, 600);
        infoStage.setTitle("Infos des Processus");
        infoStage.setScene(scene);
        infoStage.show();
    }

    /**
     * Construit un tableau des processus à partir du contenu du fichier de résultats
     *
     * @param root          conteneur graphique où insérer le tableau
     * @param processus     liste des processus avec leurs attributs
     * @param fichierResult nom du fichier CSV de résults
     * @param methode       nom de la méthode/algorithme affiché dans le label
     *
     * @throws Exception si une erreur survient lors de la lecture des segments
     */
    private void construireTableauProcessus(VBox root, List<Map<String, String>> processus, String fichierResult, String methode) throws Exception {
        // Déléguer la lecture des segments au service
        List<String[]> segments = SegmentService.lireSegments(new File(config.getFichierMetriques().replace("metriques.txt", fichierResult)));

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

        // Créer un Label à afficher au-dessus du tableau
        Label tableauLabel = new Label("Tableau des Processus (Méthode " + methode + ")");
        tableauLabel.setStyle("-fx-font-size: 14px; -fx-font-weight: bold; -fx-padding: 5px;");
    
        root.getChildren().add(tableauLabel);
        root.getChildren().add(table);
    }

    /**
     * Affiche une fenêtre avec le contenu du fichier de configuration initial
     *
     * ... et affiche un message d'erreur dans l'interface si la lecture échoue
     */
    @FXML
    private void actionAfficherListeProcessus() {
        Stage listStage = new Stage();
        VBox root = new VBox(10);
        root.setStyle("-fx-padding: 10;");

        try {
            List<String[]> processus = ProcessusService.lireProcessus(new File(config.getFichierProcessus()));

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

    /**
     * Affiche une fenêtre contenant un diagramme de Gantt pour les algorithmes
     * sélectionnés (FIFO, Priorité, Round Robin)
     *
     * ... Et affiche une alerte si aucun fichier de résultats n'est disponible ou en cas d'erreur
     */
    @FXML
    private void actionAfficherGantt() {
        try {
            // Dossier où se trouvent les résultats
            File dossier = new File(config.getFichierMetriques()).getParentFile();

            List<String> algos = new ArrayList<>();
            List<File> csvs = new ArrayList<>();
            ajouterAlgoEtCsv(FIFO, "FIFO", "resultat_fifo.csv", algos, csvs, dossier);
            ajouterAlgoEtCsv(PRIORITE, "PRIORITE", "resultat_priorite.csv", algos, csvs, dossier);
            ajouterAlgoEtCsv(RR, "Round Robin", "resultat_rr.csv", algos, csvs, dossier);

            if (csvs.isEmpty()) {
                showAlert(Alert.AlertType.INFORMATION, "Pas de données pour Gantt", "Aucun fichier de résultats trouvé.\nVeuillez d'abord sauvegarder la configuration.");
                return;
            }

            // Construire la fenêtre contenant un Gantt par algorithme sélectionné
            VBox container = new VBox(20);
            container.setStyle("-fx-padding:15; -fx-background-color: #ffffff;");

            for (int i = 0; i < csvs.size(); i++) {
                File csvFile = csvs.get(i);
                String algoName = algos.get(i);

                Label titre = new Label("Algorithme : " + algoName);
                titre.setStyle("-fx-font-size: 14px; -fx-font-weight: bold;");

                List<String[]> segments = SegmentService.lireSegments(csvFile);
                GanttView gv = new GanttView(segments);
                gv.setPrefHeight(Math.max(300, segments.size() * 40));
                gv.setPrefWidth(900);

                VBox box = new VBox(8);
                box.getChildren().addAll(titre, gv);
                container.getChildren().add(box);
            }

            javafx.scene.control.ScrollPane sp = new javafx.scene.control.ScrollPane(container);
            sp.setFitToWidth(true);
            Stage stage = new Stage();
            stage.setTitle("Gantt Processus - " + algos.size() + " algorithme(s)");
            stage.setScene(new javafx.scene.Scene(sp, 950, 700));
            stage.show();

        } catch (Exception e) {
            e.printStackTrace();
            showAlert(Alert.AlertType.ERROR, "Erreur génération Gantt", e.getMessage());
        }
    }

    /**
     * Ajoute un algo et son fichier CSV aux listes données
     * si la case est cochée et que le fichier existe
     *
     * @param box     case à cocher correspondant à l'algorithme
     * @param nomAlgo nom de l'algorithme (FIFO, Priorité, RR)
     * @param nomCsv  nom du fichier CSV associé
     * @param algos   liste des algorithmes sélectionnés
     * @param csvs    liste des fichiers CSV existants
     * @param dossier répertoire contenant les fichiers de résultats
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
     * Affiche la visualisation temporelle sur le ou les processus 
     * selon l'algorithme choisi (FIFO, Priorité, Round Robin)
     */
    @FXML
    private void actionAfficherPeriodeProcesseur() {
        File dossier = new File(config.getFichierMetriques()).getParentFile();
        List<File> fichiers = new ArrayList<>();
        List<String> noms = new ArrayList<>();

        if (FIFO.isSelected()) {
            fichiers.add(new File(dossier, "resultat_fifo.csv"));
            noms.add("FIFO");
        }
        if (PRIORITE.isSelected()) {
            fichiers.add(new File(dossier, "resultat_priorite.csv"));
            noms.add("Priorité");
        }
        if (RR.isSelected()) {
            fichiers.add(new File(dossier, "resultat_rr.csv"));
            noms.add("Round Robin");
        }

        if (fichiers.isEmpty()) {
            new Alert(Alert.AlertType.WARNING, "Veuillez sélectionner un algorithme !").showAndWait();
            return;
        }

        // Chemins du fichier metriques et processus
        File fichierProcessus = new File(config.getFichierProcessus());

        // Vérif s'ils existent
        if (!fichierProcessus.exists()) {
            new Alert(Alert.AlertType.ERROR, "Fichier des processus introuvable !").showAndWait();
            return;
        }

        // Filtrer les fichiers de résultats existants
        List<File> fichiersExistants = new ArrayList<>();
        List<String> nomsExistants = new ArrayList<>();
        for (int i = 0; i < fichiers.size(); i++) {
            File f = fichiers.get(i);
            if (f.exists()) {
                fichiersExistants.add(f);
                nomsExistants.add(noms.get(i));
            }
        }

        if (fichiersExistants.isEmpty()) {
            new Alert(Alert.AlertType.ERROR, "Aucun fichier de résultats trouvé.\nVeuillez d'abord sauvegarder la configuration.").showAndWait();
            return;
        }

        // Appel du service pour afficher toutes les visualisations empilées
        VisualisationTemporelleService service = new VisualisationTemporelleService();
        service.afficherVisualisationTemporelleMultiple(fichierProcessus, fichiersExistants, nomsExistants);
    }


    /**
     * Affiche une fenêtre de saisie et fait appel à la création et l'affichage des tableaux
     *
     * Cela affiche une alerte si aucun algorithme n'est choisi ou si la saisie est invalide
     */
    @FXML
    private void actionAfficherTempsProcesseur() {
        
        final List<String> algosSelectionnes = new ArrayList<>();
        if (FIFO.isSelected()) algosSelectionnes.add("FIFO");
        if (PRIORITE.isSelected()) algosSelectionnes.add("PRIORITE");
        if (RR.isSelected()) algosSelectionnes.add("RR");

        if (algosSelectionnes.isEmpty()) {
            new Alert(Alert.AlertType.WARNING, "Veuillez sélectionner au moins un algorithme.").showAndWait();
            return;
        }

        Stage fenetreSaisie = new Stage();
        VBox racineSaisie = new VBox(15);
        racineSaisie.setStyle("-fx-padding: 20;");
        GridPane grille = new GridPane();
        grille.setHgap(10); grille.setVgap(10);

        TextField champDebut = new TextField("0");
        TextField champFin = new TextField();
        champFin.setPromptText("Max (laisser vide)");

        grille.add(new Label("Début (t) :"), 0, 0); grille.add(champDebut, 1, 0);
        grille.add(new Label("Fin (t) :"), 0, 1); grille.add(champFin, 1, 1);

        Button boutonAfficher = new Button("Afficher les tableaux");

        boutonAfficher.setOnAction(evenement -> {
            try {
                int debut = Integer.parseInt(champDebut.getText());
                int fin = champFin.getText().isEmpty() ? Integer.MAX_VALUE : Integer.parseInt(champFin.getText());

                if (debut < 0 || (fin != Integer.MAX_VALUE && debut >= fin)) {
                    new Alert(Alert.AlertType.ERROR, "Intervalle invalide (Début >= Fin ou négatif).").showAndWait();
                    return;
                }

                fenetreSaisie.close();
                creerEtAfficherTableaux(algosSelectionnes, debut, fin);

            } catch (NumberFormatException e) {
                new Alert(Alert.AlertType.ERROR, "Les temps doivent être des entiers.").showAndWait();
            }
        });

        racineSaisie.getChildren().addAll(grille, boutonAfficher);
        fenetreSaisie.setScene(new Scene(racineSaisie, 300, 150));
        fenetreSaisie.setTitle("Filtrer par temps");
        fenetreSaisie.show();
    }

    /**
     * Crée et affiche des tableaux pour les algorithmes sélectionnés sur un intervalle de temps donné
     *
     * @param algos      liste des algorithmes sélectionnés (FIFO, Priorité, RR)
     * @param debutTemps début de l'intervalle de temps
     * @param finTemps   fin de l'intervalle de temps (et si Integer.MAX_VALUE = sans limite/ maximum)
     */
    private void creerEtAfficherTableaux(List<String> algos, int debutTemps, int finTemps) {
        
        Stage fenetreResultat = new Stage();
        javafx.scene.control.ScrollPane scrollPane = new javafx.scene.control.ScrollPane();
        VBox racineResultat = new VBox(20);
        racineResultat.setStyle("-fx-padding: 15;");

        String finDisplay = finTemps == Integer.MAX_VALUE ? "fin" : String.valueOf(finTemps);
        Label titreGlobal = new Label(String.format("Segments d'exécution filtrés sur [%d - %s]", debutTemps, finDisplay));
        titreGlobal.setStyle("-fx-font-weight: bold; -fx-font-size: 16pt;");
        racineResultat.getChildren().add(titreGlobal);

        for (String algo : algos) {
            String nomFichier = "resultat_" + algo.toLowerCase() + ".csv";
            String cheminFichierResultat = config.getFichierMetriques().replace("metriques.txt", nomFichier);
            
            try {
                TableView<String[]> table = new TableView<>();
                
                Label titreAlgo = new Label("Algorithme : " + algo);
                titreAlgo.setStyle("-fx-font-weight: bold; -fx-font-size: 12pt; -fx-padding: 10 0 0 0;");
                racineResultat.getChildren().add(titreAlgo);

                TableColumn<String[], String> colPid = new TableColumn<>("PID");
                colPid.setCellValueFactory(data -> new SimpleStringProperty(data.getValue()[0]));
                
                TableColumn<String[], String> colDebut = new TableColumn<>("Début (t)");
                colDebut.setCellValueFactory(data -> new SimpleStringProperty(data.getValue()[1]));

                TableColumn<String[], String> colFin = new TableColumn<>("Fin (t)");
                colFin.setCellValueFactory(data -> new SimpleStringProperty(data.getValue()[2]));
                
                TableColumn<String[], String> colProcesseur = new TableColumn<>("Processeur");
                colProcesseur.setCellValueFactory(data -> new SimpleStringProperty(data.getValue()[3]));
                
                table.getColumns().addAll(colPid, colDebut, colFin, colProcesseur);
                
                List<String[]> segments = new ArrayList<>();
                try (BufferedReader lecteur = new BufferedReader(new FileReader(cheminFichierResultat))) {
                    String ligne;
                    while ((ligne = lecteur.readLine()) != null) {
                        String[] parties = ligne.split(";"); 
                        if (parties.length >= 4) {
                            try {
                                int debutSegment = Integer.parseInt(parties[1]);
                                int finSegment = Integer.parseInt(parties[2]);

                                if (debutSegment < finTemps && finSegment > debutTemps) {
                                    segments.add(parties);
                                }
                            } catch (NumberFormatException e) {
                            } 
                        }
                    }
                }
                
                table.getItems().addAll(segments);
                table.setPlaceholder(new Label("Aucun segment d'exécution dans cet intervalle de temps."));
                table.setPrefHeight(segments.size() * 30 + 30); 

                racineResultat.getChildren().add(table);

            } catch (Exception e) {
                Label erreur = new Label("Erreur de lecture du fichier " + nomFichier + " : " + e.getMessage());
                erreur.setStyle("-fx-text-fill: red;");
                racineResultat.getChildren().add(erreur);
            }
        }
        
        scrollPane.setContent(racineResultat);
        scrollPane.setFitToWidth(true);
        fenetreResultat.setScene(new Scene(scrollPane, 700, 500));
        fenetreResultat.setTitle("Segments d'exécution détaillés");
        fenetreResultat.show();
    }

    /**
     * Affiche une alerte JavaFX simplifiée.
     */
    private void showAlert(Alert.AlertType type, String header, String content) {
        Alert a = new Alert(type, content);
        a.setHeaderText(header);
        a.show();
    }

}