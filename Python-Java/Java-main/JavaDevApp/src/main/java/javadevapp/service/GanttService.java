package javadevapp.service;

import java.io.File;

/**
 * GanttService (stub)
 *
 * Le projet est désormais passé à une génération de Gantt entièrement Java
 * via `javadevapp.view.GanttView`. Cette classe reste présente comme stub
 * pour éviter les erreurs de compilation si des références indirectes
 * subsistent. Les méthodes lancées vers Python ont été retirées.
 */
public class GanttService {

    /**
     * Méthode dépréciée : ne lance plus de script Python.
     * Utilisez `GanttView` pour générer/afficher/exporter les diagrammes.
     */
    public File generateImageFromCsv(File csvFile) {
        throw new UnsupportedOperationException("GanttService retiré : utilisez GanttView (Java) pour générer les diagrammes.");
    }
}
