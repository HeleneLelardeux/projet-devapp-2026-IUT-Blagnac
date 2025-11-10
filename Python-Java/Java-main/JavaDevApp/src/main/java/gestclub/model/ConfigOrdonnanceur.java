package gestclub.model;

public class ConfigOrdonnanceur {
    
    private String fichierProcessus;
    private String fichierRessources;
    private String fichierResultats;
    private String fichierMetriques;
    private String algorithme;
    private Integer quantum;
    
    public ConfigOrdonnanceur() {
        this.fichierProcessus = "";
        this.fichierRessources = "";
        this.fichierResultats = "";
        this.fichierMetriques = "";
        this.algorithme = "";
        this.quantum = null;
    }
    
    public String getFichierProcessus() {
        return fichierProcessus;
    }
    
    public void setFichierProcessus(String fichierProcessus) {
        this.fichierProcessus = fichierProcessus;
    }
    
    public String getFichierRessources() {
        return fichierRessources;
    }
    
    public void setFichierRessources(String fichierRessources) {
        this.fichierRessources = fichierRessources;
    }
    
    public String getFichierResultats() {
        return fichierResultats;
    }
    
    public void setFichierResultats(String fichierResultats) {
        this.fichierResultats = fichierResultats;
    }
    
    public String getFichierMetriques() {
        return fichierMetriques;
    }
    
    public void setFichierMetriques(String fichierMetriques) {
        this.fichierMetriques = fichierMetriques;
    }
    
    public String getAlgorithme() {
        return algorithme;
    }
    
    public void setAlgorithme(String algorithme) {
        this.algorithme = algorithme;
    }
    
    public Integer getQuantum() {
        return quantum;
    }
    
    public void setQuantum(Integer quantum) {
        this.quantum = quantum;
    }
}