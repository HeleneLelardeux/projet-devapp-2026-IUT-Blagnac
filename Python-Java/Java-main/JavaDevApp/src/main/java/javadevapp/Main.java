package javadevapp;

/**
 * ═══════════════════════════════════════════════════════════════════
 * POINT D'ENTRÉE DE L'APPLICATION
 * ═══════════════════════════════════════════════════════════════════
 * 
 * Fichier: Main.java
 * Rôle: Point de démarrage de l'application
 * 
 * DESCRIPTION:
 * Cette classe sert uniquement de lanceur pour l'application JavaFX.
 * Elle délègue immédiatement le contrôle à JavaDevApp qui initialise
 * l'interface graphique.
 * 
 * FLUX D'EXÉCUTION:
 * 1. JVM lance Main.main()
 * 2. Main délègue à JavaDevApp.main()
 * 3. JavaDevApp lance l'interface JavaFX
 * 
 * ═══════════════════════════════════════════════════════════════════
 */
public class Main {
	/**
	 * Point d'entrée principal de l'application
	 * Délègue le lancement à la classe JavaDevApp
	 */
	public static void main(String[] args) {
		JavaDevApp.main(args);
	}
}
