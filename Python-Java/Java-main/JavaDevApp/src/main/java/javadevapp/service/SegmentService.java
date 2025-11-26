/**
 * ═══════════════════════════════════════════════════════════════════
 * SERVICE : LECTURE DES SEGMENTS DE RÉSULTAT
 * ═══════════════════════════════════════════════════════════════════
 *
 * Fichier: SegmentService.java
 * Rôle: Charger les fichiers de résultats produits par le script Python
 *       (format lignes séparées par ';') et exposer une représentation
 *       mémoire simple (List<String[]>) pour consommation par le contrôleur.
 *
 * DESCRIPTION:
 * Ce service facilite la lecture des fichiers de type
 * `resultat_fifo.csv`, `resultat_rr.csv`, `resultat_priorite.csv`.
 * Il effectue un découpage simple par ';' et ignore les lignes vides.
 *
 * USAGE:
 *   List<String[]> segments = SegmentService.lireSegments(new File("resultat_fifo.csv"));
 *
 * ═══════════════════════════════════════════════════════════════════
 */
package javadevapp.service;

import java.io.BufferedReader;
import java.io.File;
import java.io.FileReader;
import java.io.IOException;
import java.util.ArrayList;
import java.util.List;
import java.util.regex.Pattern;

/**
 * Service pour la lecture des fichiers de résultats (segments d'exécution).
 */
public class SegmentService {

    /**
     * Lit un fichier de segments et retourne la liste des lignes découpées.
     *
     * Comportement :
     * - détecte automatiquement le séparateur (';' ou ',').
     * - ignore les lignes vides et les en-têtes (lignes où les champs numériques
     *   attendus ne peuvent pas être parsés).
     */
    public static List<String[]> lireSegments(File fichierResultat) throws IOException {
        List<String[]> segments = new ArrayList<>();
        try (BufferedReader br = new BufferedReader(new FileReader(fichierResultat))) {
            String ligne;
            String detectedSep = null;
            Pattern sepPattern = null;
            while ((ligne = br.readLine()) != null) {
                if (ligne.trim().isEmpty()) continue;
                if (detectedSep == null) {
                    if (ligne.contains(";")) detectedSep = ";";
                    else if (ligne.contains(",")) detectedSep = ",";
                    else detectedSep = "\\s+"; // fallback : whitespace
                    sepPattern = Pattern.compile(detectedSep);
                }
                String[] parts = sepPattern.split(ligne.trim());
                // Minimum attendu : pid, debut, fin
                if (parts.length < 3) continue;
                // Essayer de parser les champs numériques debut/fin ; si échec,
                // considérer qu'il s'agit d'une en-tête et l'ignorer.
                try {
                    Double.parseDouble(parts[1].trim());
                    Double.parseDouble(parts[2].trim());
                } catch (Exception ex) {
                    continue; // header ou ligne invalide
                }
                segments.add(parts);
            }
        }
        return segments;
    }
}
