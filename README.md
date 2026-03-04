# README — InfoSpace (ZwiiCampus et zwiicms)

## À quoi sert InfoSpace ?

InfoSpace transforme ZwiiCampus en **panneau d’informations structuré**, pensé pour la vie d’un établissement, d’une formation ou d’une organisation : annonces internes, consignes, documents à lire, mises à jour, rappels, procédures, convocations, etc.

L’idée est simple : au lieu de disperser les infos dans des pages, des mails et des messages, tu disposes d’un **fil officiel**, clair, consultable et traçable, où chacun voit ce qu’il doit voir — et où l’on peut, si besoin, **attester la lecture**.

------

## Ce que le module apporte (l’intérêt concret)

### 1) Une communication « officielle » et lisible

- Centralisation des annonces au même endroit.
- Présentation propre, hiérarchisée, sans bruit.
- Possibilité d’ajouter un contenu complet (texte, mise en page) et des métadonnées utiles.

### 2) Lecture suivie : badge « non-lus » + état de lecture

- Chaque utilisateur connecté dispose de son **état de lecture**.
- Le module peut afficher un **badge** indiquant le nombre de publications non lues.
- L’administrateur peut réinitialiser des lectures pour relancer une information importante.

### 3) Accusé de réception (quand tu dois être certain)

Pour les informations sensibles ou obligatoires (règlement, consignes sécurité, changement d’horaires, procédure d’urgence), tu peux activer l’option :

- **Accusé de réception requis**
- L’utilisateur voit alors un bouton **« J’ai pris connaissance »**.
- Tant qu’il n’a pas confirmé, l’information reste « à traiter » pour lui.

> C’est le cœur d’InfoSpace : passer d’une diffusion « envoyée » à une diffusion **reçue et assumée**.

### 4) Pièces jointes : le bon document au bon endroit

- Ajout d’une **pièce jointe** par information (PDF, ZIP, document, etc.).
- Téléchargement direct depuis l’article.
- Pratique pour diffuser une note, un planning, une charte, un dossier, une fiche.

### 5) Notifications par email (optionnel)

- Possibilité de notifier par email à la publication (selon configuration).
- Utile pour les annonces urgentes, tout en gardant la source officielle dans InfoSpace.

------

## Pour qui ?

InfoSpace est particulièrement adapté si tu as :

- des **étudiants**, des **parents**, des **enseignants**, des **membres**,
- plusieurs informations qui changent souvent,
- des documents à distribuer,
- et surtout… des messages qu’on ne veut plus entendre dire « je ne savais pas ».

------

## Concepts clés

- **Information** : une publication (titre, contenu, date, pièce jointe…).
- **Lecture** : statut propre à chaque utilisateur connecté.
- **Accusé de réception** : action explicite « lu et compris », enregistrée.
- **Non-lus** : compteur personnel, affiché sous forme de badge.

------

## Installation

1. Télécharge le ZIP du module.
2. Dans l’administration ZwiiCampus : **Extensions / Modules → Importer**.
3. Crée une page (ou utilise une page existante) et assigne-lui le module **InfoSpace**.

------

## Configuration rapide

Dans **InfoSpace → Config** :

- Crée une nouvelle information.
- Renseigne le contenu.
- (Optionnel) Ajoute une pièce jointe.
- (Optionnel) Active :
  - **Accusé de réception requis**
  - **Notification email**

Publie.

------

## Bonnes pratiques d’usage

### Quand activer l’accusé de réception ?

- Règlement intérieur, charte informatique, consignes de sécurité.
- Changements d’organisation (horaires, accès, protocole).
- Documents à valeur contractuelle ou procédurale.

### Quand laisser en simple lecture ?

- Actualités, rappels non critiques, informations de vie courante.
- Annonces « à savoir », sans obligation formelle.

### Comment éviter l’effet « tout le monde sature » ?

- Rester sobre : une information = un sujet clair.
- Ne pas sur-notifier : l’email pour l’urgent, InfoSpace pour le durable.
- Structurer : titres explicites, pièces jointes nommées proprement.

------

## Notes sur les pièces jointes

Dans ZwiiCampus, les fichiers sont généralement stockés dans :

```
/site/file/source/
```

InfoSpace gère l’affichage du lien de téléchargement vers ce dossier (y compris quand le gestionnaire de fichiers renvoie seulement le nom du fichier).

------

## Dépannage express

### Le bouton « J’ai pris connaissance » n’apparaît pas

Vérifie :

- que **l’accusé est requis** sur l’information,
- que tu es **connecté**,
- que tu n’as pas déjà accusé réception.

### Le badge « non-lus » reste à zéro

- Le badge est **par utilisateur** : il n’apparaît pas pour un visiteur non connecté.
- Si tu as déjà ouvert l’info, elle peut être marquée comme lue.

------

## Compatibilité

- Prévu pour **ZwiiCampus 3.3.07**
- PHP 8.3
- Fonctionne sur environnements locaux et hébergés (selon configuration mail si notifications)

------

## Résumé en une phrase

InfoSpace, c’est l’outil qui manquait quand on veut que l’information circule **vite**, reste **accessible**, et puisse être **confirmée** quand c’est nécessaire — sans transformer le site en mur de textes ni dépendre uniquement des emails.

------


