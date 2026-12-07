# mety ve raha bibliotheque le theme ? 

## Tsiky (1 a 5)

### 1. Authentification
- [x] Inscription : `AuthController::signup()` ; role `utilisateur`
- [x] Connexion : `AuthController::login()` ; session ID, nom, role
- [x] Deconnexion : `AuthController::logout()` ; session detruite
- [x] Reinitialisation : `MembreModel::resetPassword($id, $newPassword)` ; mot de passe hache
- [ ] Formulaire et route de reinitialisation
- [x] Securite du mot de passe : `password_hash()` / `password_verify()`
- [x] Fichiers : `app/controllers/AuthController.php`, `app/models/MembreModel.php`
- [x] Vues : `app/views/login.php`, `app/views/signup.php`
- [x] Routes : `GET /login`, `POST /login`, `GET /inscription`, `POST /inscription`, `POST /logout`

### 2. Autorisation
- [x] Roles definis : `visiteur`, `utilisateur`, `gestionnaire`, `administrateur`
- [x] Inscription avec role `utilisateur`
- [x] Tableau de bord reserve a `administrateur`
- [x] Liste et fiches des utilisateurs reservees a `administrateur`
- [ ] Acces dedies pour `gestionnaire`
- [ ] Regles completes par role et par action
- [x] Fichiers : `app/controllers/AdminController.php`, `database/schema.sql`
- [x] Routes : `GET /admin`, `GET /admin/utilisateurs`, `GET /admin/utilisateurs/@id`
- [ ] Matrice des droits pour toutes les routes

### 3. Navigation et erreurs
- [x] `/` : formulaire de connexion
- [x] `/visiter` : acces visiteur au catalogue
- [x] Redirection apres connexion selon le role
- [x] Page 404 pour les adresses inconnues
- [x] Erreurs 404 pour livre et utilisateur introuvables
- [x] Fichier : `app/controllers/ErrorController.php`, `app/views/404.php`
- [x] Routes : `/`, `/visiter`, `/livres`, `/livres/@id`
- [ ] Menu partage entre les pages

### 4. Listes
- [x] Liste des livres : `LivreModel::getAll()` ; `LivreController::index()`
- [x] Liste des utilisateurs : `MembreModel::getAll()` ; `AdminController::users()`
- [x] Fichiers : `app/models/LivreModel.php`, `app/models/MembreModel.php`, `app/controllers/LivreController.php`, `app/controllers/AdminController.php`
- [x] Vues : `app/views/livres.php`, `app/views/admin-users.php`
- [x] Routes : `GET /livres`, `GET /admin/utilisateurs`, `GET /api/livres`
- [ ] Liste des emprunts
- [ ] Pagination
- [ ] Recherche, filtres et tri

### 5. Details
- [x] Fiche d'un livre : `LivreModel::getById($id)` ; `LivreController::show($id)`
- [x] Fiche d'un utilisateur : `MembreModel::getById($id)` ; `AdminController::showUser($id)`
- [x] Vues : `app/views/livre-details.php`, `app/views/admin-user-details.php`
- [x] Routes : `GET /livres/@id`, `GET /admin/utilisateurs/@id`
- [ ] Donnees liees aux emprunts sur les fiches

## Nekena (6 a 10)
