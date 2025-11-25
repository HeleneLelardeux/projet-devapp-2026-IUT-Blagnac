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
import java.util.ArrayList;
import java.util.List;

/**
 * Service pour la lecture des fichiers de résultats (segments d'exécution).
 */
public class SegmentService {

    /**
     * Lit un fichier de segments (séparateur ';') et retourne la liste des lignes découpées.
     */
    public static List<String[]> lireSegments(File fichierResultat) throws Exception {
        List<String[]> segments = new ArrayList<>();
        try (BufferedReader br = new BufferedReader(new FileReader(fichierResultat))) {
            String ligne;
            while ((ligne = br.readLine()) != null) {
                if (ligne.trim().isEmpty()) continue;
                String[] parts = ligne.split(";");
                segments.add(parts);
            }
        }
        return segments;
    }
}
