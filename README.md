# Immo API – Gestion locative (backend)

API REST de gestion locative développée avec **Laravel 12**. Elle sert l'application mobile Flutter [frontend_API](https://github.com/2005-DK/frontend_API) et couvre tout le cycle de location : biens, baux, loyers, quittances, maintenance et messagerie.

## Fonctionnalités

- **Authentification** : inscription, connexion, vérification d'e-mail, mot de passe oublié, connexion avec Google ; tokens **Laravel Sanctum** ; limitation des tentatives (throttle)
- **Biens et logements** : CRUD des propriétés, recherche, biens disponibles, photos, unités (logements) par bien
- **Baux** : création, modification, résiliation, renouvellement, **contrat de bail en PDF**
- **Paiements** : enregistrement des loyers, historique, statistiques, **quittances en PDF**
- **Maintenance** : demandes d'intervention, commentaires, suivi du statut
- **Dépenses** du propriétaire
- **Messagerie** entre propriétaire et locataire, **notifications**
- **Tableaux de bord** propriétaire et locataire : revenus, taux d'occupation

Au total, environ **74 routes** versionnées sous `/api/v1`.

## Technologies

- PHP 8, Laravel 12, Laravel Sanctum
- MySQL
- Génération de PDF (contrats, quittances)
- Docker (déploiement sur Render)

## Lancer le projet

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

L'API est disponible sur `http://localhost:8000/api/v1` (route de santé : `GET /api/v1/health`).

## Auteur

Dosseh APETI – [github.com/2005-DK](https://github.com/2005-DK)
