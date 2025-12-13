/**
 * ═══════════════════════════════════════════════════════════════════
 * SERVICE : FILTRAGE DES SEGMENTS PAR TEMPS/PROCESSEUR
 * ═══════════════════════════════════════════════════════════════════
 *
 * Fichier: TempsProcesseurService.java
 * Rôle: Fournir des fonctions utilitaires pour filtrer et grouper les
 *       segments d'exécution par numéro de processeur et par intervalle
 *       temporel. Utilisé par les vues "Au cours du temps" et "Processeur".
 *
 * DESCRIPTION:
 * Cette classe expose une méthode statique qui prend en entrée une liste
 * de segments (List<String[]>, format attendu pid;debut;fin;processeur)
 * et retourne une Map<String,List<String[]>> groupée par processeur
 * ne contenant que les segments intersectant l'intervalle demandé.
 *
 * USAGE:
 *   Map<String,List<String[]>> map = TempsProcesseurService.filtrerParIntervalle(segments, 0, 100);
 *
 * ═══════════════════════════════════════════════════════════════════
 */
package javadevapp.service;

import java.util.ArrayList;
import java.util.HashMap;
import java.util.List;
import java.util.Map;

/**
 * Service pour filtrer les segments par intervalle de temps et par processeur.
 */
public class TempsProcesseurService {

    /**
     * Grouper les segments (format attendu: pid;debut;fin;processeur) par processeur
     * et ne garder que ceux qui intersectent l'intervalle [debutTemps, finTemps).
     */
    public static Map<String, List<String[]>> filtrerParIntervalle(List<String[]> segments, int debutTemps, int finTemps) {
        Map<String, List<String[]>> segmentsParProcesseur = new HashMap<>();
        for (String[] parties : segments) {
            if (parties.length < 4) continue;
            try {
                int debutSegment = Integer.parseInt(parties[1]);
                int finSegment = Integer.parseInt(parties[2]);
                if (debutSegment < finTemps && finSegment > debutTemps) {
                    String processeur = "Processeur " + parties[3];
                    segmentsParProcesseur.computeIfAbsent(processeur, k -> new ArrayList<>()).add(parties);
                }
            } catch (NumberFormatException ignored) {
                // ignorer les lignes malformées
            }
        }
        return segmentsParProcesseur;
    }
}
