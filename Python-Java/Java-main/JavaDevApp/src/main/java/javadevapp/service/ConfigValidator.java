package javadevapp.service;

import javadevapp.model.ConfigOrdonnanceur;

/**
 * ═══════════════════════════════════════════════════════════════════
 * SERVICE DE VALIDATION - CONFIGURATION
 * ═══════════════════════════════════════════════════════════════════
 * 
 * Fichier: ConfigValidator.java
 * Rôle: Valide la configuration avant exécution des scripts Python
 * 
 * DESCRIPTION:
 * Ce service vérifie que tous les paramètres nécessaires sont présents
 * et valides avant de lancer l'ordonnancement. Il retourne une liste
 * d'erreurs si la configuration est incomplète.
 * 
 * VALIDATIONS EFFECTUÉES:
 * ✓ Présence du fichier processes.csv
 * ✓ Présence du fichier ressources.txt
 * ✓ Présence du fichier de sortie metriques.txt
 * ✓ Au moins un algorithme sélectionné
 * ✓ Quantum valide (> 0) si Round Robin sélectionné
 * 
 * INTERACTION:
 * ConfigOrdonnanceurController → validerConfiguration() → retourne erreurs
 * 
 * ═══════════════════════════════════════════════════════════════════
 */
public class ConfigValidator {

    /**
     * Valide la configuration saisie par l'utilisateur
     * @param config L'objet contenant les chemins de fichiers
     * @param fifo True si FIFO est coché
     * @param priorite True si Priorité est coché
     * @param rr True si Round Robin est coché
     * @param quantumText Valeur textuelle du quantum
     * @return String contenant les erreurs (vide si pas d'erreur)
     */
    public String validerConfiguration(ConfigOrdonnanceur config, boolean fifo, boolean priorite, boolean rr, String quantumText) {
        StringBuilder erreurs = new StringBuilder();

        if (config.getFichierProcessus().isEmpty()) {
            erreurs.append("- Veuillez sélectionner le fichier des processus\n");
        }
        if (config.getFichierRessources().isEmpty()) {
            erreurs.append("- Veuillez sélectionner le fichier des ressources\n");
        }
        if (config.getFichierMetriques().isEmpty()) {
            erreurs.append("- Veuillez sélectionner le fichier de sortie des métriques\n");
        }
        if (!fifo && !priorite && !rr) {
            erreurs.append("- Veuillez sélectionner au moins un algorithme d'ordonnancement\n");
        }
        if (rr) {
            if (quantumText.isEmpty()) {
                erreurs.append("- Veuillez spécifier un quantum pour Round Robin\n");
            } else {
                try {
                    int quantum = Integer.parseInt(quantumText);
                    if (quantum <= 0) erreurs.append("- Le quantum doit être positif\n");
                } catch (NumberFormatException e) {
                    erreurs.append("- Le quantum doit être un entier valide\n");
                }
            }
        }
        return erreurs.toString();
    }
}
