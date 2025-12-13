"""
═══════════════════════════════════════════════════════════════════
MODULE CALCUL DES MÉTRIQUES DE PERFORMANCE
═══════════════════════════════════════════════════════════════════

Fichier: metrique.py
Rôle: Calcule les métriques de performance d'un ordonnancement

DESCRIPTION:
Ce module analyse les segments d'exécution produits par les
algorithmes d'ordonnancement et calcule trois métriques clés
pour évaluer la performance.

MÉTRIQUES CALCULÉES:

1. TEMPS D'ATTENTE MOYEN:
   - Formule: (premier_debut - arrivee)
   - Mesure le délai avant le premier accès au CPU
   - Plus c'est bas, mieux c'est

2. TEMPS DE RÉPONSE MOYEN:
   - Formule: (derniere_fin - arrivee)
   - Mesure le temps total de l'arrivée à la fin complète
   - Inclut attente + exécution
   - Plus c'est bas, mieux c'est

3. MAKESPAN:
   - Formule: max(fin de tous les processus)
   - Temps total pour terminer tous les processus
   - Plus c'est bas, mieux c'est

ENTRÉE:
- res: list[tuple] = [(pid, debut, fin, cpu), ...]
  Exemple: [("P1", 0, 6, 0), ("P1", 8, 10, 0), ("P2", 6, 9, 1)]
- processus: list[dict] avec clés 'id' et 'arrivee'
  Exemple: [{"id": "P1", "arrivee": 0, ...}]

SORTIE:
Tuple (attente_moy, reponse_moy, makespan)
Exemple: (2.5, 8.33, 15)

GESTION DES SEGMENTS MULTIPLES:
Un processus peut avoir plusieurs segments (préemption).
- premier_debut = min des débuts
- derniere_fin = max des fins

UTILISATION:
Appelé par main.py après chaque exécution d'algorithme

═══════════════════════════════════════════════════════════════════
"""


def calculer_metriques(res, processus):
    """Calculer les métriques d'ordonnancement.

    Args:
        res (list of tuple): liste des segments d'exécution (pid, debut, fin)
        processus (list of dict): descriptions des processus (avec 'id' et 'arrivee')

    Returns:
        tuple: (attente_moy, reponse_moy, makespan)
    """
    # initialiser les totaux à 0
    attente_total = 0
    reponse_total = 0

    # parcourir tous les processus
    for p in processus:
        pid = p["id"]

        # créer des listes pour stocker tous les débuts et fins du processus
        debut_list = []
        fin_list = []

        # parcourir tous les segments exécutés
        for s in res:
            # vérifier si le segment correspond au processus courant
            if s[0] == pid:
                debut_list.append(s[1])  # ajouter le début
                fin_list.append(s[2])    # ajouter la fin

        # calculer les métriques pour ce processus
        if len(debut_list) > 0:
            # premier début effectif (peut y avoir plusieurs segments)
            debut_eff = min(debut_list)
            # fin effective = maximum des fins des segments
            fin_eff = max(fin_list)

            # calcul de l'attente et du temps de réponse
            attente = debut_eff - p["arrivee"]
            reponse = fin_eff - p["arrivee"]

            attente_total += attente
            reponse_total += reponse

    # nombre de processus
    n = len(processus)

    # calcul des moyennes
    if n > 0:
        attente_moy = attente_total / n
        reponse_moy = reponse_total / n
    else:
        attente_moy = 0
        reponse_moy = 0

    # calcul du makespan = temps de fin du dernier processus
    makespan = 0
    for s in res:
        if s[2] > makespan:
            makespan = s[2]

    # retourner les résultats
    return attente_moy, reponse_moy, makespan
