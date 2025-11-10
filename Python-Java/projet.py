# Projet d'ordonnancement de processus
# --------------------------------------------------
# Ce programme lit une liste de processus depuis un fichier CSV
# Chaque processus a : 
# - identifiant
# - date de soumission
# - durée
# - RAM nécessaire
# - priorité et date butoir.
#
# Le programme peut exécuter deux algorithmes d'ordonnancement :
# - FIFO
# - Round Robin avec un quantum de temps
#
# Après exécution, le programme écrit :
# 1. Les résultats de l'ordonnancement dans des fichiers CSV
#    (début, fin, CPU utilisé pour chaque processus)
# 2. Les métriques globales : attente moyenne, temps de réponse
#    moyen et makespan (fin du dernier processus)
#
# Le programme lit aussi un fichier de ressources (CPU et RAM)
# mais il ne limite pas l'exécution en fonction des ressources
# (je ne sais pas le faire)

import os

# afficher le répertoire courant juste pour savoir où on est
print("Répertoire courant :", os.getcwd())

#########################################################################################################
##### FONCTIONS DE LECTURE ET D'ÉCRITURE ##############################################################

# Fonction pour lire la liste des processus depuis un fichier CSV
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
            p["priorite"] = int(pieces[4])  # priorité (pas utilisé ici)
            p["deadline"] = int(pieces[5])  # butoir ou deadline
            liste.append(p)  # ajouter le processus à la liste
    f.close()  # fermer le fichier
    return liste  # renvoyer la liste complète


# Fonction pour lire les ressources disponibles (CPU et RAM)
def lire_ressources(fichier):
    r = {}  # dictionnaire pour stocker les ressources
    r["cpus"] = 1  # valeur par défaut 
    r["ram"] = 0   # valeur par défaut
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


# Fonction pour lire le fichier de configuration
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


######################################################################################################""
##### LES POLITIQUES D'ORDONNANCEMENT ##############################################################

# FIFO
def fifo(processus):
    temps = 0
    res = []
    for p in processus:
        # le début c'est le max entre l'arrivée et le temps courant
        debut = max(temps, p["arrivee"])
        fin = debut + p["duree"]
        res.append((p["id"], debut, fin))
        temps = fin  # avancer le temps
    return res

# ROUND ROBIN 
def round_robin(processus, quantum):
    # créer un dictionnaire avec la durée restante pour chaque processus
    duree_restante = {p["id"]: p["duree"] for p in processus}
    
    temps = 0  # temps courant
    res = []   # liste pour stocker les segments d'exécution (id, début, fin)
    
    file = processus.copy()  # copie de la liste des processus pour simuler une file
    
    # boucle principale : tant qu'il reste des processus à exécuter
    while len(duree_restante) > 0:
        # parcourir tous les processus dans la file
        for p in file.copy():  # copie pour pouvoir modifier la file pendant la boucle
            pid = p["id"]  # identifiant du processus
            # vérifier si le processus est arrivé et s'il reste du temps
            if p["arrivee"] <= temps and pid in duree_restante:
                # durée de ce segment = min(quantum, durée restante)
                d = min(quantum, duree_restante[pid])
                debut = temps  # début du segment = temps courant
                fin = debut + d  # fin du segment
                res.append((pid, debut, fin))  # ajouter le segment à la liste
                temps += d  # avancer le temps après ce segment
                duree_restante[pid] -= d  # réduire le temps restant
                # supprimer le processus s'il est terminé
                if duree_restante[pid] <= 0:
                    del duree_restante[pid]

        # avancer le temps si aucun processus n'est prêt
        if all(p["arrivee"] > temps for p in file if p["id"] in duree_restante):
            temps += 1  # incrémenter le temps pour continuer

    return res  # retourner la liste de tous les segments exécutés


#############################################################################################################
##### FONCTIONS DE CALCUL DES MÉTRIQUES ET D'ÉCRITURE DES RÉSULTATS DANS LES FICHIERS CSV  #######################################

# Calculer les métriques : attente moyenne, réponse moyenne, makespan
def calculer_metriques(res, processus):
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
            debut_eff = debut_list[0]  # on prend le premier début
            # chercher le plus petit début si plusieurs segments
            for d in debut_list:
                if d < debut_eff:
                    debut_eff = d

            fin_eff = fin_list[0]  # on prend la première fin
            # chercher le plus grand fin si plusieurs segments
            for f in fin_list:
                if f > fin_eff:
                    fin_eff = f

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



# Écrire les résultats dans un fichier
def ecrire_resultats(fichier, res):
    f = open(fichier, "w")
    # parcourir tous les segments exécutés
    for s in res:
        # récupérer chaque valeur séparément
        pid = s[0]       # identifiant du processus
        debut = s[1]     # temps de début
        fin = s[2]       # temps de fin
        # vérifier si le segment a un CPU 
        if len(s) > 3:
            cpu = s[3]   # numéro du CPU
        else:
            cpu = ""     # sinon laisser vide

        # créer la ligne à écrire dans le fichier
        ligne = str(pid) + "," + str(debut) + "," + str(fin) + "," + str(cpu) + "\n"

        f.write(ligne)

    f.close()

# Écrire les métriques dans un fichier
def ecrire_metriques(fichier, nom_algo, attente, reponse, makespan):
    f = open(fichier, "a")
    f.write("== " + nom_algo + " ==\n")
    f.write("attente_moy: " + str(attente) + "\n")
    f.write("reponse_moy: " + str(reponse) + "\n")
    f.write("makespan: " + str(makespan) + "\n")
    f.write("\n")
    f.close()

###########################################################################################################
##### PROGRAMME PRINCIPAL ###########################################################################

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
        r = fifo(proc)
        ecrire_resultats(file_res_fifo, r)
        att, rep, mk = calculer_metriques(r, proc)
        ecrire_metriques(file_metrics, "FIFO", att, rep, mk)

    # exécuter Round Robin si demandé
    if "RR" in algo:
        r = round_robin(proc, quantum)
        ecrire_resultats(file_res_rr, r)
        att, rep, mk = calculer_metriques(r, proc)
        ecrire_metriques(file_metrics, "RR", att, rep, mk)

    print("Fin du programme python !")

if __name__ == "__main__":
    main()
