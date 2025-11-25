# Installation de Python sur Windows (PowerShell)

Ce guide explique comment installer Python sur Windows et configurer un environnement virtuel depuis PowerShell (Windows PowerShell v5.1).

1) Vérifier si Python est déjà installé

  - Ouvrez PowerShell et lancez :

    ```powershell
    python --version
    py -3 --version
    ```

  - Si une version >= 3.11 apparaît, Python est déjà installé.

2) Installer Python (méthode recommandée : installateur officiel)

  - Allez sur https://www.python.org/downloads/windows/ et téléchargez la version recommandée (ex. Python 3.11.x ou 3.12.x).
  - Lancez l'installateur :
    - Cochez `Add Python to PATH` (très important si vous voulez utiliser `python` depuis PowerShell).
    - Choisissez `Install Now` ou `Customize installation` selon vos besoins.

3) Installer avec `winget` (alternative en ligne de commande)

  - Si vous avez `winget` (Windows 10/11 récent) :

    ```powershell
    winget install --id Python.Python.3 -e
    ```

  - Cette commande installe la version 3.x disponible via le dépôt `winget`.

4) Vérifier l'installation

  - Après l'installation, fermez puis rouvrez PowerShell, puis :

    ```powershell
    python --version
    pip --version
    ```

5) Mettre à jour `pip` et outils de packaging

  ```powershell
  python -m pip install --upgrade pip setuptools wheel
  ```

6) Créer et activer un environnement virtuel (PowerShell)

  - Créer le venv :

    ```powershell
    python -m venv .venv
    ```

  - Activer dans PowerShell :

    ```powershell
    .\.venv\Scripts\Activate.ps1
    ```

  - Si l'activation est bloquée par la politique d'exécution, exécutez (nécessite privilèges utilisateur) :

    ```powershell
    Set-ExecutionPolicy -ExecutionPolicy RemoteSigned -Scope CurrentUser -Force
    .\.venv\Scripts\Activate.ps1
    ```

7) Installer des dépendances Python (si vous avez un fichier de dépendances pip)

  - Si votre projet a un fichier de paquets Python, utilisez :

    ```powershell
    python -m pip install -r python-requirements.txt
    ```

  - Note : le fichier `requirements.txt` à la racine de ce dépôt contient des indications sur Java et Python (prérequis systèmes) et n'est pas un fichier pip. Créez un fichier séparé `python-requirements.txt` pour les paquets pip si nécessaire.

8) Vérifications finales et conseils

  - Commandes utiles :

    ```powershell
    python --version
    py -3 --version
    pip list
    where python
    where pip
    ```

  - Si vous avez besoin de Java aussi (ce projet l'exige), installez un JDK (par ex. Temurin/Eclipse Adoptium) et vérifiez : `java -version`.

Besoin d'un guide d'installation de Java aussi ? Je peux l'ajouter à côté de ce fichier.
