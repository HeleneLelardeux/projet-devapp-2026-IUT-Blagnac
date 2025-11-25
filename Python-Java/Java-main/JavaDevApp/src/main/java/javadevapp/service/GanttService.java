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

/**
 * Service responsable des opérations liées au diagramme de Gantt.
 *
 * Ce service gère :
 * - la génération d'une image Gantt à partir d'un CSV en appelant le script Python
 * - la vérification/installation de matplotlib (et Python si besoin sur Windows)
 *
 * L'objectif est de séparer la logique système (ProcessBuilder, téléchargement,
 * installation) de la couche UI (JavaFX) qui reste dans le contrôleur.
 */
public class GanttService {

    /**
     * Génère une image PNG du diagramme de Gantt en appelant le script Python
     * extrait depuis les ressources. Retourne le fichier image généré ou null.
     */
    public File generateImageFromCsv(File csvFile) throws IOException, InterruptedException {
        // S'assurer que matplotlib est disponible (peut installer si besoin)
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

            ProcessBuilder pb = new ProcessBuilder(pythonExe, scriptPath.toString(), "--file", csvFile.getAbsolutePath(), "--output", outputPng.getAbsolutePath(), "--no-show");
            pb.redirectErrorStream(true);
            Process p = pb.start();

            try (BufferedReader br = new BufferedReader(new InputStreamReader(p.getInputStream()))) {
                String line;
                while ((line = br.readLine()) != null) System.out.println("[gantt] " + line);
            }

            int code = p.waitFor();
            if (code != 0 && !outputPng.exists()) {
                System.err.println("Script gantt terminé avec code " + code + " et aucun fichier PNG généré");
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

        // Tester l'import de matplotlib
        int importCode = runAndWait(new ProcessBuilder(pythonExe, "-c", "import matplotlib"));
        if (importCode == 0) {
            System.out.println("[GanttService] matplotlib déjà installé");
            return;
        }

        // Vérifier la présence de pip; utiliser ensurepip si nécessaire
        int pipCheck = runAndWait(new ProcessBuilder(pythonExe, "-m", "pip", "--version"));
        if (pipCheck != 0) {
            int ensureCode = runAndWait(new ProcessBuilder(pythonExe, "-m", "ensurepip", "--upgrade"));
            if (ensureCode != 0) throw new IOException("Impossible d'initialiser pip (code " + ensureCode + ")");
        }

        // Mettre à jour pip
        runAndPrint(new ProcessBuilder(pythonExe, "-m", "pip", "install", "--upgrade", "pip"));

        // Installer matplotlib
        int installCode = runAndPrint(new ProcessBuilder(pythonExe, "-m", "pip", "install", "matplotlib"));
        if (installCode != 0) throw new IOException("Échec installation matplotlib (code " + installCode + ")");
        System.out.println("[GanttService] matplotlib installé avec succès");
    }

    /* ---------------- Helpers ---------------- */
    private String findPythonExecutable() {
        String[] candidates = {"python", "python3", "py"};
        for (String c : candidates) {
            try {
                ProcessBuilder pb = new ProcessBuilder(c, "--version");
                pb.redirectErrorStream(true);
                Process p = pb.start();
                int code = p.waitFor();
                if (code == 0) return c;
            } catch (Exception ignored) { }
        }
        return null;
    }

    private int runAndPrint(ProcessBuilder pb) throws IOException, InterruptedException {
        pb.redirectErrorStream(true);
        Process p = pb.start();
        try (BufferedReader br = new BufferedReader(new InputStreamReader(p.getInputStream()))) {
            String line;
            while ((line = br.readLine()) != null) System.out.println("[python] " + line);
        }
        return p.waitFor();
    }

    private int runAndWait(ProcessBuilder pb) throws IOException, InterruptedException {
        pb.redirectErrorStream(true);
        Process p = pb.start();
        return p.waitFor();
    }
}
