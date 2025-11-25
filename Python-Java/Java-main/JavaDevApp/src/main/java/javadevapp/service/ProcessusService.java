/**
 * ═══════════════════════════════════════════════════════════════════
 * SERVICE : LECTURE DES PROCESSUS
 * ═══════════════════════════════════════════════════════════════════
 *
 * Fichier: ProcessusService.java
 * Rôle: Fournir des utilitaires pour charger et normaliser
 *       les fichiers CSV contenant la liste des processus.
 *
 * DESCRIPTION:
 * Ce service expose des méthodes statiques réutilisables par
 * `ConfigOrdonnanceurController` pour lire un CSV de processus,
 * normaliser les lignes et renvoyer une structure prête à l'emploi
 * pour les vues (TableView, etc.).
 *
 * USAGE:
 *   List<String[]> processus = ProcessusService.lireProcessus(new File("processes.csv"));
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
 * Service pour la lecture des fichiers de processus (CSV).
 * Fournit des méthodes utilitaires réutilisables par le contrôleur.
 */
public class ProcessusService {

    /**
     * Lit un fichier CSV de processus et retourne une liste de tableaux de champs.
     * Ignore la première ligne si elle contient un en-tête.
     */
    public static List<String[]> lireProcessus(File fichier) throws Exception {
        List<String[]> resultat = new ArrayList<>();
        try (BufferedReader br = new BufferedReader(new FileReader(fichier))) {
            String ligne;
            boolean first = true;
            while ((ligne = br.readLine()) != null) {
                if (first) { first = false; continue; }
                if (ligne.trim().isEmpty()) continue;
                String[] parts = ligne.split(",");
                // normaliser la longueur à 4 colonnes pour compatibilité
                if (parts.length < 4) {
                    String[] ext = new String[4];
                    for (int i = 0; i < 4; i++) ext[i] = i < parts.length ? parts[i] : "";
                    resultat.add(ext);
                } else {
                    resultat.add(parts);
                }
            }
        }
        return resultat;
    }
}
