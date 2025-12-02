package javadevapp.service;

import javafx.scene.Scene;
import javafx.scene.canvas.Canvas;
import javafx.scene.canvas.GraphicsContext;
import javafx.scene.control.Label;
import javafx.scene.control.ScrollPane;
import javafx.scene.layout.VBox;
import javafx.scene.paint.Color;
import javafx.stage.Stage;

import java.io.BufferedReader;
import java.io.File;
import java.io.FileReader;
import java.util.*;

/**
 * Vue pour créer la visua de la période sur processus
 * Affiche pour chaque processus :
 * - Les périodes d'exécutions en vert
 * - Les périodes d'attente en jaune
 */
public class VisualisationTemporelleService {

    private static final int HAUTEUR_LIGNE = 40;
    private static final int MARGE_GAUCHE = 100;
    private static final int MARGE_HAUT = 50;
    private static final int PIXELS_PAR_UNITE_TEMPS = 30;
    private static final int HAUTEUR_BARRE = 25;

    /**
     * Un segment d'exécution
     */
    private static class Segment {
        String processId;
        int debut;
        int fin;
        String processeur;

        Segment(String processId, int debut, int fin, String processeur) {
            this.processId = processId;
            this.debut = debut;
            this.fin = fin;
            this.processeur = processeur;
        }
    }

    /**
     * Classe représentant les informations d'un processus
     */
    private static class InfoProcessus {
        String id;
        int arrivee;
        int duree;

        InfoProcessus(String id, int arrivee, int duree) {
            this.id = id;
            this.arrivee = arrivee;
            this.duree = duree;
        }
    }

    /**
     * Affiche une nouvelle fenêtre
     */
    public void afficherVisualisationTemporelle(File fichierProcessus, File fichierResultat, String nomAlgo) {
        List<File> fichiers = new ArrayList<>();
        List<String> noms = new ArrayList<>();
        fichiers.add(fichierResultat);
        noms.add(nomAlgo);
        afficherVisualisationTemporelleMultiple(fichierProcessus, fichiers, noms);
    }

    /**
     * Affiche plusieurs visualisations (une par fichier de résultats) 
     */
    public void afficherVisualisationTemporelleMultiple(File fichierProcessus, List<File> fichiersResultat, List<String> nomsAlgo) {
        try {
            Map<String, InfoProcessus> processusMap = lireInfoProcessus(fichierProcessus);

            VBox blocGraphique = new VBox(20);
            blocGraphique.setStyle("-fx-padding: 15; -fx-background-color: white;");

            Label titreGlobal = new Label("Visualisation Temporelle");
            titreGlobal.setStyle("-fx-font-size: 16px; -fx-font-weight: bold;");
            blocGraphique.getChildren().add(titreGlobal);

            for (int i = 0; i < fichiersResultat.size(); i++) {
                File fichierResultat = fichiersResultat.get(i);
                String nomAlgo = (nomsAlgo != null && i < nomsAlgo.size()) ? nomsAlgo.get(i) : "Algorithme";

                List<Segment> segments = lireSegmentsExecution(fichierResultat);

                Map<String, List<Segment>> segmentsParProcessus = new TreeMap<>();
                for (Segment seg : segments) {
                    segmentsParProcessus.computeIfAbsent(seg.processId, k -> new ArrayList<>()).add(seg);
                }

                // Tri des segments
                for (List<Segment> segs : segmentsParProcessus.values()) {
                    segs.sort(Comparator.comparingInt(s -> s.debut));
                }

                int tempsMax = segments.stream().mapToInt(s -> s.fin).max().orElse(100);

                int largeurCanvas = MARGE_GAUCHE + (tempsMax + 2) * PIXELS_PAR_UNITE_TEMPS;
                int hauteurCanvas = MARGE_HAUT + segmentsParProcessus.size() * HAUTEUR_LIGNE + 50;

                Canvas canvas = new Canvas(largeurCanvas, hauteurCanvas);
                GraphicsContext gc = canvas.getGraphicsContext2D();

                dessinerVisualisationTemporelle(gc, segmentsParProcessus, processusMap, tempsMax);

                Label sousTitre = new Label("Algorithme : " + nomAlgo);
                sousTitre.setStyle("-fx-font-size: 14px; -fx-font-weight: bold;");

                VBox bloc = new VBox(8);
                bloc.setStyle("-fx-background-color: #ffffff; -fx-padding: 10; -fx-border-radius: 4; -fx-background-radius: 4; -fx-alignment: center;");
                bloc.getChildren().addAll(sousTitre, canvas);
                
                VBox contenuCentrage = new VBox(bloc);
                contenuCentrage.setStyle("-fx-alignment: center;");
                blocGraphique.getChildren().add(contenuCentrage);
            }

            ScrollPane scrollPane = new ScrollPane(blocGraphique);
            scrollPane.setFitToWidth(true);
            scrollPane.setPrefHeight(700);

            Stage stage = new Stage();
            stage.setTitle("Chronologie des Processus");
            stage.setScene(new Scene(scrollPane, 800, 700));
            stage.show();

        } catch (Exception e) {
            e.printStackTrace();
        }
    }

    /**
     * Lire les infos processus depuis le CSV
     */
    private Map<String, InfoProcessus> lireInfoProcessus(File fichier) throws Exception {
        Map<String, InfoProcessus> map = new HashMap<>();
        
        try (BufferedReader br = new BufferedReader(new FileReader(fichier))) {
            String ligne = br.readLine(); // Pour ignorer l'en-tête sinon c'est full bug
            
            while ((ligne = br.readLine()) != null) {
                String[] parts = ligne.split(",");
                if (parts.length >= 3) {
                    String id = parts[0].trim();
                    int arrivee = Integer.parseInt(parts[1].trim());
                    int duree = Integer.parseInt(parts[2].trim());
                    map.put(id, new InfoProcessus(id, arrivee, duree));
                }
            }
        }
        
        return map;
    }

    /**
     * Lire les segments d'exécution depuis le fichier de résultats
     */
    private List<Segment> lireSegmentsExecution(File fichier) throws Exception {
        List<Segment> segments = new ArrayList<>();
        
        try (BufferedReader br = new BufferedReader(new FileReader(fichier))) {
            String premiereLigne = br.readLine();
            // Détecter le délimiteur (comme dans gantt.py) et gérer les en-têtes éventuels
            char delim = ',';
            if (premiereLigne != null) {
                if (premiereLigne.contains(";")) delim = ';';
                else if (premiereLigne.contains(",")) delim = ','; // si lunix ou autre
            }

            if (premiereLigne != null) {
                String[] partsFirst = premiereLigne.split(String.valueOf(delim));
                boolean headerLikely = false;
                if (partsFirst.length >= 2) {
                    String second = partsFirst[1].toLowerCase();
                    if (second.contains("debut") || second.contains("start") || second.contains("arrivee") || second.contains("time")) {
                        headerLikely = true;
                    }
                }

                if (!headerLikely) {
                    if (partsFirst.length >= 3) {
                        String processId = partsFirst[0].trim();
                        int debut = (int) Math.round(Double.parseDouble(partsFirst[1].trim()));
                        int fin = (int) Math.round(Double.parseDouble(partsFirst[2].trim()));
                        String processeur = partsFirst.length >= 4 ? partsFirst[3].trim() : "CPU";
                        segments.add(new Segment(processId, debut, fin, processeur));
                    }
                }
            }

            String ligne;
            while ((ligne = br.readLine()) != null) {
                ligne = ligne.trim();
                if (ligne.isEmpty()) continue;

                String[] parts = ligne.split(String.valueOf(delim));

                // Accepter 3 ou 4 colonnes
                if (parts.length >= 3) {
                    String processId = parts[0].trim();
                    int debut = (int) Math.round(Double.parseDouble(parts[1].trim()));
                    int fin = (int) Math.round(Double.parseDouble(parts[2].trim()));
                    String processeur = parts.length >= 4 ? parts[3].trim() : "CPU";

                    segments.add(new Segment(processId, debut, fin, processeur));
                } 
            }
        }
        return segments;
    }

    /**
     * Dessine la visualisation temporelle complète
     */
    private void dessinerVisualisationTemporelle(
            GraphicsContext gc,
            Map<String, List<Segment>> segmentsParProcessus,
            Map<String, InfoProcessus> processusMap,
            int tempsMax) {
        
        // Fond blanc de base
        gc.setFill(Color.web("#f6f6f6"));
        gc.fillRect(0, 0, gc.getCanvas().getWidth(), gc.getCanvas().getHeight());

        // Dessiner l'axe du temps
        gc.setStroke(Color.BLACK);
        gc.setLineWidth(2);
        gc.strokeLine(MARGE_GAUCHE, MARGE_HAUT - 20, 
                     MARGE_GAUCHE + tempsMax * PIXELS_PAR_UNITE_TEMPS, MARGE_HAUT - 20);

        // Marques de temps
        gc.setFont(javafx.scene.text.Font.font("Arial", 10));
        gc.setFill(Color.BLACK);
        for (int t = 0; t <= tempsMax; t += Math.max(1, tempsMax / 20)) {
            int x = MARGE_GAUCHE + t * PIXELS_PAR_UNITE_TEMPS;
            gc.strokeLine(x, MARGE_HAUT - 20, x, MARGE_HAUT - 15);
            gc.fillText(String.valueOf(t), x - 5, MARGE_HAUT - 25);
        }

        // Dessiner chaque processus
        int y = MARGE_HAUT;
        for (Map.Entry<String, List<Segment>> entry : segmentsParProcessus.entrySet()) {
            String processId = entry.getKey();
            List<Segment> segments = entry.getValue();
            InfoProcessus info = processusMap.get(processId);

            // Nom du processus
            gc.setFont(javafx.scene.text.Font.font("Arial", javafx.scene.text.FontWeight.BOLD, 12));
            gc.setFill(Color.BLACK);
            gc.fillText(processId, 10, y + HAUTEUR_BARRE / 2 + 5);

            if (info != null) {
                dessinerLigneProcessus(gc, segments, info, y);
            }

            y += HAUTEUR_LIGNE;
        }
    }

    /**
     * Dessine la ligne temporelle pour un processus
     */
    private void dessinerLigneProcessus(GraphicsContext gc, List<Segment> segments, InfoProcessus info, int y) {
        int tempsActuel = info.arrivee;
        int tempsFin = info.arrivee + info.duree;

        // Définir les couleurs
        Color couleurExecution = Color.rgb(76, 175, 80); // Vert pour actif
        Color couleurAttente = Color.rgb(255, 193, 7, 0.5); // Jaune pour attente
        
        for (Segment seg : segments) {
            // Période d'attente avant ce segment
            if (tempsActuel < seg.debut) {
                dessinerBarre(gc, tempsActuel, seg.debut, y, couleurAttente, "");
            }

            // Période d'exécution
            dessinerBarre(gc, seg.debut, seg.fin, y, couleurExecution, seg.processeur);
            
            tempsActuel = seg.fin;
        }

        // Attente finale si nécessaire
        if (tempsActuel < tempsFin) {
            dessinerBarre(gc, tempsActuel, tempsFin, y, couleurAttente, "");
        }

        // Ligne de base
        gc.setStroke(Color.GRAY);
        gc.setLineWidth(1);
        gc.strokeRect(MARGE_GAUCHE + info.arrivee * PIXELS_PAR_UNITE_TEMPS, y,
                     info.duree * PIXELS_PAR_UNITE_TEMPS, HAUTEUR_BARRE);
    }

    /**
     * Dessine une barre colorée représentant une période
     */
    private void dessinerBarre(GraphicsContext gc, int debut, int fin, int y, Color couleur, String texte) {
        int x = MARGE_GAUCHE + debut * PIXELS_PAR_UNITE_TEMPS;
        int largeur = (fin - debut) * PIXELS_PAR_UNITE_TEMPS;

        // Remplir la barre
        gc.setFill(couleur);
        gc.fillRect(x, y, largeur, HAUTEUR_BARRE);

        // Bordure
        gc.setStroke(Color.DARKGRAY);
        gc.setLineWidth(1);
        gc.strokeRect(x, y, largeur, HAUTEUR_BARRE);

        // Texte (ID processeur pour les périodes d'exécution)
        if (!texte.isEmpty() && largeur > 30) {
            gc.setFill(Color.WHITE);
            gc.setFont(javafx.scene.text.Font.font("Arial", javafx.scene.text.FontWeight.BOLD, 10));
            gc.fillText(texte, x + largeur / 2 - 10, y + HAUTEUR_BARRE / 2 + 4);
        }
    }
}