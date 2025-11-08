# projet_etudiant_complet_commentaires.py
# Version étudiant très commentée : programme d'ordonnancement avec CPU et RAM
# Chaque étape est expliquée pour que l'on comprenne tout.

import os

# afficher le répertoire courant juste pour savoir où on est
print("Répertoire courant :", os.getcwd())

# -------------------------------------------------------------
# Fonction pour lire la liste des processus depuis un fichier CSV
# -------------------------------------------------------------
def lire_processus(fichier):
    # liste qui va contenir tous les processus
    liste = []
    # ouvrir le fichier en lecture
    f = open(fichier, "r")
    lignes = f.readlines()  # lire toutes les lignes dans une liste

    # boucler sur chaque ligne, sauf la première (c'est l'en-tête)
    for l in lignes[1:]:
        l = l.strip()  # enlever les espaces et les retours à la ligne
        if l != "":  # si la ligne n'est pas vide
            p = {}  # dictionnaire pour un processus
            pieces = l.split(",")  # séparer les champs par la virgule
            p["id"] = pieces[0]  # identifiant du processus
            p["arrivee"] = int(pieces[1])  # temps d'arrivée
            p["duree"] = int(pieces[2])  # durée nécessaire pour exécuter
            p["ram"] = int(pieces[3])  # RAM nécessaire
            p["prio"] = int(pieces[4])  # priorité (pas utilisé ici)
            p["butoir"] = int(pieces[5])  # butoir ou deadline
            liste.append(p)  # ajouter le processus à la liste
    f.close()  # fermer le fichier
    return liste  # renvoyer la liste complète

# -------------------------------------------------------------
# Fonction pour lire les ressources disponibles (CPU et RAM)
# -------------------------------------------------------------
def lire_ressources(fichier):
    r = {}  # dictionnaire pour stocker les ressources
    r["cpus"] = 1  # valeur par défaut si non précisée
    r["ram"] = 0   # valeur par défaut si non précisée
    f = open(fichier, "r")
    lignes = f.readlines()
    for l in lignes:
        l = l.strip()  # enlever les espaces
        if "=" in l:  # vérifier qu'il y a une clé=valeur
            parts = l.split("=")  # séparer clé et valeur
            cle = parts[0].strip()
            val = parts[1].strip()
            # mettre la valeur dans le dictionnaire
            if cle == "cpus":
                r["cpus"] = int(val)
            elif cle == "ram":
                r["ram"] = int(val)
    f.close()
    return r  # renvoyer le dictionnaire avec cpus et ram

# -------------------------------------------------------------
# Fonction pour lire le fichier de configuration
# -------------------------------------------------------------
def lire_config(fichier):
    config = {}
    f = open(fichier, "r")
    lignes = f.readlines()
    for l in lignes:
        l = l.strip()
        if "=" in l:
            parts = l.split("=")
            cle = parts[0].strip()
            val = parts[1].strip()
            config[cle] = val  # ajouter la clé et la valeur dans config
    f.close()
    return config

# -------------------------------------------------------------
# FIFO simple avec prise en compte des ressources
# -------------------------------------------------------------
def fifo(processus, ressources):
    ncpu = ressources["cpus"]  # nombre de CPU disponibles
    ramtot = ressources["ram"]  # RAM totale disponible
    cpu_libre = []  # liste qui contient le temps jusqu'où chaque CPU est occupé
    for i in range(ncpu):
        cpu_libre.append(0)  # au départ tous les CPU sont libres à t=0
    res = []  # liste pour stocker le résultat final

    for p in processus:  # parcourir les processus dans l'ordre
        t = p["arrivee"]  # temps d'arrivée du processus
        d = p["duree"]    # durée du processus
        ramp = p["ram"]   # RAM nécessaire pour ce processus

        # chercher le CPU qui se libère le plus tôt
        mini = 0
        for i in range(ncpu):
            if cpu_libre[i] < cpu_libre[mini]:
                mini = i

        debut = max(t, cpu_libre[mini])  # le début ne peut pas être avant l'arrivée

        # vérifier la RAM disponible au moment du début
        ramutil = 0
        for s in res:  # regarder les processus déjà planifiés
            if not (debut >= s[2] or debut + d <= s[1]):  # s'il y a chevauchement
                for pp in processus:
                    if pp["id"] == s[0]:
                        ramutil += pp["ram"]  # ajouter la RAM utilisée
                        break

        # si la RAM n'est pas suffisante, on décale le début
        while ramutil + ramp > ramtot:
            debut += 1  # décaler d'une unité de temps
            ramutil = 0
            for s in res:
                if not (debut >= s[2] or debut + d <= s[1]):
                    for pp in processus:
                        if pp["id"] == s[0]:
                            ramutil += pp["ram"]
                            break

        fin = debut + d  # calculer le temps de fin
        res.append((p["id"], debut, fin, mini))  # ajouter le segment à la liste
        cpu_libre[mini] = fin  # mettre à jour le CPU choisi

    return res

# -------------------------------------------------------------
# Round Robin simple avec CPU + RAM
# -------------------------------------------------------------
def round_robin(processus, quantum, ressources):
    ncpu = ressources["cpus"]
    ramtot = ressources["ram"]

    # durée restante pour chaque processus
    duree_rest = {}
    for p in processus:
        duree_rest[p["id"]] = p["duree"]

    t = 0  # temps courant
    res = []  # résultat final
    file = []  # file des processus prêts
    cpu_etat = []  # état des CPU : None ou (pid, fin_segment)
    for i in range(ncpu):
        cpu_etat.append(None)

    # fonction interne pour calculer la RAM utilisée à un instant t
    def ram_util(ti):
        ru = 0
        for s in res:
            if s[1] <= ti < s[2]:
                pid = s[0]
                for pp in processus:
                    if pp["id"] == pid:
                        ru += pp["ram"]
                        break
        return ru

    # boucle principale
    while len(duree_rest) > 0:
        # ajouter les processus arrivés à la file
        for p in processus:
            if p["arrivee"] <= t and p not in file and p["id"] in duree_rest:
                file.append(p)

        # libérer les CPU dont le segment est terminé
        for i in range(ncpu):
            if cpu_etat[i] != None and cpu_etat[i][1] <= t:
                cpu_etat[i] = None

        # affecter CPU libres
        for i in range(ncpu):
            if cpu_etat[i] == None and len(file) > 0:
                pc = file.pop(0)
                pid = pc["id"]
                ramdisp = ramtot - ram_util(t)
                if pc["ram"] <= ramdisp:
                    dexec = min(quantum, duree_rest[pid])
                    debut = t
                    fin = t + dexec
                    res.append((pid, debut, fin, i))
                    cpu_etat[i] = (pid, fin)
                    duree_rest[pid] -= dexec
                    if duree_rest[pid] == 0:
                        del duree_rest[pid]
                    else:
                        file.append(pc)
                else:
                    file.insert(0, pc)  # remettre le processus en tête si pas assez de RAM

        # avancer le temps
        fins = []
        for i in range(ncpu):
            if cpu_etat[i] != None:
                fins.append(cpu_etat[i][1])
        if len(fins) > 0:
            t = min(fins)  # avancer au prochain événement
        else:
            t += 1  # sinon avancer de 1

    return res

# -------------------------------------------------------------
# Calculer les métriques : attente moyenne, réponse moyenne, makespan
# -------------------------------------------------------------
def calculer_metriques(res, processus):
    attente_total = 0
    reponse_total = 0

    for p in processus:
        pid = p["id"]
        debut_list = [s[1] for s in res if s[0] == pid]
        fin_list = [s[2] for s in res if s[0] == pid]
        if len(debut_list) > 0:
            debut_eff = min(debut_list)
            fin_eff = max(fin_list)
            attente_total += debut_eff - p["arrivee"]
            reponse_total += fin_eff - p["arrivee"]

    n = len(processus)
    attente_moy = attente_total / n if n > 0 else 0
    reponse_moy = reponse_total / n if n > 0 else 0
    makespan = 0
    if len(res) > 0:
        makespan = max([s[2] for s in res])
    return attente_moy, reponse_moy, makespan

# -------------------------------------------------------------
# Écrire les résultats dans un fichier
# -------------------------------------------------------------
def ecrire_resultats(fichier, res):
    f = open(fichier, "w")
    for s in res:
        f.write(str(s[0]) + "," + str(s[1]) + "," + str(s[2]) + "," + str(s[3]) + "\n")
    f.close()

# -------------------------------------------------------------
# Écrire les métriques dans un fichier
# -------------------------------------------------------------
def ecrire_metriques(fichier, nom_algo, attente, reponse, makespan):
    f = open(fichier, "a")
    f.write("== " + nom_algo + " ==\n")
    f.write("attente_moy: " + str(attente) + "\n")
    f.write("reponse_moy: " + str(reponse) + "\n")
    f.write("makespan: " + str(makespan) + "\n")
    f.write("\n")
    f.close()

# -------------------------------------------------------------
# Programme principal
# -------------------------------------------------------------
def main():
    # lire la config
    config = lire_config("config.txt")
    file_proc = config["process_file"]
    file_res = config["ressources_file"]
    file_res_fifo = config["result_file_fifo"]
    file_res_rr = config["result_file_rr"]
    file_metrics = config["metrics_file"]
    quantum = int(config.get("quantum", "2"))
    algo = config["algorithms"].split(",")

    # lire les processus et les ressources
    proc = lire_processus(file_proc)
    ressource = lire_ressources(file_res)

    # exécuter FIFO si demandé
    if "FIFO" in algo:
        r = fifo(proc, ressource)
        ecrire_resultats(file_res_fifo, r)
        att, rep, mk = calculer_metriques(r, proc)
        ecrire_metriques(file_metrics, "FIFO", att, rep, mk)

    # exécuter Round Robin si demandé
    if "RR" in algo:
        r = round_robin(proc, quantum, ressource)
        ecrire_resultats(file_res_rr, r)
        att, rep, mk = calculer_metriques(r, proc)
        ecrire_metriques(file_metrics, "RR", att, rep, mk)

    print("Terminé !")

if __name__ == "__main__":
    main()
