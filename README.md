# Épingles — clone de Pinterest en Symfony

Application web de partage d'images : chaque utilisateur publie des « épingles »
(une image, un titre, une description) qui s'affichent dans une grille en mosaïque.

## Fonctionnalités

- **Mosaïque d'épingles** responsive (6 colonnes sur grand écran, 2 sur mobile)
- **Recherche** par mot-clé dans le titre et la description
- **Création, modification et suppression** d'épingles avec **upload d'image**
  (aperçu instantané, glisser-déposer, JPG / PNG / WebP / GIF, 5 Mo max)
- **Inscription et connexion** (mot de passe haché, « rester connecté », protection CSRF)
- **Droits** : seul l'auteur d'une épingle peut la modifier ou la supprimer (Voter Symfony)
- **Pages profil** avec les épingles de chaque utilisateur
- Messages de validation et interface entièrement en français

## Stack

- PHP 8.2+ · **Symfony 7.4 LTS** · Doctrine ORM 3 · Twig
- MySQL / MariaDB
- CSS et JavaScript natifs (sans framework front)

## Architecture

| Dossier | Contenu |
| --- | --- |
| `src/Entity` | `User`, `Pin` (relation un-à-plusieurs) |
| `src/Controller` | `PinController` (CRUD + recherche), `SecurityController` (connexion, inscription), `ProfileController` |
| `src/Security/PinVoter.php` | Autorisations « modifier / supprimer » réservées à l'auteur |
| `src/Service/ImageUploader.php` | Enregistrement et suppression des images |
| `src/Form` | `PinType`, `RegistrationType` |
| `src/Twig/AppExtension.php` | Fonction `pluralize()` et filtre `ago` (« il y a 3 jours ») |
| `src/DataFixtures` | Données de démo (images générées avec GD) |

## Installation

```bash
composer install

# Configuration locale (non versionnée)
cp .env .env.local
# puis, dans .env.local, renseigner APP_SECRET et DATABASE_URL, par exemple :
# DATABASE_URL="mysql://root:@127.0.0.1:3306/pinterest?serverVersion=10.4.14-MariaDB&charset=utf8mb4"

php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate
php bin/console doctrine:fixtures:load   # données de démo (facultatif)

symfony serve   # ou : php -S 127.0.0.1:8000 -t public
```

### Comptes de démonstration

Après `doctrine:fixtures:load` : `camille@demo.test`, `lucas@demo.test`, `ines@demo.test`,
mot de passe `demo1234`.

Les images envoyées sont stockées dans `public/uploads/pins` (non versionné).
