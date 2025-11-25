package javadevapp.service;

import java.io.BufferedReader;
import java.io.File;
import java.io.IOException;
import java.io.InputStream;
import java.io.InputStreamReader;
import java.net.URL;
import java.nio.file.Files;
import java.nio.file.Path;
import java.nio.file.StandardCopyOption;
import java.util.ArrayList;
import java.util.List;
import java.util.concurrent.TimeUnit;
import java.util.logging.Level;
import java.util.logging.Logger;

/**
 * ═══════════════════════════════════════════════════════════════════
 * SERVICE DE GÉNÉRATION - DIAGRAMME DE GANTT
 * ═══════════════════════════════════════════════════════════════════
 *
 * Fichier: GanttService.java
 * Rôle: Génère des images PNG des diagrammes de Gantt en appelant le
 *       script Python `gantt.py` inclus dans les ressources.
 *
 * DESCRIPTION:
 * Ce service extrait le script Python depuis les ressources, vérifie
 * qu'un interpréteur Python et la bibliothèque `matplotlib` sont
 * disponibles (et peut lancer une installation via pip si nécessaire),
 * exécute le script sur un fichier CSV de résultats et retourne le
 * fichier PNG généré.
 *
 * MODE D'UTILISATION (depuis le contrôleur JavaFX):
 * ConfigOrdonnanceurController -> ganttService.generateImageFromCsv(csvFile)
 *                                                ↓
 *                                    Script Python `gantt.py` → PNG
 *
 * OPTIONS/FORMAT attendu par le script Python:
 *  --file <chemin_csv>    : fichier de résultats (pid;debut;fin;processeur)
 *  --output <chemin_png>  : chemin de sortie PNG
 *  --no-show              : ne pas afficher la fenêtre matplotlib
 *
 * INTERACTION:
 * - Le service gère les appels système (ProcessBuilder) et consomme
 *   les flux de sortie sans les écrire massivement sur la console afin
 *   de réduire l'impact IO et le temps d'exécution perçu.
 *
 * ═══════════════════════════════════════════════════════════════════
 */
public class GanttService {

    private static final Logger LOGGER = Logger.getLogger(GanttService.class.getName());

    /**
     * Génère une image PNG du diagramme de Gantt en appelant le script Python
     * extrait depuis les ressources. Retourne le fichier image généré ou null.
     */
    public File generateImageFromCsv(File csvFile) throws IOException, InterruptedException {
        // S'assurer que matplotlib est disponible (peut installer si besoin)
        // NOTE: cette vérification effectue un appel Python minimal qui peut
        // installer `matplotlib` via pip. Elle peut être coûteuse la première
        // fois (téléchargement/installation). Nous la laissons côté service
        // pour centraliser la gestion des dépendances Python.
        ensureMatplotlibInstalled();

        // Préparer un dossier temporaire
        Path tempDir = Files.createTempDirectory("gantt-script");
        tempDir.toFile().deleteOnExit();

        // Extraire le script 'python/gantt.py' depuis les ressources JAR
        try (InputStream in = getClass().getClassLoader().getResourceAsStream("python/gantt.py")) {
            if (in == null) throw new IOException("Ressource python/gantt.py introuvable");
            Path scriptPath = tempDir.resolve("gantt.py");
            Files.copy(in, scriptPath, StandardCopyOption.REPLACE_EXISTING);

            File outputPng = tempDir.resolve("gantt.png").toFile();

            // Utiliser l'exécutable Python détecté
            String pythonExe = findPythonExecutable();
            if (pythonExe == null) throw new IOException("Aucun Python détecté pour exécuter le script Gantt");

            // Construire la commande Python. Nous passons `--no-show` pour
            // empêcher matplotlib d'ouvrir une fenêtre GUI lorsque nous
            // exécutons le script depuis Java. Le script produit un PNG.
            ProcessBuilder pb = new ProcessBuilder(pythonExe, scriptPath.toString(), "--file", csvFile.getAbsolutePath(), "--output", outputPng.getAbsolutePath(), "--no-show");
            pb.redirectErrorStream(true);
            Process p = pb.start();

            // IMPORTANT: consommer le flux de sortie du process est nécessaire
            // pour éviter que le buffer ne bloque l'exécution du process.
            // Ici nous lisons les lignes mais ne les affichons pas pour réduire
            // la charge IO et le temps perçu. Les lignes sont logguées au
            // niveau FINE pour le debug uniquement.
            try (BufferedReader br = new BufferedReader(new InputStreamReader(p.getInputStream()))) {
                String line;
                while ((line = br.readLine()) != null) {
                    LOGGER.log(Level.FINE, "[gantt] {0}", line);
                }
            }

            // Attendre la fin du process; ce wait est court puisque la génération
            // d'une image devrait être rapide. En cas d'échec, on loggue WARNING.
            int code = p.waitFor();
            if (code != 0 && !outputPng.exists()) {
                LOGGER.log(Level.WARNING, "Script gantt terminé avec code {0} et aucun fichier PNG généré", code);
            }
            return outputPng.exists() ? outputPng : null;
        }
    }

    /**
     * Vérifie que matplotlib est installé et l'installe via pip si nécessaire.
     */
    public void ensureMatplotlibInstalled() throws IOException, InterruptedException {
        String pythonExe = findPythonExecutable();
        if (pythonExe == null) {
            // Tentative d'installation automatique pour Windows n'est pas gérée ici;
            // laisser le contrôleur décider d'une stratégie d'installation plus intrusive.
            throw new IOException("Aucun interpréteur Python trouvé. Installez Python et assurez-vous qu'il est dans le PATH.");
        }

        // Tester l'import de matplotlib. Nous utilisons `runAndWait` qui
        // exécute une commande Python minimale et applique un timeout court
        // pour éviter de bloquer si l'interpréteur est défaillant.
        int importCode = runAndWait(new ProcessBuilder(pythonExe, "-c", "import matplotlib"));
        if (importCode == 0) {
            LOGGER.log(Level.FINE, "matplotlib déjà installé");
            return;
        }

        // Vérifier la présence de pip; utiliser ensurepip si nécessaire
        int pipCheck = runAndWait(new ProcessBuilder(pythonExe, "-m", "pip", "--version"));
        if (pipCheck != 0) {
            int ensureCode = runAndWait(new ProcessBuilder(pythonExe, "-m", "ensurepip", "--upgrade"));
            if (ensureCode != 0) throw new IOException("Impossible d'initialiser pip (code " + ensureCode + ")");
        }

        // Mettre à jour pip et installer matplotlib si nécessaire.
        // runAndPrint consomme la sortie du process sans l'afficher (log FINE).
        runAndPrint(new ProcessBuilder(pythonExe, "-m", "pip", "install", "--upgrade", "pip"));

        // Installer matplotlib (peut être long la première fois)
        int installCode = runAndPrint(new ProcessBuilder(pythonExe, "-m", "pip", "install", "matplotlib"));
        if (installCode != 0) throw new IOException("Échec installation matplotlib (code " + installCode + ")");
        LOGGER.log(Level.FINE, "matplotlib installé avec succès");
    }

    /* ---------------- Helpers ---------------- */
    private String findPythonExecutable() {
        String[] candidates = {"python", "python3", "py"};
        for (String c : candidates) {
            try {
                ProcessBuilder pb = new ProcessBuilder(c, "--version");
                pb.redirectErrorStream(true);
                Process p = pb.start();
                // attendre raisonnablement et consommer la sortie minimale
                // On applique un timeout court pour ne pas bloquer la détection
                // si un exécutable répond mal.
                boolean finished = p.waitFor(5, TimeUnit.SECONDS);
                if (finished) {
                    int code = p.exitValue();
                    if (code == 0) return c;
                }
            } catch (Exception ignored) { }
        }
        return null;
    }

    private int runAndPrint(ProcessBuilder pb) throws IOException, InterruptedException {
        pb.redirectErrorStream(true);
        Process p = pb.start();
        // Lire la sortie du process sans l'afficher.
        try (BufferedReader br = new BufferedReader(new InputStreamReader(p.getInputStream()))) {
            String line;
            while ((line = br.readLine()) != null) {
                LOGGER.log(Level.FINE, "[python] {0}", line);
            }
        }
        // Attendre un délai raisonnable pour que pip/installation termine.
        p.waitFor(5, TimeUnit.MINUTES);
        return p.exitValue();
    }

    private int runAndWait(ProcessBuilder pb) throws IOException, InterruptedException {
        pb.redirectErrorStream(true);
        Process p = pb.start();
        // Attente courte pour vérifications rapides (import matplotlib, --version, ...)
        boolean finished = p.waitFor(30, TimeUnit.SECONDS);
        if (finished) return p.exitValue();
        // si le process dépasse le timeout, le tuer pour éviter blocage global
        p.destroyForcibly();
        return -1;
    }
}
