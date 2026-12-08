# Suivi d'avancement du binome : niveau 2

> Fichier a remplir au fil du projet et a rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `...` et cocher les cases `[x]`.
> L'usage de l'IA est autorise. Chaque usage se declare dans la section « Usage de l'IA » et chaque code genere doit etre compris, teste et explique par les deux membres.

## Identite du binome

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | Tsiky-H |
| ETU 1 (numero etudiant du membre 1) | 4069 |
| Membre 2 (user git) | Neks95 |
| ETU 2 (numero etudiant du membre 2) | 4092 |
| Contexte choisi (gargote, papeterie, autre) | Taxi-brousse |
| Nom du projet | TaxiBrousse |
| Adresse du depot Git | https://github.com/Neks95/base-flight.php |

**Legende des statuts :** `A faire` · `En cours` · `Termine` · `Bloque`

---

## Prerequis : niveau 1 valide

- [x] Inscription, connexion et deconnexion fonctionnent (mot de passe hache)
- [x] Les roles et la protection des routes fonctionnent
- [x] Les clients : liste, detail, creation, modification et suppression avec confirmation
- [x] La base SQLite se recree a partir de `schema.sql` et `seed.sql`
- [x] Le `README` permet de lancer le projet

**Points du niveau 1 encore fragiles a corriger avant de continuer :** Aucun point bloquant identifie apres la refonte de la base et les tests de recreation.

---

## Vue d'ensemble

| # | Etape | Statut | Date de fin |
|---|---|---|---|
| 1 | Produits et categories | Termine | 08/12/2026 |
| 2 | Commandes et lignes de commande | Termine | 08/12/2026 |
| 3 | Tri, recherche et filtres | En cours | ... |
| 4 | Formulaires complets | Termine | 08/12/2026 |
| 5 | Suppression logique et suppression definitive | Termine | 08/12/2026 |
| 6 | Tableau de bord | Termine | 08/12/2026 |
| 7 | Profil et parametres | Termine | 08/12/2026 |
| 8 | Navigation et retours a l'utilisateur | Termine | 08/12/2026 |
| 9 | Design finalise | A faire | ... |
| 10 | Jalon final et demonstration | A faire | ... |

---

## Etape 1 : Produits et categories

| Fonction | Fait | Date | Realise par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Category` et `Product` ajoutees au schema | [x] | 08/12/2026 | ETU 2 |
| Liste des produits avec leur categorie | [x] | 08/12/2026 | Les deux |
| Detail d'un produit | [x] | 08/12/2026 | Les deux |
| Creation et modification d'un produit (prix, stock, categorie) | [x] | 08/12/2026 | ETU 2 |
| Droits : lecture pour l'utilisateur, ecriture pour le gestionnaire | [x] | 08/12/2026 | Les deux |

**Choix de modelisation justifies (cles etrangeres, contraintes sur le prix et le stock) :**

`Product` correspond a `trajets` et `Category` correspond a `categorie_vehicules`. Un trajet possede un prix par place et utilise un vehicule qui possede une seule categorie. La categorie est donc obtenue par la relation trajet -> vehicule -> categorie, sans duplication dans `trajets`.

Les cles etrangeres utilisent `ON DELETE RESTRICT` pour proteger les donnees liees. `prix_place` et `nombre_places` sont des entiers positifs ou nuls, avec une capacite de vehicule superieure a zero. Le stock n'est pas stocke : il est calcule avec la capacite du vehicule moins les places des lignes de reservation actives.

---

## Etape 2 : Commandes et lignes de commande

| Fonction | Fait | Date | Realise par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Order` et `OrderLine` ajoutees au schema | [x] | 08/12/2026 | ETU 2 |
| Creation d'une commande avec plusieurs lignes | [x] | 08/12/2026 | ETU 2 |
| Prix unitaire copie dans la ligne (`unit_price`) | [x] | 08/12/2026 | ETU 2 |
| Total de la commande recalcule a chaque modification des lignes | [x] | 08/12/2026 | ETU 2 |
| Statuts (draft, validated, delivered, cancelled) et changements de statut | [x] | 08/12/2026 | ETU 2 |
| Liste et detail d'une commande avec le client et les lignes | [x] | 08/12/2026 | ETU 2 |
| Un utilisateur ne modifie que ses propres commandes | [x] | 08/12/2026 | ETU 2 |
| Annulation d'une commande par le gestionnaire | [x] | 08/12/2026 | ETU 2 |

**Explication en 3 lignes : comment le total d'une commande est calcule et pourquoi le prix unitaire est copie :**

La table `reservations` joue le role de `Order` et `lignes_reservation` joue le role de `OrderLine`. Le total est recalcule cote serveur avec `SUM(nombre_places * prix_unitaire)` a chaque creation ou modification. Le prix unitaire est copie depuis le trajet pour qu'un changement de tarif ulterieur ne modifie pas une ancienne reservation.

**Test realise pour verifier la regle des droits (exemple : un utilisateur ouvre la commande d'un autre) et resultat :**

Avec le compte utilisateur, l'ouverture de la reservation d'un autre employe retourne HTTP 403. Ses propres reservations sont visibles dans la liste. Il peut modifier sa reservation en attente, mais recoit HTTP 403 si elle est deja confirmee ou si elle appartient a un autre employe.

---

## Etape 3 : Tri, recherche et filtres

| Fonction | Fait | Date | Realise par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tri par colonne sur l'ensemble des donnees (cote serveur) | [ ] | ... | ... |
| Recherche textuelle avec delai de declenchement | [ ] | ... | ... |
| Filtres (statut, date, categorie) | [x] | 08/12/2026 | Les deux |
| Parametres de tri, de recherche et de filtre conserves dans l'adresse | [ ] | ... | ... |
| Message clair quand aucun resultat ne correspond | [x] | 08/12/2026 | ETU 1 |

**Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'a la requete SQL :**

Le formulaire GET place la recherche et les filtres dans l'adresse. Le controleur accepte uniquement les valeurs presentes dans une liste blanche, puis transmet les filtres au modele. Le modele ajoute les conditions SQL avec des parametres prepares et conserve les valeurs dans la pagination.

**Test avec un grand nombre de lignes (nombre utilise, temps constate) :** A realiser apres l'ajout du tri et du delai de recherche. Aucune valeur de temps n'est declaree sans mesure.

---

## Etape 4 : Formulaires complets

- [x] Message d'erreur affiche pres du champ concerne
- [x] Saisie conservee apres une erreur
- [x] Protection contre le double envoi (bouton desactive ou jeton)
- [x] Validation cote serveur au moins aussi stricte que cote client
- [x] Regles de validation de chaque formulaire listees dans le tableau ci-dessous

| Formulaire | Regles de validation | Message d'erreur affiche |
|---|---|---|
| Trajet | Villes obligatoires et differentes ; date valide et future pour un trajet programme ; tarif entier positif ou nul ; vehicule et chauffeur actifs ; statut et transition autorises ; notes limitees a 500 caracteres ; capacite suffisante pour les reservations existantes | Message affiche pres du champ concerne. Les valeurs saisies sont conservees. |
| Reservation multi-lignes | Au moins une ligne valide ; trajet existant et ouvert ; trajet unique par reservation ; nombre de places entier positif et disponible ; prix unitaire et total recalcules cote serveur | Message affiche pres de la ligne et du champ concernes. En cas de capacite insuffisante, le nombre de places restantes est indique. |
| Client dans une reservation | Nom entre 2 et 120 caracteres ; adresse e-mail valide ; telephone valide | Message affiche pres du nom, de l'e-mail ou du telephone. Le client n'est pas cree si une ligne est invalide. |
| Profil | Nom entre 2 et 120 caracteres ; adresse e-mail valide et unique ; telephone facultatif mais valide ; mot de passe actuel obligatoire pour changer d'e-mail ; champ `role` ignore | Message affiche pres du champ concerne. Le formulaire reste rempli apres l'erreur. |
| Mot de passe | Ancien mot de passe verifie ; nouveau mot de passe de 8 caracteres minimum, different de l'ancien ; confirmation identique | Message indiquant si l'ancien mot de passe est incorrect, si le nouveau est trop court ou si la confirmation ne correspond pas. |

Les formulaires utilisent une protection CSRF, des requetes preparees PDO et le schema POST -> redirection -> GET. Le JavaScript desactive le bouton et affiche un spinner pendant l'envoi.

---

## Etape 5 : Suppression logique et suppression definitive

- [x] Champ `deleted_at` present sur les entites concernees
- [x] La suppression normale remplit `deleted_at` au lieu d'effacer la ligne
- [x] Les listes et les recherches ignorent les lignes supprimees
- [x] Suppression definitive reservee a l'administrateur
- [x] Regle appliquee aux donnees liees (blocage, cascade ou autre) documentee

**Regle choisie pour les donnees liees et justification :**

La suppression normale est logique : `deleted_at` est renseigne et les listes ajoutent `deleted_at IS NULL`. Une reservation supprimee logiquement conserve ses lignes, mais elle ne bloque plus de places. La suppression definitive est reservee a l'administrateur. Elle cascade d'une reservation vers ses propres lignes, qui ne peuvent pas exister sans elle.

Un trajet present dans une ligne de reservation ne peut pas etre supprime definitivement afin de conserver l'historique. Les categories, vehicules, chauffeurs, clients et statuts utilises sont proteges par `ON DELETE RESTRICT`. Les tests ont verifie le masquage logique, la cascade reservation-lignes et le blocage d'un trajet lie.

---

## Etape 6 : Tableau de bord

| Fonction | Fait | Date | Realise par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Commandes du jour | [x] | 08/12/2026 | ETU 2 |
| Chiffre d'affaires | [x] | 08/12/2026 | ETU 2 |
| Commandes en attente | [x] | 08/12/2026 | ETU 2 |
| Choix de la periode | [x] | 08/12/2026 | ETU 2 |
| Graphique d'evolution adapte a la donnee | [x] | 08/12/2026 | ETU 2 |
| Totaux identiques a ceux des listes | [x] | 08/12/2026 | ETU 2 |

**Type de graphique choisi et justification :**

Un graphique a barres horizontales Bootstrap presente l'evolution du nombre de reservations. L'affichage est journalier sur 7 ou 30 jours et mensuel sur 90 ou 365 jours. Ce choix permet de comparer les valeurs sans charger une bibliotheque JavaScript externe. Les periodes sans reservation sont incluses avec zero.

**Requete SQL principale du tableau de bord :**

```sql
SELECT date(reserve_le) AS jour, COUNT(*) AS nombre
FROM reservations
WHERE deleted_at IS NULL
  AND statut_code != 'annulee'
  AND date(reserve_le) BETWEEN date('now', :debut) AND date('now')
GROUP BY date(reserve_le)
ORDER BY jour;
```

Le chiffre d'affaires est la somme de `montant_total` pour les statuts `confirmee` et `terminee` sur la periode. Les indicateurs du jour, en attente, de recettes et de places disponibles ont ete compares aux donnees retournees par les listes, avec des resultats identiques.

---

## Etape 7 : Profil et parametres

- [x] Modification du nom et de l'e-mail
- [x] Changement de mot de passe avec saisie de l'ancien
- [x] Aucun champ « role » accepte dans une requete de profil
- [x] Test realise pour verifier que le role ne peut pas etre modifie depuis le profil

**Resultat du test :**

Une requete POST `/profil` a ete envoyee avec `role=administrateur` ajoute volontairement. Le role est reste `utilisateur` dans la base. `ProfileController` ne lit jamais ce champ et la requete `UPDATE` ne modifie que le nom, l'e-mail, le telephone et les notifications.

Le changement d'e-mail exige le mot de passe actuel. Le changement de mot de passe verifie l'ancien, exige huit caracteres minimum et une confirmation identique. Apres modification, l'ancien mot de passe ne permet plus la connexion et le nouveau fonctionne.

---

## Etape 8 : Navigation et retours a l'utilisateur

- [x] Fil d'Ariane sur les ecrans de detail et de formulaire
- [x] Retour arriere et rafraichissement sans perte de contexte
- [x] Message de succes et d'erreur apres chaque action
- [x] Indicateur de chargement ou retour visuel apres une action
- [x] Etat « liste vide » avec consigne
- [x] Aucune trace technique affichee a l'utilisateur
- [x] Messages accompagnes d'un texte ou d'une icone, pas seulement de la couleur

Le fichier `fil-ariane.php` est partage par les details et formulaires. Les messages utilisent des alertes Bootstrap avec du texte explicite. Les formulaires affichent un spinner et desactivent leur bouton pendant l'envoi. Les listes vides proposent une action adaptee et les erreurs de validation restent pres des champs.

Tracy est configure en production pour masquer les requetes SQL, les exceptions et la pile d'appel. Les erreurs fonctionnelles affichent un message simple sans detail technique.

**Ecrans testes avec le bouton « retour » du navigateur et le rafraichissement :**

Les trajets, reservations, clients, profil et tableau de bord ont ete verifies. Apres une creation multi-lignes, deux rafraichissements du detail ont conserve une seule reservation et deux lignes. Les filtres restent dans l'adresse et dans les liens de pagination, ce qui conserve le contexte lors des retours.

---

## Etape 9 : Design finalise

- [ ] Charte d'une page (logo, couleur principale, couleur d'accent, ton des messages)
- [ ] Composants coherents (trois niveaux de boutons au maximum, champs et tableaux homogenes)
- [ ] Contraste du texte verifie avec un outil (valeur mesuree : ...)
- [ ] Affichage correct sur telephone
- [ ] Parcours « prendre une commande » teste aupres d'au moins une personne exterieure au binome

**Remarques de la personne qui a teste et corrections apportees :**

A faire. Bootstrap 5 est utilise pour les tableaux, formulaires, alertes et boutons, mais le contraste et le test utilisateur externe ne sont pas encore documentes.

---

## Etape 10 : Jalon final et demonstration

- [x] Depot Git propre, avec un historique de commits lisible
- [x] `README` a jour (installation, lancement, comptes de demonstration)
- [x] `schema.sql` et `seed.sql` a jour
- [ ] Maquettes et charte ajoutees au depot
- [ ] Note de recherche complete, sources incluses

**Scenario de demonstration realise sans erreur :**

- [ ] S'inscrire, puis se connecter
- [ ] Creer un client avec une erreur volontaire dans le formulaire, puis la corriger
- [ ] Creer une commande de deux lignes pour ce client
- [ ] Filtrer et trier la liste des commandes, puis ouvrir le detail de l'une d'elles
- [ ] Tenter une action interdite avec un compte utilisateur et obtenir un refus clair
- [ ] Supprimer un element avec confirmation et verifier le comportement des donnees liees
- [ ] Consulter le tableau de bord et verifier la coherence des totaux avec les listes
- [ ] Changer son mot de passe en saisissant l'ancien

**Adresse du dernier commit : A completer apres la demonstration finale.**

---

## Usage de l'IA

Une ligne par usage significatif (generation de code, correction d'erreur, explication, idee de conception).

| Etape | Outil utilise | Demande faite (resumee) | Verification effectuee | Modifications apportees au resultat |
|---|---|---|---|---|
| 1 | Kimi via OpenCode | Definir Product, Category et les cardinalites pour un taxi-brousse | Verification du schema SQLite, des cles etrangeres et des categories dans les listes | Product remplace par Trajet et Category rattachee aux vehicules pour eviter la duplication |
| 2 | Kimi via OpenCode | Ajouter les reservations multi-lignes et copier le prix unitaire | Creation et modification HTTP avec deux lignes, comparaison des totaux SQL et du prix historique | Ajout du proprietaire, des transitions et de la suppression logique |
| 4 a 8 | Kimi via OpenCode | Corriger les formulaires, suppressions, tableau de bord, profil et retours utilisateur | Tests PHP, JavaScript, HTTP, droits, rafraichissement et coherence des indicateurs | Validation serveur completee, fil d'Ariane ajoute et debogage masque |
| Base SQL | Kimi via OpenCode | Diagnostiquer les erreurs SQL et recreer schema et seed | `integrity_check`, `foreign_key_check`, creation depuis une base vierge et tests des triggers | Index et contraintes restaures, statuts et categories normalises |

**Un exemple ou la reponse de l'IA etait fausse ou inadaptee, et la facon de le reperer :**

Un premier scenario de test utilisait 13 places comme depassement, alors que 13 places plus les 2 autres places correspondaient exactement a la capacite de 15. La requete SQL a montre que cette valeur devait etre acceptee. Le test a ete corrige avec 14 places pour verifier le vrai depassement.

**Une notion comprise grace a l'IA et expliquee ici avec les mots du binome :**

Le prix unitaire d'une ligne est une copie historique du tarif au moment de la reservation. Le total d'une commande est toujours recalcule a partir des lignes et non accepte depuis le navigateur. Ainsi, un changement du tarif d'un trajet ne modifie pas les anciennes commandes.

---

## Journal de seance

| Date | Duree | Realise | Reste a faire | Blocages |
|---|---|---|---|---|
| 07/12/2026 | ... | Formulaires, suppressions, tableau de bord, profil et retours utilisateur | Refonte du modele et tests d'integration | Erreurs de schema et de donnees liees |
| 08/12/2026 | ... | Categories, statuts, reservations multi-lignes, suppression logique, droits et documentation | Tri serveur, delai de recherche, design externe et demonstration finale | Aucun blocage SQL apres recreation de la base |

---

## Repartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Authentification et roles, pagination, recherche, filtres et normalisation des villes |
| Membre 2 (ETU 2) | Formulaires, reservations multi-lignes, categories et statuts, suppressions, tableau de bord, profil, retours utilisateur et tests |

---

## Bilan du binome

**Points reussis :** Base recree sans erreur, reservations multi-lignes, totaux coherents, prix historique conserve, droits verifies et suppression logique documentee.

**Difficultes principales du projet :** Adaptation simultanee du schema, des requetes et des vues, protection des donnees liees et conservation des fonctions developpees par les deux membres.

**Notions apprises sur les fondamentaux du web (routes, donnees envoyees, acces a la base) :** Validation cote serveur, cles etrangeres, transactions, requetes preparees, POST -> redirection -> GET, controle du proprietaire et difference entre suppression logique et definitive.

**Points a reprendre avec l'enseignant :** Niveau de tri attendu, choix du delai de recherche, validation finale du modele de categories et scenario de demonstration.
