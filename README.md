# README

## Guide de déploiement

### Prérequis 

- php 8.1+
- composer
- node.js 18+
- npm
- symfony cli

créer un fichier .env et y mettre les variables requises (`DATABASE_URL`,`MESSENGER_TRANSPORT_DSN`)

valeur par défaut `MESSENGER_TRANSPORT_DSN=doctrine://default?auto_setup=0`

### Configuration des dépendances 

se placer dans le dossier TournoiRobots/ et exécuter le script de setup depuis celui ci: 

`$ ./setup.sh`

Attendre le message suivant 

![webpack](media/webpack.png)

quitter le programme (Ctrl-C) 

Il est désormais possible de lancer le serveur via `$ symfony serve`

## Convention de code

### Organisation des fichiers en arborescence du projet

L'organisation des fichiers suit une structure claire et cohérente pour faciliter la navigation et la maintenance. Chaque composant ou module est placé dans un dossier spécifique :

- **/src** : Contient le code source principal (classes, contrôleurs, services).
- **/templates** : Contient les fichiers de vues (HTML ou Twig pour Symfony).
- **/assets** : Regroupe les fichiers CSS, JavaScript et images.
- **/tests** : Contient les tests unitaires et fonctionnels.
- **/public** : Point d'entrée pour les fichiers accessibles publiquement (index.php, fichiers compilés, etc.).


### Utilisation du camelCase
Pendant tout le projet, nous utilisons le camelCase pour les noms de variables, de fonctions et d’attributs, quelle que soit la langue de programmation :

**Exemple :**

    let totalPrice = calculatePrice(100, 20);


### Identations et normes
L'indentation ainsi que quelques normes est essentielle pour rendre le code lisible:

- tabulation : Pour Python, Java, PHP, Css, Html, Javascript.
- Chaque bloc logique ou imbriqué doit être indenté pour montrer sa hiérarchie.
- Longueur des lignes de 120 caractères maximum (PSR-12) pour améliorer la lisibilité, en particulier sur des écrans partagés ou dans des révisions de code.

### Documentations et commentaires
Pour chaques fonction, et blocs de code, Une documentation et des commentaires sont fournis pour comprendre en détails nos décisions. 

Une documentation claire et concise est fournie pour toutes les fonctions et blocs de code critiques. Nous utilisons :

- Commentaires de type docblock pour décrire les fonctions, paramètres et retours.


    ```/**
    * Calcule le total avec la TVA.
    * @param {number} price - Le prix de base.
    * @param {number} tax - Le taux de TVA.
    * @returns {number} Le total calculé.
    */
    function calculateTotal(price, tax) {
        return price + tax;
    }
### Methode SOLID
Nous appliquons les principes SOLID pour garantir un code modulaire, extensible et maintenable :
- Single Responsibility Principle (SRP) : Chaque classe ou fonction doit avoir une seule responsabilité.
- Open/Closed Principle (OCP) : Le code doit être ouvert à l'extension mais fermé à la modification.
- Liskov Substitution Principle (LSP) : Les sous-classes doivent pouvoir remplacer leurs classes parent sans altérer le comportement.
- Interface Segregation Principle (ISP) : Les interfaces doivent être spécifiques à un besoin.
- Dependency Inversion Principle (DIP) : Les classes doivent dépendre des abstractions plutôt que des implémentations.

### PHP Standards Recommandation (PSR)
- **PSR-12** : Pour les normes de style avancées (indentation, parenthèses, etc.).
- **PSR-4** : Pour l'autoloading des classes.
- **PSR-7** : Pour manipuler les requêtes et réponses HTTP.
### Nommage des fichiers
Les fichiers respectent les conventions suivantes :
- Classes : Le fichier porte le même nom que la classe et utilise camelCase.

```
Exemple : userController.php 
```

- Templates : Les fichiers HTML/Twig utilisent un nom en snake_case.
``` 
Exemple : user_profile.html.twig
```

- Tests : Les fichiers de tests sont nommés en relation avec la classe qu'ils testent.
```
Exemple : userControllerTest.php
```

### Utilisation d'outils de formatage
Pour le respect des convention nous avons utilisé des outils de formatage tel que "Prettier" et "PHP-CS-FIXER".

### Versioning et branches
Pour chaques fonctionnalités nous avons crée une branche que nous ajoutons à la branche principales au fur et à mesure du devellopement de l'application.

### Tests
- Les fichiers de tests sont placés dans le dossier /tests.
- Chaque fonction ou classe doit avoir un test associé.
- Les tests sont écrits avant ou pendant le développement (TDD/BDD).
