# 📚 ARCHITECTURE ET INTERACTIONS DU PROJET

## 🎯 VUE D'ENSEMBLE

Ce projet est une application **JavaFX + Python** pour simuler et comparer des algorithmes d'ordonnancement de processus (FIFO, Round Robin, Priorité).

```
┌─────────────────────────────────────────────────────────────────┐
│                      UTILISATEUR                                 │
└────────────────────────────┬────────────────────────────────────┘
                             │
                             ↓
┌─────────────────────────────────────────────────────────────────┐
│                   INTERFACE JAVAFX                               │
│  (ConfigOrdonnanceur.fxml + ConfigOrdonnanceurController.java)  │
│                                                                   │
│  - Sélection fichiers (processes.csv, ressources.txt)           │
│  - Choix algorithmes (FIFO, RR, Priorité)                       │
│  - Boutons: Sauvegarder, Métriques, Gantt                       │
└────────────────────────────┬────────────────────────────────────┘
                             │
          ┌──────────────────┼──────────────────┐
          ↓                  ↓                  ↓
    ┌─────────────┐   ┌─────────────┐   ┌─────────────┐
    │  Validation │   │   Écriture  │   │  Exécution  │
    │   Config    │   │  config.txt │   │   Python    │
    └─────────────┘   └─────────────┘   └──────┬──────┘
                                                │
                                                ↓
┌─────────────────────────────────────────────────────────────────┐
│                     SCRIPTS PYTHON                               │
│                                                                   │
│  main.py          → Orchestrateur principal                      │
│  entre_sortie.py  → Lecture/Écriture fichiers CSV               │
│  ordonnanceurs.py → Algorithmes (FIFO, RR, Priorité)           │
│  metrique.py      → Calcul des métriques de performance         │
│  gantt.py         → Génération diagramme de Gantt (matplotlib)  │
└────────────────────────────┬────────────────────────────────────┘
                             │
                             ↓
┌─────────────────────────────────────────────────────────────────┐
│                    FICHIERS DE SORTIE                            │
│                                                                   │
│  resultat_fifo.csv      → Segments d'exécution FIFO             │
│  resultat_rr.csv        → Segments Round Robin                  │
│  resultat_priorite.csv  → Segments Priorité                     │
│  metriques.txt          → Métriques calculées                   │
│  gantt.png              → Diagrammes de Gantt                   │
└────────────────────────────┬────────────────────────────────────┘
                             │
                             ↓
┌─────────────────────────────────────────────────────────────────┐
│                AFFICHAGE DANS JAVAFX                             │
│                                                                   │
│  - Graphique BarChart (métriques)                               │
│  - Images PNG (diagrammes de Gantt)                             │
│  - Tableaux (liste des processus)                               │
└─────────────────────────────────────────────────────────────────┘
```

---

## 📁 STRUCTURE DES FICHIERS

### 🟦 PARTIE JAVA

#### **1. Point d'entrée**
```
Main.java
└─→ Lance JavaDevApp.java
    └─→ Initialise l'interface JavaFX
        └─→ Charge ConfigOrdonnanceur.fxml
```

| Fichier | Rôle | Interactions |
|---------|------|--------------|
| `Main.java` | Point de démarrage JVM | Appelle `JavaDevApp.main()` |
| `JavaDevApp.java` | Application JavaFX | Charge le FXML et initialise la fenêtre |
| `ConfigOrdonnanceur.fxml` | Interface graphique (XML) | Définit boutons, labels, checkboxes |

#### **2. Contrôleur (Logique UI)**
```
ConfigOrdonnanceurController.java
├─→ actionChoisirProcessus()      → Ouvre FileChooser
├─→ actionChoisirRessources()     → Ouvre FileChooser
├─→ actionChoisirMetriques()      → Ouvre FileChooser
├─→ actionSauvegarder()           → Valide + Génère config.txt + Lance Python
├─→ actionAfficherMetriques()     → Lit metriques.txt + Affiche graphique
├─→ actionAfficherGantt()         → Génère PNG + Affiche images
└─→ actionAfficherListeProcessus()→ Affiche tableau des processus
```

**Dépendances du contrôleur:**
- `ConfigOrdonnanceur` (modèle de données)
- `ConfigValidator` (validation des champs)
- `EcrivainFichierConfig` (génération config.txt)
- `MetriqueService` (lecture et graphique métriques)

#### **3. Modèles de données**
| Classe | Attributs | Rôle |
|--------|-----------|------|
| `ConfigOrdonnanceur` | fichierProcessus, fichierRessources, fichierMetriques, algorithme, quantum | Stocke la configuration utilisateur |
| `Metrique` | algo, attente, reponse, makespan | Représente les résultats de performance |

#### **4. Services (Logique métier)**
| Service | Méthode principale | Fonction |
|---------|-------------------|----------|
| `ConfigValidator` | `validerConfiguration()` | Vérifie que tous les champs obligatoires sont remplis |
| `EcrivainFichierConfig` | `creerFichierConfig()` | Génère le fichier `config.txt` pour Python |
| `MetriqueService` | `lireMetriquesDepuisFichier()` | Parse `metriques.txt` |
|  | `creerDiagramme()` | Crée un BarChart JavaFX |

---

### 🟨 PARTIE PYTHON

#### **1. Orchestrateur principal**
```
main.py
├─→ Lit config.txt (via entre_sortie.lire_config)
├─→ Lit processes.csv (via entre_sortie.lire_processus)
├─→ Lit ressources.txt (via entre_sortie.lire_ressources)
├─→ Exécute algorithmes demandés:
│   ├─→ fifo() si "FIFO" dans algorithms
│   ├─→ round_robin() si "RR" dans algorithms
│   └─→ priorite() si "PRIORITE" dans algorithms
├─→ Écrit résultats CSV (via entre_sortie.ecrire_resultats)
└─→ Calcule et écrit métriques (via metrique.calculer_metriques)
```

#### **2. Entrée/Sortie fichiers**
```python
entre_sortie.py
├─→ lire_processus(fichier)    # Lit CSV → liste de dict
├─→ lire_config(fichier)        # Lit config.txt → dict clé=valeur
├─→ lire_ressources(fichier)    # Lit ressources.txt → dict (cpu, ram)
├─→ ecrire_resultats(fichier, res)   # Écrit CSV segments (pid;debut;fin;cpu)
└─→ ecrire_metriques(fichier, ...)   # Append métriques dans metriques.txt
```

#### **3. Algorithmes d'ordonnancement**
```python
ordonnanceurs.py
├─→ fifo(processus, nb_cpu, ram_totale)
│   └─→ Retourne [(pid, debut, fin, cpu), ...]
├─→ round_robin(processus, quantum, nb_cpu, ram_totale)
│   └─→ Découpe en tranches de temps (quantum)
└─→ priorite(processus, nb_cpu, ram_totale)
    └─→ Ordonne par priorité décroissante
```

**Format de sortie:** Liste de tuples `(pid, debut, fin, cpu)`
- `pid` : Identifiant du processus (ex: "P1")
- `debut` : Temps de début d'exécution
- `fin` : Temps de fin d'exécution
- `cpu` : Numéro du processeur utilisé (0, 1, ...)

#### **4. Calcul des métriques**
```python
metrique.py
└─→ calculer_metriques(res, processus)
    ├─→ Temps d'attente = premier_debut - arrivee
    ├─→ Temps de réponse = derniere_fin - arrivee
    └─→ Makespan = max(fin de tous les processus)
    
    Retourne: (attente_moy, reponse_moy, makespan)
```

#### **5. Génération diagramme de Gantt**
```python
gantt.py
├─→ read_result_file(path)           # Lit CSV segments
├─→ plot_gantt(segments, ...)        # Crée diagramme matplotlib
│   ├─→ Barres horizontales colorées par CPU
│   ├─→ Labels (PID + CPU) sur chaque segment
│   └─→ Légende des couleurs CPU
└─→ main()                           # CLI: --file, --output, --no-show
```

**Appelé par Java:** 
```java
python gantt.py --file resultat_fifo.csv --output gantt.png --no-show
```

---

## 🔄 FLUX DE DONNÉES COMPLET

### 📥 PHASE 1: Configuration (Interface)
```
1. Utilisateur clique "Choisir fichiers"
   ↓
2. ConfigOrdonnanceurController stocke les chemins dans ConfigOrdonnanceur
   ↓
3. Utilisateur coche algorithmes + saisit quantum
   ↓
4. Utilisateur clique "Sauvegarder"
   ↓
5. ConfigValidator.validerConfiguration() vérifie tout
   ↓ (si OK)
6. EcrivainFichierConfig.creerFichierConfig() génère config.txt
```

**Contenu de config.txt généré:**
```
process_file = C:/Users/.../processes.csv
ressources_file = C:/Users/.../ressources.txt
result_file_fifo = C:/Users/.../resultat_fifo.csv
result_file_rr = C:/Users/.../resultat_rr.csv
result_file_priorite = C:/Users/.../resultat_priorite.csv
metrics_file = C:/Users/.../metriques.txt
algorithms = FIFO,RR,PRIORITE
quantum = 2
```

### ⚙️ PHASE 2: Exécution Python
```
7. executerPython() lance: python - (stdin)
   ↓
8. Python reçoit le script main.py via stdin
   ↓
9. main.py lit config.txt
   ↓
10. main.py lit processes.csv et ressources.txt
   ↓
11. Pour chaque algorithme coché:
    - Appelle fifo() ou round_robin() ou priorite()
    - Écrit resultat_XX.csv
    - Calcule métriques
    - Append dans metriques.txt
   ↓
12. Python termine (code sortie 0)
```

**Format processes.csv (entrée):**
```csv
id,arrivee,duree,ram,priorite,deadline
P1,0,6,50,5,10
P2,2,3,30,3,8
P3,4,6,70,8,15
```

**Format resultat_fifo.csv (sortie):**
```csv
P1;0;6;0
P2;6;9;1
P3;9;15;0
```
*Signification: P1 s'exécute de t=0 à t=6 sur CPU 0*

**Format metriques.txt (sortie):**
```
== FIFO ==
attente_moy: 2.5
reponse_moy: 8.33
makespan: 15

== RR ==
attente_moy: 3.2
reponse_moy: 9.1
makespan: 16
```

### 📊 PHASE 3: Affichage des résultats

#### **Option A: Afficher les métriques**
```
13. Utilisateur clique "Métriques"
    ↓
14. actionAfficherMetriques() appelé
    ↓
15. MetriqueService.lireMetriquesDepuisFichier() parse metriques.txt
    ↓
16. MetriqueService.creerDiagramme() génère BarChart
    ↓
17. Affichage dans une nouvelle fenêtre JavaFX
```

#### **Option B: Afficher le Gantt**
```
13. Utilisateur clique "Diagramme de Gantt"
    ↓
14. actionAfficherGantt() appelé
    ↓
15. Pour chaque algorithme coché:
    - genererImageGantt(resultat_XX.csv)
      ↓
    - Vérifie matplotlib installé (sinon installe via pip)
      ↓
    - Lance: python gantt.py --file resultat_XX.csv --output gantt.png
      ↓
    - gantt.py génère PNG avec matplotlib
    ↓
16. afficherImagesGanttDansStage() charge les PNG
    ↓
17. Affiche dans ScrollPane avec titres (FIFO, RR, Priorité)
```

---

## 🎨 FORMAT DES DIAGRAMMES DE GANTT

Chaque diagramme affiche:
- **Axe Y**: Liste des processus (P1, P2, P3...)
- **Axe X**: Temps (0 → makespan)
- **Barres**: Segments d'exécution
  - Couleur = CPU utilisé (CPU 0 bleu, CPU 1 orange, etc.)
  - Label = "PID (CPU X)"
- **Légende**: Correspondance couleur ↔ CPU

Exemple visuel:
```
P1 [████████████████] CPU 0
P2      [██████] CPU 1
P3               [████████████] CPU 0
   0    5    10   15   20
```

---

## 🔗 INTERACTIONS CLÉS

### Java → Python
1. **Génération config.txt** par `EcrivainFichierConfig`
2. **Lancement Python** via `ProcessBuilder("python", "-")`
3. **Injection du script** via stdin (contournement JAR)
4. **Extraction modules** (ordonnanceurs.py, etc.) dans dossier temporaire

### Python → Java
1. **Écriture fichiers CSV** (resultat_XX.csv, metriques.txt)
2. **Java lit les fichiers** pour affichage
3. **Logs Python** → stderr Java (via Thread stderrReader)

### Génération Gantt
1. **Java extrait gantt.py** des ressources
2. **Java lance** `python gantt.py --file X --output Y.png --no-show`
3. **gantt.py génère PNG** avec matplotlib
4. **Java charge PNG** via `Image(file.toURI())`
5. **Affichage** dans `ImageView` + `ScrollPane`

---

## 🛠️ POINTS D'EXTENSION

Pour ajouter un nouvel algorithme:
1. Ajouter fonction dans `ordonnanceurs.py`
2. Ajouter CheckBox dans `ConfigOrdonnanceur.fxml`
3. Modifier `actionSauvegarder()` pour inclure l'algo
4. Ajouter fichier de sortie dans `EcrivainFichierConfig`
5. Mettre à jour `actionAfficherGantt()` pour le nouveau CSV

---

## 📝 FICHIERS DE CONFIGURATION

### `pom.xml` (Maven)
- Dépendances: JavaFX, Maven plugins
- Build: `mvn clean compile`
- Run: `mvn javafx:run`

### `requirements.txt` (Python)
- matplotlib >= 3.5.0
- (Installation auto via Java si absent)

---

## 🐛 GESTION DES ERREURS

| Erreur | Détection | Gestion |
|--------|-----------|---------|
| Fichier manquant | `ConfigValidator` | Alert JavaFX |
| Config invalide | `ConfigValidator` | Alert avec liste d'erreurs |
| Python échoue | `process.waitFor() != 0` | Log stderr + Alert |
| matplotlib absent | `import matplotlib` échoue | Installation auto via pip |
| Gantt non généré | `!outputPng.exists()` | Alert "Erreur matplotlib" |

---

## 📈 MÉTRIQUES CALCULÉES

| Métrique | Formule | Signification |
|----------|---------|---------------|
| **Temps d'attente** | `premier_debut - arrivee` | Temps avant le premier CPU |
| **Temps de réponse** | `derniere_fin - arrivee` | Temps total (arrivée → fin) |
| **Makespan** | `max(fin de tous processus)` | Temps total d'ordonnancement |

**Moyenne** = Somme / Nombre de processus

---

Voilà une vue complète de l'architecture ! Maintenant je vais ajouter ces commentaires directement dans les fichiers sources.
