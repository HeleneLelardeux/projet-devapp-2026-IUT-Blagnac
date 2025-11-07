import json
import random

# Classe représentant un processus
class Processus:
    def __init__(self, id, temps_arrivee, temps_execution):
        self.id = id
        self.temps_arrivee = temps_arrivee
        self.temps_execution = temps_execution
        self.temps_depart = None
        self.temps_fin = None
        self.temps_attente = 0

# Fonction pour lire la configuration à partir d'un fichier JSON
def lire_configuration(fichier_config):
    with open(fichier_config, 'r') as f:
        config = json.load(f)
    return config


def main():
config = lire_configuration('config.json')
    algorithmes = config['algorithmes']
    fichier_processus = config['fichier_processus']
    fichier_sortie = config['fichier_sortie']


if __name__ == '__main__':
    main()
