package javadevapp.view;

/*
 * GanttView.java
 * ----------------
 * Composant JavaFX (hérite de VBox) affichant un diagramme de Gantt
 * en utilisant un `StackedBarChart<Number,String>`.
 *
 * Rôle :
 * - Recevoir une liste de segments (format attendu : String[] par ligne)
 *   où chaque élément doit respecter l'ordre : [pid, debut, fin, (cpu)].
 * - Grouper les segments en 3 lignes/lignes d'affichage (`P1`, `P2`, `P3`
 *   - assignation actuelle : round-robin basé sur l'ordre d'arrivée des PID).
 * - Construire pour chaque segment deux séries empilées :
 *     1) offset (valeur = début) rendu transparent
 *     2) durée (valeur = fin - début) colorée
 *   Ce pattern positionne horizontalement les barres aux bons instants.
 *
 * API attendue :
 * - Constructeur : `new GanttView(List<String[]> segments)`
 *   * `segments` peut être `null` ou vide.
 *   * Chaque `String[]` doit contenir au minimum 3 éléments (pid, debut, fin).
 *
 * Particularités :
 * - Le composant ne fait pas d'export PNG (fonctionnalité supprimée volontairement).
 * - Les couleurs sont déterminées par un hash du `pid` pour stabilité.
 * - Si les formats CSV/segments diffèrent (séparateur, en-tête),
 *   pré-traiter avant d'appeler ce composant (utiliser `SegmentService`).
 *
 * Utilisation :
 * - Instancier puis l'ajouter à une zone conteneur (ex: `graphiqueBox` dans
 *   `ConfigOrdonnanceurController`).
 *
 */

import javafx.application.Platform;
import javafx.collections.FXCollections;
import javafx.geometry.Insets;
import javafx.scene.text.Font;
import javafx.scene.chart.CategoryAxis;
import javafx.scene.chart.NumberAxis;
import javafx.scene.chart.StackedBarChart;
import javafx.scene.chart.XYChart;
import javafx.scene.layout.VBox;
import javafx.scene.paint.Color;

import java.util.*;

/**
 * GanttView basé sur un StackedBarChart<Number,String> :
 * - NumberAxis pour le temps (X)
 * - CategoryAxis pour les "lignes" / processus (Y)
 *
 * Implémentation : pour chaque segment on ajoute deux séries dans l'ordre :
 * - une série "offset" (valeur = début) rendue transparente
 * - une série "durée" (valeur = fin-début) colorée pour représenter la barre
 *
 * Ce pattern permet d'obtenir des barres horizontales positionnées au bon
 * endroit sur l'axe temps.
 */
public class GanttView extends VBox {

    private List<String[]> segments;

    /**
     * Crée une vue Gantt à partir des segments fournis
     *
     * Initialise la liste des segments (vide si null) et construit le diagramme
     *
     * @param segments liste des segments d'exécution (chaque élément est un tableau de chaînes)
     */
    public GanttView(List<String[]> segments) {
        this.segments = segments != null ? segments : Collections.emptyList();
        this.setPadding(new Insets(6));
        buildChart();
    }

    /**
     * Construit et affiche le diagramme de Gantt à partir des segments :
     *
     * - Répartit les processus sur un nombre fixe
     * - Calcule les bornes temporelles minimales et maximales
     * - Configure les axes et le style du graphique
     * - Crée des séries empilées et colore les durées de chaque segment
     * - Applique les couleurs de manière cohérente par processus
     *
     * Remplace le contenu de la vue par le graphique généré
     */
    private void buildChart() {
        // préparer données : 3 lanes fixes
        int lanes = 3;
        Map<String, Double> firstStart = new LinkedHashMap<>();
        for (String[] s : segments) {
            String pid = s.length > 0 ? s[0] : "?";
            double start = parseDoubleSafe(s, 1, 0);
            if (!firstStart.containsKey(pid) || start < firstStart.get(pid)) firstStart.put(pid, start);
        }
        List<String> orderedPids = new ArrayList<>(firstStart.keySet());
        orderedPids.sort(Comparator.comparingDouble(firstStart::get));

        Map<String, Integer> pidToLane = new HashMap<>();
        for (int i = 0; i < orderedPids.size(); i++) pidToLane.put(orderedPids.get(i), i % lanes);

        List<List<String[]>> laneSegments = new ArrayList<>();
        for (int i = 0; i < lanes; i++) laneSegments.add(new ArrayList<>());

        double minStart = Double.MAX_VALUE, maxEnd = Double.MIN_VALUE;
        for (String[] s : segments) {
            String pid = s.length > 0 ? s[0] : "?";
            double start = parseDoubleSafe(s, 1, 0);
            double end = parseDoubleSafe(s, 2, start);
            int lane = pidToLane.getOrDefault(pid, 0);
            laneSegments.get(lane).add(new String[]{pid, String.valueOf(start), String.valueOf(end), s.length > 3 ? s[3] : "-1"});
            if (start < minStart) minStart = start;
            if (end > maxEnd) maxEnd = end;
        }
        if (minStart == Double.MAX_VALUE) minStart = 0;
        if (maxEnd == Double.MIN_VALUE) maxEnd = minStart + 1;

        // axes
        NumberAxis timeAxis = new NumberAxis(minStart, maxEnd, Math.max(1, (maxEnd - minStart) / 10.0));
        timeAxis.setLabel("Temps");
        CategoryAxis processAxis = new CategoryAxis();
        List<String> categories = new ArrayList<>();
        for (int i = 0; i < lanes; i++) categories.add("P" + (i + 1));
        processAxis.setCategories(FXCollections.observableArrayList(categories));
        processAxis.setLabel("Processus");

        StackedBarChart<Number, String> chart = new StackedBarChart<>(timeAxis, processAxis);
        chart.setLegendVisible(false);
        // augmenter l'espacement vertical entre les catégories pour rendre
        // les barres plus épaisses/visibles
        chart.setCategoryGap(50);
        chart.setAnimated(false);
        // hauteur augmentée par défaut et par ligne (plus d'espace vertical)
        chart.setPrefHeight(Math.max(350, lanes * 140));

        // augmenter la taille des labels des axes pour meilleure lisibilité
        timeAxis.setTickLabelFont(Font.font(14));
        processAxis.setTickLabelFont(Font.font(14));
        timeAxis.setStyle("-fx-label-padding: 6 0 0 0; -fx-font-weight: bold;");
        processAxis.setStyle("-fx-label-padding: 0 6 0 0; -fx-font-weight: bold;");

        // Construire les séries : pour chaque segment, ajouter une série offset (transparent)
        // puis une série durée (colorée). On doit ajouter les séries dans l'ordre pour le stacking.
        List<Color> palette = Arrays.asList(
                Color.web("#1f77b4"), Color.web("#ff7f0e"), Color.web("#2ca02c"),
                Color.web("#d62728"), Color.web("#9467bd"));

        List<XYChart.Series<Number, String>> allSeries = new ArrayList<>();
        List<Boolean> isDuration = new ArrayList<>();
        List<Color> seriesColor = new ArrayList<>();

        for (int lane = 0; lane < lanes; lane++) {
            String laneCat = "P" + (lane + 1);
            List<String[]> segs = laneSegments.get(lane);
            // trier par start
            segs.sort(Comparator.comparingDouble(s -> parseDoubleSafe(s, 1, 0)));
            for (int si = 0; si < segs.size(); si++) {
                String[] seg = segs.get(si);
                double start = parseDoubleSafe(seg, 1, 0);
                double end = parseDoubleSafe(seg, 2, start);
                double dur = Math.max(0, end - start);

                // offset series
                XYChart.Series<Number, String> offsetSeries = new XYChart.Series<>();
                offsetSeries.getData().add(new XYChart.Data<>(start, laneCat));
                allSeries.add(offsetSeries);
                isDuration.add(false);
                seriesColor.add(null);

                // duration series
                XYChart.Series<Number, String> durSeries = new XYChart.Series<>();
                durSeries.getData().add(new XYChart.Data<>(dur, laneCat));
                allSeries.add(durSeries);
                isDuration.add(true);
                // pick color by pid hash for consistency
                int colorIndex = Math.abs(seg[0].hashCode()) % palette.size();
                seriesColor.add(palette.get(colorIndex));
            }
        }

        // ajouter toutes les séries au chart
        for (XYChart.Series<Number, String> s : allSeries) chart.getData().add(s);

        // appliquer styles aux bars (transparent pour offsets, couleur pour durations)
        Platform.runLater(() -> {
            for (int si = 0; si < allSeries.size(); si++) {
                XYChart.Series<Number, String> s = allSeries.get(si);
                boolean dur = isDuration.get(si);
                Color c = seriesColor.get(si);
                for (XYChart.Data<Number, String> d : s.getData()) {
                    if (d.getNode() != null) {
                        if (!dur) {
                            d.getNode().setStyle("-fx-bar-fill: transparent;");
                        } else {
                            String hex = toHex(c != null ? c : Color.web("#999999"));
                            d.getNode().setStyle("-fx-bar-fill: " + hex + ";");
                        }
                    }
                }
            }
        });

        this.getChildren().clear();
        this.getChildren().add(chart);
    }

    /**
     * Tente de parser un double à partir d'un tableau de chaînes
     *
     * Retourne la valeur par défaut si l'index est hors limites
     * ou si la conversion échoue
     *
     * @param arr   tableau de chaînes
     * @param idx   index de la valeur à parser
     * @param def   valeur par défaut si parsing impossible
     * @return      la valeur parsée ou la valeur par défaut
     */
    private static double parseDoubleSafe(String[] arr, int idx, double def) {
        try {
            if (arr.length > idx) return Double.parseDouble(arr[idx]);
        } catch (Exception ignored) {
        }
        return def;
    }

    /**
     * Convertit une couleur JavaFX en représentation hexadécimale HTML
     *
     * @param c couleur JavaFX à convertir
     * @return  code hexadécimal correspondant à la couleur
     */
    private static String toHex(Color c) {
        int r = (int) Math.round(c.getRed() * 255);
        int g = (int) Math.round(c.getGreen() * 255);
        int b = (int) Math.round(c.getBlue() * 255);
        return String.format("#%02x%02x%02x", r, g, b);
    }
}
