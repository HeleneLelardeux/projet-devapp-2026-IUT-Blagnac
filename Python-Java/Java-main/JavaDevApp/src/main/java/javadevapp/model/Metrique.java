package javadevapp.model;

/**
 * ═══════════════════════════════════════════════════════════════════
 * MODÈLE DE DONNÉES - MÉTRIQUES D'ORDONNANCEMENT
 * ═══════════════════════════════════════════════════════════════════
 * 
 * Fichier: Metrique.java
 * Rôle: Représente les métriques de performance d'un algorithme
 * 
 * DESCRIPTION:
 * Cette classe encapsule les résultats de performance calculés par
 * les scripts Python pour un algorithme d'ordonnancement donné.
 * 
 * MÉTRIQUES STOCKÉES:
 * - algo: Nom de l'algorithme (FIFO, RR, PRIORITE)
 * - attente: Temps d'attente moyen avant l'exécution
 * - reponse: Temps de réponse moyen (fin - arrivée)
 * - makespan: Temps total d'exécution de tous les processus
 * 
 * UTILISATION:
 * - Lecture depuis le fichier metriques.txt (via MetriqueService)
 * - Affichage dans les graphiques JavaFX (BarChart)
 * 
 * ═══════════════════════════════════════════════════════════════════
 */
public class Metrique {
    private String algo;      // Nom de l'algorithme
    private double attente;   // Temps d'attente moyen
    private double reponse;   // Temps de réponse moyen
    private double makespan;  // Temps total d'exécution

    /**
     * Constructeur pour créer une métrique
     * @param algo Nom de l'algorithme (FIFO, RR, PRIORITE)
     * @param attente Temps d'attente moyen
     * @param reponse Temps de réponse moyen
     * @param makespan Temps total (makespan)
     */
    public Metrique(String algo, double attente, double reponse, double makespan) {
        this.algo = algo;
        this.attente = attente;
        this.reponse = reponse;
        this.makespan = makespan;
    }

    // Getter pour algo
    public String getAlgo() {
        return algo;
    }

    // Getter pour attente
    public double getAttente() {
        return attente;
    }

    // Getter pour reponse
    public double getReponse() {
        return reponse;
    }

    // Getter pour makespan
    public double getMakespan() {
        return makespan;
    }
}

