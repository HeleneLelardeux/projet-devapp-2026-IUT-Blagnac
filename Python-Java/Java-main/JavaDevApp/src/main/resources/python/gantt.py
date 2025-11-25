#!/usr/bin/env python3
"""
═══════════════════════════════════════════════════════════════════
GÉNÉRATEUR DE DIAGRAMME DE GANTT
═══════════════════════════════════════════════════════════════════

Fichier: gantt.py
Rôle: Crée des diagrammes de Gantt à partir des fichiers CSV de résultats

DESCRIPTION:
Ce script lit les segments d'exécution produits par les algorithmes
d'ordonnancement et génère un diagramme de Gantt visuel avec matplotlib.
Chaque segment est coloré selon le CPU qui l'exécute.

ENTRÉE:
Fichier CSV au format: pid;debut;fin;cpu
Exemple:
  P1;0;6;0      # P1 s'exécute de t=0 à t=6 sur CPU 0
  P2;6;9;1      # P2 s'exécute de t=6 à t=9 sur CPU 1
  P3;9;15;0     # P3 s'exécute de t=9 à t=15 sur CPU 0

SORTIE:
Diagramme de Gantt (affichage fenêtre ou PNG) avec:
- Axe Y: Liste des processus (P1, P2, P3...)
- Axe X: Temps (0 → makespan)
- Barres colorées par CPU (bleu=CPU0, orange=CPU1, etc.)
- Labels sur chaque segment: "PID (CPU X)"
- Légende des couleurs CPU

UTILISATION EN LIGNE DE COMMANDE:
  # Afficher le diagramme dans une fenêtre
  python gantt.py --file resultat_fifo.csv

  # Sauvegarder en PNG sans afficher
  python gantt.py --file resultat_fifo.csv --output gantt.png --no-show

  # Détection automatique du fichier dans ./Resultats/
  python gantt.py

APPELÉ PAR:
Java → ProcessBuilder("python", "gantt.py", "--file", "X.csv", "--output", "Y.png", "--no-show")

DÉPENDANCES:
- matplotlib >= 3.5.0 (installé automatiquement par Java si absent)

═══════════════════════════════════════════════════════════════════
"""
import argparse
import csv
import os
import sys
from collections import defaultdict, OrderedDict

try:
    import matplotlib.pyplot as plt
    from matplotlib.cm import get_cmap
except Exception as e:
    print("Le module matplotlib est requis. Installez-le avec: pip install matplotlib")
    raise


def detect_delimiter(line: str):
    if ";" in line:
        return ";"
    elif "," in line:
        return ","
    else:
        return None


def read_result_file(path: str):
    if not os.path.exists(path):
        raise FileNotFoundError(path)

    segments = []  # list of (pid, start, end, cpu)

    with open(path, "r", encoding="utf-8") as f:
        lines = [l.strip() for l in f.readlines() if l.strip()]
        if not lines:
            return segments

        # détecter le délimiteur à partir de la première ligne non vide
        delim = detect_delimiter(lines[0])
        if delim is None:
            # en dernier recours, on conservera None et on testera ';' ou ',' plus bas
            delim = None

        for l in lines:
            # essayer ';' puis ',' si aucun délimiteur déterminé
            if delim is None:
                if ";" in l:
                    parts = l.split(";")
                else:
                    parts = l.split(",")
            else:
                parts = l.split(delim)

            # certains fichiers peuvent contenir un en-tête ; détecter un champ
            # non numérique en seconde colonne et l'ignorer si c'est le cas
            if len(parts) >= 4:
                pid = parts[0].strip()
                try:
                    debut = float(parts[1])
                    fin = float(parts[2])
                except ValueError:
                    # likely a header; skip
                    continue

                cpu = parts[3].strip()
                cpu = cpu if cpu != "" else None
                # tenter de convertir 'cpu' en entier si possible
                try:
                    cpu = int(cpu) if cpu is not None else None
                except Exception:
                    pass

                segments.append((pid, debut, fin, cpu))

    return segments


def plot_gantt(segments, title=None, output=None, show=True):
    if not segments:
        print("Aucun segment à tracer.")
        return

    # ordonner les PID par leur premier instant de début
    first_start = {}
    for pid, start, end, cpu in segments:
        if pid not in first_start or start < first_start[pid]:
            first_start[pid] = start

    ordered_pids = sorted(first_start.keys(), key=lambda k: first_start[k])

    # construire une table pid -> liste de (start, durée, cpu)
    pid_map = OrderedDict()
    for pid in ordered_pids:
        pid_map[pid] = []

    cpus = set()
    for pid, start, end, cpu in segments:
        dur = end - start
        pid_map[pid].append((start, dur, cpu))
        if cpu is not None:
            cpus.add(cpu)

    # attribution de couleurs par processeur
    cpu_list = sorted(list(cpus))
    cmap = get_cmap('tab10')
    color_map = {}
    for i, cpu in enumerate(cpu_list):
        color_map[cpu] = cmap(i % 10)

    fig, ax = plt.subplots(figsize=(10, max(4, 0.5 * len(ordered_pids))))

    y_height = 9
    y_gap = 2

    yticks = []
    ylabels = []

    for i, pid in enumerate(ordered_pids):
        y = i * (y_height + y_gap)
        # for segments with different CPUs, draw them individually
        # pour les segments exécutés sur différents processeurs, dessiner
        # chaque segment séparément afin de colorier par processeur
        for start, dur, cpu in pid_map[pid]:
            color = color_map.get(cpu, '#999999')
            ax.broken_barh([(start, dur)], (y, y_height), facecolors=color, edgecolor='black')
            # label cpu on the segment if short enough
            # étiqueter le segment avec le PID (et le processeur si connu)
            if dur > 0:
                mid = start + dur / 2
                ax.text(mid, y + y_height / 2, f"{pid} (Processeur {cpu})" if cpu is not None else f"{pid}",
                        ha='center', va='center', color='white', fontsize=8, fontweight='bold')

        yticks.append(y + y_height / 2)
        ylabels.append(pid)

    ax.set_ylim(-y_gap, len(ordered_pids) * (y_height + y_gap))
    # limites en X : du plus petit début au plus grand fin
    min_start = min(s[1] for s in segments)
    max_end = max(s[2] for s in segments)
    ax.set_xlim(min_start - 1, max_end + 1)

    ax.set_yticks(yticks)
    ax.set_yticklabels(ylabels)
    ax.set_xlabel('Temps')
    ax.set_title(title or 'Diagramme de Gantt')

    # légende pour les processeurs
    if cpu_list:
        handles = []
        labels = []
        for cpu in cpu_list:
            handles.append(plt.Rectangle((0, 0), 1, 1, color=color_map[cpu]))
            labels.append(f'Processeur {cpu}')
        ax.legend(handles, labels, loc='upper right')

    ax.grid(True, axis='x', linestyle='--', alpha=0.5)

    plt.tight_layout()

    if output:
        fig.savefig(output, dpi=200)
        print(f"Diagramme sauvegardé dans {output}")

    if show:
        plt.show()


def find_default_result_file():
    # chercher dans Resultats/ les fichiers .csv
    cand_dir = os.path.join(os.getcwd(), 'Resultats')
    if not os.path.isdir(cand_dir):
        return None
    files = [f for f in os.listdir(cand_dir) if f.endswith('.csv')]
    if not files:
        return None
    # prioriser fichier contenant 'resultat' ou 'process_result'
    for name in files:
        if 'resultat' in name or 'process_result' in name:
            return os.path.join(cand_dir, name)
    return os.path.join(cand_dir, files[0])


def main():
    parser = argparse.ArgumentParser(description='Tracer un diagramme de Gantt depuis un fichier de résultats')
    parser.add_argument('--file', '-f', dest='file', help='Chemin vers le fichier CSV de résultats', default=None)
    parser.add_argument('--output', '-o', dest='output', help='Fichier PNG de sortie (optionnel)', default=None)
    parser.add_argument('--no-show', dest='no_show', action='store_true', help='Ne pas afficher la fenêtre (utile sur serveur)')

    args = parser.parse_args()

    path = args.file or find_default_result_file()
    if path is None:
        print('Aucun fichier de résultats trouvé (cherche dans ./Resultats/*.csv).')
        sys.exit(1)

    print(f"Lecture du fichier : {path}")
    segments = read_result_file(path)

    title = os.path.basename(path)
    plot_gantt(segments, title=title, output=args.output, show=not args.no_show)


if __name__ == '__main__':
    main()
