import sys

def afficher_parametre(parametre):
    if parametre in ["placeholder1", "placeholder2"]:
        print(f"Le paramètre est : {parametre}")
    else:
        print("Paramètre invalide.")

if __name__ == "__main__":
    if len(sys.argv) > 1:
        afficher_parametre(sys.argv[1])
    else:
        print("Aucun paramètre fourni.")
    input("\nAppuie sur Entrée pour quitter...")
