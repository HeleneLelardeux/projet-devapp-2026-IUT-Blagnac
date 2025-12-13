"""
Module ordonnanceurs

Implémente des politiques d'ordonnancement simples utilisées par le
projet: FIFO, Round-Robin et Priorité.
Les fonctions acceptent une liste de processus (dictionnaires avec au moins
'id','arrivee','duree', et éventuellement 'ram','priorite') et
retournent une liste de tuples (pid, debut, fin, cpu) représentant les
segments d'exécution.
"""
"""
Module ordonnanceurs

Implémente des politiques d'ordonnancement simples utilisées par le
projet: FIFO, Round-Robin et Priorité.
Les fonctions acceptent une liste de processus (dictionnaires avec au moins
'id','arrivee','duree', et éventuellement 'ram','priorite') et
retournent une liste de tuples (pid, debut, fin, cpu) représentant les
segments d'exécution.
"""
"""
Module ordonnanceurs

Implémente des politiques d'ordonnancement avec parallélisme multi-CPU :
FIFO, Round-Robin et Priorité.
Chaque fonction retourne une liste de tuples (pid, debut, fin, cpu).
"""

def fifo(processus, nb_cpu=1, ram_totale=123):
    """Ordonnancement FIFO."""
    temps_cpu = [0] * nb_cpu
    res = []
    for p in processus:
        # moment où chaque CPU peut démarrer ce processus
        dispo = [max(temps_cpu[i], p["arrivee"]) for i in range(nb_cpu)]
        cpu = min(range(nb_cpu), key=lambda i: dispo[i])
        debut = dispo[cpu]
        if p.get("ram", 0) <= ram_totale:
            fin = debut + p["duree"]
            res.append((p["id"], debut, fin, cpu))
            temps_cpu[cpu] = fin
        else:
            print(f"Processus {p['id']} ignoré (RAM insuffisante)")
    return res


def round_robin(processus, quantum, nb_cpu=1, ram_totale=123):
    """Round Robin."""
    duree_restante = {p["id"]: p["duree"] for p in processus}
    temps_cpu = [0] * nb_cpu
    res = []
    file = processus.copy()

    while duree_restante:
        for p in file.copy():
            pid = p["id"]
            if pid not in duree_restante:
                continue
            # moment où chaque CPU peut démarrer ce processus
            dispo = [max(temps_cpu[i], p["arrivee"]) for i in range(nb_cpu)]
            cpu = min(range(nb_cpu), key=lambda i: dispo[i])
            debut = dispo[cpu]
            if p["ram"] <= ram_totale:
                d = min(quantum, duree_restante[pid])
                fin = debut + d
                res.append((pid, debut, fin, cpu))
                temps_cpu[cpu] = fin
                duree_restante[pid] -= d
                if duree_restante[pid] <= 0:
                    del duree_restante[pid]
            else:
                print(f"Processus {pid} ignoré (RAM insuffisante)")
                del duree_restante[pid]
    return res


def priorite(processus, nb_cpu=1, ram_totale=123):
    """Ordonnancement ."""
    fich_attente = processus.copy()
    temps_cpu = [0] * nb_cpu
    res = []

    while fich_attente:
        # choisir le processus avec la plus haute priorité
        max_p = max(fich_attente, key=lambda p: p["priorite"])
        # moment où chaque CPU peut démarrer ce processus
        dispo = [max(temps_cpu[i], max_p["arrivee"]) for i in range(nb_cpu)]
        cpu = min(range(nb_cpu), key=lambda i: dispo[i])
        debut = dispo[cpu]
        if max_p["ram"] <= ram_totale:
            fin = debut + max_p["duree"]
            res.append((max_p["id"], debut, fin, cpu))
            temps_cpu[cpu] = fin
        else:
            print(f"Processus {max_p['id']} ignoré (RAM insuffisante)")
        fich_attente.remove(max_p)
    return res

