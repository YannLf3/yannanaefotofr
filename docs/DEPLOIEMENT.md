# Déploiement sur Hostinger — photo.yannleflohic.fr

> Hébergement mutualisé Hostinger, **sans SSH ni cron** (décision de Yann) : tout se fait depuis **hPanel**, le **Gestionnaire de fichiers** et **phpMyAdmin**.
> Pas de Node en production : les assets sont compilés en local et envoyés tout prêts.
> Structure du projet et installation locale : voir le [README](../README.md).

### Vue d'ensemble

Premier déploiement, dans cet ordre :

1. Relever la configuration PHP (§1).
2. Créer le sous-domaine `photo.yannleflohic.fr` (§2).
3. Créer la base, les tables, le contenu de départ et les comptes (§3).
4. Fabriquer le paquet en local (§4), l'envoyer et l'extraire (§5).
5. Créer `config/.env` sur le serveur (§6).
6. Vérifier le certificat SSL et dérouler la checklist (§7).
7. Déclarer le site à Google (§11, facultatif).

Mises à jour suivantes : §10.

---

## 0. Pré-requis en local (une seule fois)

```bash
brew install php@8.3 composer mariadb exiftool node
```

```bash
bash bin/fetch-fonts.sh
```

```bash
npm install && composer install
```

---

## 1. Relever la configuration PHP de Hostinger

hPanel → **Sites web** → *yannleflohic.fr* → **Avancé** → **Configuration PHP**.

1. Onglet **Version PHP** : choisir **8.3**.
2. Onglet **Extensions PHP** : vérifier que ces extensions sont cochées, puis reporter le résultat ci-dessous.
3. Onglet **Options PHP** : noter les limites.

| Élément | Valeur Hostinger | Requis / conseillé |
|---|---|---|
| Version PHP | `[À VÉRIFIER]` | 8.3 |
| pdo_mysql | `[À VÉRIFIER]` | obligatoire |
| gd | `[À VÉRIFIER]` | obligatoire (traitement des images) |
| GD avec AVIF (`imageavif`) | `[À VÉRIFIER]` | conseillé (sinon WebP seul) |
| imagick | `[À VÉRIFIER]` | conseillé (conversion des profils couleur en sRGB) |
| exif | `[À VÉRIFIER]` | obligatoire (orientation des photos) |
| mbstring | `[À VÉRIFIER]` | obligatoire |
| sodium / Argon2id | `[À VÉRIFIER]` | obligatoire pour `PASSWORD_ARGON2ID` |
| memory_limit | `[À VÉRIFIER]` | ≥ 256M |
| upload_max_filesize | `[À VÉRIFIER]` | ≥ 32M |
| post_max_size | `[À VÉRIFIER]` | ≥ 32M |
| max_execution_time | `[À VÉRIFIER]` | ≥ 60 |
| Moteur de base | `[À VÉRIFIER]` (MariaDB probable) | MySQL 8 ou MariaDB ≥ 10.11 |

> Astuce : la version exacte de la base apparaît en haut de phpMyAdmin (« Version du serveur »).

---

## 2. Créer le sous-domaine

### 2.1 Vérifier s'il existe déjà

hPanel → **Sites web** → *yannleflohic.fr* → **Tableau de bord** → **Domaines** → **Sous-domaines** (selon la version de hPanel, le menu peut aussi être directement **Domaines** → **Sous-domaines**).

- `photo.yannleflohic.fr` n'apparaît pas : passer au §2.2.
- Il apparaît avec le dossier `public_html/photo-app/public` : rien à faire, passer au §2.3.
- Il apparaît avec **un autre dossier** (par exemple `public_html/photo`) : hPanel ne permet en général pas de changer le dossier d'un sous-domaine. Vérifier que ce dossier ne contient rien d'utile, **supprimer** le sous-domaine (icône corbeille), puis le recréer au §2.2. La suppression du sous-domaine ne supprime pas son dossier : l'effacer ensuite à la main dans le Gestionnaire de fichiers s'il ne sert plus.

### 2.2 Le créer

Dans le même écran **Sous-domaines** :

1. Nom : `photo` (domaine `yannleflohic.fr`).
2. Cocher **Dossier personnalisé** et saisir : `photo-app/public`.
3. Valider. Le site sera servi depuis `public_html/photo-app/public/`.
4. Ouvrir ce dossier dans le Gestionnaire de fichiers : si Hostinger y a placé un fichier d'accueil par défaut (`default.php` ou `index.html`), le supprimer. Il serait servi à la place du site.

### 2.3 Vérifier le DNS

- **Le domaine utilise les serveurs DNS de Hostinger** (hPanel → **Domaines** → *yannleflohic.fr* → **DNS / Serveurs de noms**, serveurs du type `ns1.dns-parking.com`) : l'enregistrement du sous-domaine est créé automatiquement. Rien à faire.
- **Le DNS est géré ailleurs** (chez le registraire du domaine) : y ajouter un enregistrement `A` de nom `photo` qui pointe vers l'adresse IP de l'hébergement (hPanel → **Sites web** → *yannleflohic.fr* → **Tableau de bord** → détails du plan, « Adresse IP »).

La propagation prend de quelques minutes à 24 h. Vérification en local :

```bash
dig +short photo.yannleflohic.fr
```

La commande doit afficher l'adresse IP de l'hébergement.

### 2.4 Version de PHP

La version de PHP se règle par site web dans hPanel (§1). Si le sous-domaine dépend du site `yannleflohic.fr`, passer en PHP 8.3 s'applique aussi au site principal : vérifier d'abord que celui-ci le supporte.

**Pourquoi ce chemin `photo-app/public` ?** Seul `public/` doit être visible. Le reste du projet (`app/`, `config/`, `storage/`…) est dans `photo-app/`, hors de portée du sous-domaine. Comme `photo-app/` se trouve quand même sous `public_html/`, le fichier `.htaccess` à la racine du projet (`Require all denied`) bloque tout accès par le domaine principal, par exemple `yannleflohic.fr/photo-app/config/.env`. → Test au §7.

---

## 3. Créer la base de données

hPanel → **Bases de données** → **Gestion**.

1. Créer une base et un utilisateur. Hostinger préfixe les noms, par exemple `u123456789_photo`.
2. Mot de passe : en générer un long (bouton du générateur), puis le **noter dans un gestionnaire de mots de passe**, jamais dans un fichier du dépôt.
3. Ouvrir **phpMyAdmin** sur cette base.

### Créer les tables

En local :

```bash
php bin/migrate.php --export > deploy/migrations.sql
```

Dans phpMyAdmin → onglet **Importer** → choisir `deploy/migrations.sql` → **Exécuter**.

Mises à jour suivantes : n'exporter que les nouvelles migrations. Exemple à partir de la 009 :

```bash
php bin/migrate.php --export 009 > deploy/migrations-009.sql
```

Au premier déploiement, l'export complet ci-dessus contient déjà tout (001 à 010). La commande « à partir de la 009 » ne sert que si la base de production a été créée avant le 10/12/2026 : elle ajoute le lieu et la date des photos (009) et le point focal (010).

### Contenu de départ (premier déploiement seulement)

Le script ne remplace jamais un texte déjà modifié, on peut donc le rejouer sans risque.

```bash
php bin/seed.php --export > deploy/seed.sql
```

Dans phpMyAdmin → **Importer** → `deploy/seed.sql`.

### Comptes de Yann et d'Anaé

En local, une fois par personne :

```bash
php bin/create-user.php --export
```

Le script demande l'e-mail, le prénom et le mot de passe (saisie masquée), puis affiche une ligne `INSERT INTO users …`. La copier dans phpMyAdmin → onglet **SQL** → **Exécuter**. **Ne pas enregistrer cette ligne dans un fichier** : elle contient le hash du mot de passe.

⚠️ Le hash est en Argon2id si le PHP local le propose. Vérifier que le PHP de Hostinger sait le lire (`sodium` ou Argon2 dans les extensions, §1). Sinon : se connecter une première fois en local avec un PHP en bcrypt, ou recréer le compte quand le BO sera en ligne.

---

## 4. Préparer le paquet

```bash
npm run package
```

Le script crée `deploy/photo-AAAAMMJJ-HHMM.zip` à partir du code **commité**. Il ne contient jamais le `.env` local.

---

## 5. Envoyer les fichiers

hPanel → **Gestionnaire de fichiers** → `public_html/`.

1. Créer le dossier `photo-app` (premier envoi seulement).
2. Entrer dans `photo-app/` → **Importer** le zip → clic droit → **Extraire** ici.
3. Supprimer le zip après l'extraction.
4. Vérifier la présence de `photo-app/.htaccess`, `photo-app/public/.htaccess` et `photo-app/public/uploads/.htaccess`. Les fichiers cachés s'affichent via l'option « Afficher les fichiers cachés ».

**Mise à jour** : même procédure (détail au §10). L'extraction écrase le code mais ne touche **pas** à `config/.env` (absent du zip), ni à `public/uploads/` et `storage/`.

---

## 6. Créer `config/.env` sur le serveur

Dans le Gestionnaire de fichiers : `photo-app/config/` → **Nouveau fichier** `.env`. Contenu (modèle : `config/.env.example`) :

```ini
APP_ENV=production
APP_DEBUG=false
APP_URL=https://photo.yannleflohic.fr
APP_KEY=
DB_HOST=localhost
DB_PORT=3306
DB_NAME=u123456789_photo
DB_USER=u123456789_photo
DB_PASS=
VITE_DEV_SERVER=
```

- `APP_KEY` : générer **une nouvelle clé pour la production** (ne pas réutiliser celle du local) :

```bash
php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'
```

- Droits du fichier : clic droit → **Permissions** → `600` (lecture et écriture pour le propriétaire seulement).
- `storage/` et `public/uploads/` doivent être inscriptibles (`755` pour les dossiers, c'est le réglage par défaut chez Hostinger).

---

## 7. SSL et vérifications

hPanel → **Sécurité** → **SSL** : vérifier que le certificat (gratuit) couvre `photo.yannleflohic.fr`, sinon l'installer. Hostinger l'émet en général tout seul quelques minutes après la création du sous-domaine, une fois le DNS propagé (§2.3). Le passage en HTTPS est forcé par `public/.htaccess`.

Checklist après chaque mise en ligne :

| Test | Résultat attendu |
|---|---|
| `http://photo.yannleflohic.fr/` | redirige vers `https://…/fr/` (ou `/en/`, `/es/` selon le navigateur) |
| `https://photo.yannleflohic.fr/en/` et `/es/` | page dans la bonne langue |
| `https://photo.yannleflohic.fr/fr/page-qui-nexiste-pas` | page 404 en français |
| `https://yannleflohic.fr/photo-app/config/.env` | **403 Interdit** (jamais le contenu !) |
| `https://photo.yannleflohic.fr/.env` | 403 ou 404 |
| `https://photo.yannleflohic.fr/build/.vite/manifest.json` | 403 |
| En-têtes (outil de dev du navigateur → Réseau) | `Content-Security-Policy`, `Strict-Transport-Security`, `X-Content-Type-Options` présents |
| En-têtes de la page d'accueil | **pas** de `X-Powered-By` (la version de PHP ne doit pas apparaître) |
| `https://photo.yannleflohic.fr/build/assets/traversee-….glb` (onglet Réseau) | `Cache-Control: public, max-age=31536000, immutable` ; type `model/gltf-binary` |
| Accueil sur téléphone | l'image fixe du refuge s'affiche tout de suite, puis la scène 3D ; le défilement traverse le vallon |
| Formulaire de contact (message d'essai) | « Message envoyé », puis le message apparaît dans le BO → Messages (aucun e-mail n'est envoyé) |
| `https://photo.yannleflohic.fr/sitemap.xml` | liste les pages dans les trois langues |
| `https://photo.yannleflohic.fr/robots.txt` | répond, exclut `/admin` et indique le sitemap |
| Onglet du navigateur | le favicon (« À » sur carré encre) s'affiche ; `/favicon.ico` et `/site.webmanifest` répondent 200 |
| `https://photo.yannleflohic.fr/admin` | redirige vers la page de connexion ; la connexion avec un compte créé au §3 fonctionne |
| Pied de page | le lien Instagram mène à `@yannanaefotofr` |
| BO → **Sauvegarde** → « Télécharger la base » | un fichier `atny-base-AAAA-MM-JJ.sql` se télécharge (si l'archive des photos échoue : activer l'extension `zip` dans hPanel → Avancé → Configuration PHP) |
| BO → fiche d'un article en brouillon → **Aperçu sur le site** | la page s'affiche avec le bandeau « Aperçu » ; la même adresse publique répond 404 |
| Lighthouse mobile (Chrome → outils de dev → Lighthouse) | accessibilité, bonnes pratiques et SEO à 100 ; performance ≥ 90 (≥ 80 pour l'accueil) |

---

## 8. Tâches planifiées sans cron

Pas de cron (décision de Yann). Les tâches quotidiennes se déclenchent par **« pseudo-cron »** (`App\Core\Maintenance`) : la première visite du jour (site ou BO) les lance, une seule fois par jour, avec un verrou en base (`GET_LOCK`). Elles tournent après l'envoi de la page, donc le visiteur n'attend pas (`litespeed_finish_request` sur Hostinger). Au programme :
- suppression du sel de la veille ;
- agrégation des statistiques ;
- purge des visites de plus de 13 mois ;
- purge des messages de plus de 12 mois ;
- purge des fichiers temporaires.

Le tableau de bord du BO affiche la date du dernier passage (« État technique du site »).

## 8 bis. Taille des photos envoyées

Le BO envoie les photos une par une : seule la limite **par fichier** compte. Réglez `upload_max_filesize` à au moins **32M** et `post_max_size` un peu au-dessus (§1). Le BO affiche la limite en vigueur sous la zone d'import.

---

## 8 ter. Avant la première mise en ligne

Le code est prêt (phase 6 terminée). Restent les contenus et les comptes, à faire dans cet ordre :

1. Créer le premier compte (§3, « Comptes de Yann et d'Anaé »). Le second peut ensuite se créer depuis le BO, page **Comptes**.
2. Relire dans le BO les textes rédigés en premier jet le 10/12/2026 : page Nous, pied de page, mentions légales et confidentialité (vérifier en particulier le code postal 36250 de Saint-Maur et l'adresse e-mail). Écrire l'intro de la page Contact. Les mentions légales sont obligatoires avant l'ouverture au public.
3. Donner une description française à chaque photo importée : sans elle, la photo reste invisible sur le site.
4. Faire passer le test d'utilisabilité du BO à Anaé (`CADRAGE.md` §2) et corriger ce qui bloque.
5. Envoyer le paquet (§4 et §5), puis dérouler la checklist du §7.
6. Faire une première sauvegarde depuis le BO (page **Sauvegarde** : base en .sql et photos en .zip), puis une fois par mois. Ranger les fichiers hors du dépôt et hors de tout service public : le .sql contient les messages reçus et les hash des mots de passe.

---

## 9. En cas de problème

- **Page blanche ou erreur 500** : lire `photo-app/storage/logs/app-AAAA-MM-JJ.log` (une ligne JSON par erreur, avec l'identifiant `request_id` qu'on retrouve dans l'en-tête `X-Request-Id`).
- **Erreur 503** : la base ne répond pas → vérifier `DB_*` dans `.env`.
- **Styles absents** : le dossier `public/build/` manque. Refaire `npm run package` et renvoyer le zip.

---

## 10. Mettre à jour le site

À chaque nouvelle version du code :

1. **Sauvegarder** depuis le BO (page **Sauvegarde** : base, et photos si beaucoup ont été ajoutées).
2. En local, commiter le travail : le paquet ne contient que le code commité.
3. **Migrations** : dans phpMyAdmin, onglet **SQL**, lister celles déjà passées en production :

   ```sql
   SELECT version FROM schema_migrations ORDER BY version;
   ```

   Si une migration plus récente existe dans `database/migrations/`, l'exporter à partir de son numéro (exemple : la 011), puis l'importer dans phpMyAdmin **avant** d'envoyer le code :

   ```bash
   php bin/migrate.php --export 011 > deploy/migrations-011.sql
   ```

4. Fabriquer le paquet (§4), l'envoyer et l'extraire (§5), supprimer le zip du serveur.
5. Dérouler la checklist du §7, au moins : accueil, une page catégorie, un article, la connexion au BO.

**Fichiers supprimés du projet** : l'extraction ajoute et écrase, mais n'efface rien. Un fichier retiré du code reste sur le serveur ; le supprimer à la main s'il gêne.

**Revenir en arrière** : garder le zip précédent dans `deploy/`. En cas de problème, le renvoyer et l'extraire. Si une migration a été appliquée entre-temps, restaurer aussi la base depuis la sauvegarde de l'étape 1 (phpMyAdmin → **Importer**).

---

## 11. Google Search Console (facultatif)

Pour suivre l'indexation et accélérer la prise en compte du site :

1. Aller sur https://search.google.com/search-console et ajouter une propriété de type **Préfixe de l'URL** : `https://photo.yannleflohic.fr/`.
2. Choisir la validation par **enregistrement DNS** : copier la valeur `TXT` fournie par Google, puis l'ajouter dans hPanel → **Domaines** → *yannleflohic.fr* → **DNS** (type `TXT`, nom `@` ou `photo` selon ce que Google indique). Cette méthode ne demande aucune modification du code.
3. Une fois la propriété validée : **Sitemaps** → saisir `sitemap.xml` → **Envoyer**.
