# Installation et Test du Diagramme de Gantt

## Dépendances Python requises

Le script `gantt.py` nécessite **matplotlib** pour générer les diagrammes.

### Installation des dépendances

```powershell
# Installer matplotlib (requis)
pip install matplotlib

```

### Vérifier l'installation

```powershell
python -c "import matplotlib; print('Matplotlib version:', matplotlib.__version__)"
```

## Tests locaux

### 1. Test du script Python standalone

Après avoir exécuté l'application Java au moins une fois pour générer les fichiers CSV :

```powershell
# Se placer dans le dossier du projet
cd JavaDevApp

# Tester avec un fichier de résultats existant
python .\src\main\resources\python\gantt.py --file .\Resultats\resultat_fifo.csv

# Générer un PNG sans afficher la fenêtre
python .\src\main\resources\python\gantt.py -f .\Resultats\resultat_priorite.csv -o gantt_test.png --no-show

# Le script détecte automatiquement les fichiers dans Resultats/
python .\src\main\resources\python\gantt.py
```

### 2. Test de l'application JavaFX complète

#### Étape 1 : Compiler le projet Maven

```powershell
# Depuis le dossier JavaDevApp
mvn clean compile
```

#### Étape 2 : Exécuter l'application

```powershell
mvn javafx:run
```

Ou depuis votre IDE (Run Main.java).

#### Étape 3 : Utiliser l'interface

1. **Configurer** :
   - Cliquer sur "Choisir le fichier des processus" → sélectionner `Param/processes.csv`
   - Cliquer sur "Choisir le fichier des ressources" → sélectionner `Param/ressources.txt`
   - Cliquer sur "Choisir le fichier des métriques" → sélectionner ou créer `Resultats/metriques.txt`

2. **Sélectionner un algorithme** :
   - Cocher au moins un algorithme (FIFO, Priorité ou Round Robin)
   - Si Round Robin, entrer un quantum (ex: 2)

3. **Sauvegarder** :
   - Cliquer sur "Sauvegarder la configuration"
   - Attendre que le script Python se termine (console affiche "Fin du programme python !")

4. **Afficher le Gantt** :
   - Le bouton "Diagramme de Gantt" devient actif
   - Cliquer dessus → une nouvelle fenêtre s'ouvre avec le diagramme coloré par CPU

### 3. Vérifier les fichiers générés

```powershell
# Vérifier que les CSV de résultats existent
ls .\Resultats\*.csv

# Contenu d'un fichier (format: pid;debut;fin;cpu)
Get-Content .\Resultats\resultat_fifo.csv
```

Format attendu :
```
P1;0;6;0
P2;6;9;1
P3;9;15;0
```

## Dépannage

### Erreur "matplotlib introuvable"
```powershell
pip install --upgrade matplotlib
```

### Erreur "python n'est pas reconnu"
Vérifier que Python est dans le PATH :
```powershell
python --version
```

Si absent, ajouter Python au PATH ou utiliser le chemin complet :
```powershell
C:\Python311\python.exe .\src\main\resources\python\gantt.py
```

### Le bouton Gantt reste désactivé
- Vérifier que vous avez cliqué sur "Sauvegarder la configuration"
- Vérifier qu'au moins un algorithme est coché
- Vérifier dans la console que Python s'est exécuté sans erreur

### Fenêtre Gantt vide ou erreur
- Vérifier que les fichiers CSV existent dans `Resultats/`
- Vérifier les logs dans la console (erreurs Python)
- Tester le script Python en standalone pour isoler le problème

## Structure des fichiers

```
JavaDevApp/
├── requirements.txt          # Dépendances Python
├── Param/
│   ├── processes.csv         # Entrée : processus à ordonnancer
│   └── ressources.txt        # Entrée : CPU et RAM disponibles
├── Resultats/
│   ├── resultat_fifo.csv     # Sortie : segments d'exécution FIFO
│   ├── resultat_rr.csv       # Sortie : segments Round Robin
│   ├── resultat_priorite.csv # Sortie : segments Priorité
│   └── metriques.txt         # Sortie : métriques calculées
└── src/main/resources/python/
    ├── gantt.py              # Script de génération Gantt
    ├── main.py               # Orchestrateur principal
    ├── ordonnanceurs.py      # Algorithmes FIFO/RR/Priorité
    ├── entre_sortie.py       # Lecture/écriture CSV
    └── metrique.py           # Calcul des métriques
```
