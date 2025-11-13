"""Module ordonnanceurs

Implémente des politiques d'ordonnancement simples utilisées par le
projet: FIFO et Round-Robin. Les fonctions acceptent une liste de
processus (dictionnaires avec au moins 'id','arrivee','duree') et
retournent une liste de tuples (pid, debut, fin) représentant les
segments d'exécution.
"""


def fifo(processus):
    """Ordonnancement FIFO (first-in, first-out).

    Args:
        processus (list[dict]): liste de processus triée par arrivée

    Returns:
        list[tuple]: liste des segments (pid, debut, fin)
    """
    temps = 0
    res = []
    for p in processus:
        debut = max(temps, p["arrivee"])  # attendre si le processus n'est pas arrivé
        fin = debut + p["duree"]
        res.append((p["id"], debut, fin))
        temps = fin
    return res


def round_robin(processus, quantum):
    """Ordonnancement Round-Robin simple.

    Args:
        processus (list[dict]): liste de processus (avec 'id','arrivee','duree')
        quantum (int): quantum de temps pour chaque tranche

    Returns:
        list[tuple]: liste des segments (pid, debut, fin)
    """
    duree_restante = {p["id"]: p["duree"] for p in processus}
    temps = 0
    res = []
    file = processus.copy()

    # boucle principale: tant qu'il reste des tâches non terminées
    while len(duree_restante) > 0:
        for p in file.copy():
            pid = p["id"]
            # ne traiter que les processus déjà arrivés et toujours actifs
            if p["arrivee"] <= temps and pid in duree_restante:
                d = min(quantum, duree_restante[pid])
                debut = temps
                fin = debut + d
                res.append((pid, debut, fin))
                temps += d
                duree_restante[pid] -= d
                if duree_restante[pid] <= 0:
                    del duree_restante[pid]

        # si aucun processus présent n'est prêt, avancer le temps d'une unité
        if all(p["arrivee"] > temps for p in file if p["id"] in duree_restante):
            temps += 1

    return res

def priorite(processus):
    fich_attente = processus.copy()
    res = []
    temps = 0

    while fich_attente:
        max_p = fich_attente[0]
        for p in fich_attente:
            if p["priorite"] > max_p["priorite"]:
                max_p = p
        debut = temps
        fin = debut + max_p["duree"]
        res.append((max_p["id"], debut, fin))
        temps = fin
        fich_attente.remove(max_p)

    return res