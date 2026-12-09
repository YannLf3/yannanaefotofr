# Journal de bord

> Décisions, commandes utiles, points à vérifier. Le plus récent en haut.

---

## 2026-12-09 — Phase 0 : cadrage

### Fait
- Lecture de `design-system.md` et des 2 maquettes, découpées en tranches de 1000 px pour être lisibles.
  - `Collé 09-12-2026 à 21.16.36.png` = **V4** (menu fermé, variante taupe).
  - `Collé 09-12-2026 à 21.16.30.png` = **menu-lang** (menu ouvert, variante bleu acier).
- Livrables : `CADRAGE.md` (JTBD, conception back-end en 6 étapes, arborescence, routes, plan des phases, écarts), `schema-propose.sql`, `INVENTAIRE-TEXTES.md`.
- Dépôt git initialisé (branche `main`).

### Décisions (proposées, en attente de validation)
- SQL compatible MySQL 8 **et** MariaDB (Hostinger) : `utf8mb4_unicode_ci`, `CHECK`, JSON validé.
- Langues : liste unique dans `config('langs')`, colonne `lang` VARCHAR(5) dont seul le format est contrôlé en base.
- Sections : contenu JSON par langue, champs déclarés dans `config/sections.php` (forme dans le code, fond en base).
- 6 catégories fixes, couleur d'onglet tirée des tokens du design system.
- Comptes BO créés par CLI (`bin/create-user.php`), jamais par seed.
- Visites mesurées côté serveur (pas de JS, pas de cookie) ; clic Patreon compté par `sendBeacon`.
- `public/build/` non versionné (généré par Vite en local, déployé tel quel).
- Masters ré-encodés sans EXIF conservés dans `storage/masters/` ; originaux jamais conservés.

### Environnement local relevé
| Outil | État |
|---|---|
| PHP | 8.5.10 (prod visée : 8.3 → risque d'utiliser une syntaxe 8.4/8.5 sans s'en rendre compte) |
| Extensions PHP | gd, exif, intl, mbstring, pdo_mysql ✅ — imagick ❌ |
| Node / npm | 26.4.0 ✅ |
| MySQL / MariaDB | ❌ non installé |
| Composer | ❌ non installé |
| exiftool | ❌ non installé (requis pour le critère « EXIF supprimé » de la phase 2) |
| git | 2.55.0 ✅ |

### Points à vérifier
- [ ] Hostinger : moteur et version de la base (MariaDB probable), version PHP 8.3 disponible, extensions (GD avec AVIF ? Imagick ?), `memory_limit`, `upload_max_filesize`, `post_max_size`, `max_file_uploads`, `max_execution_time`.
- [ ] Hostinger : accès SSH et cron disponibles selon l'offre.
- [ ] Argon2id disponible dans le PHP de Hostinger (`password_hash` avec `PASSWORD_ARGON2ID`) ; sinon repli bcrypt documenté.
- [ ] Profils couleur : GD ignore les profils ICC (une photo Adobe RGB ou Display P3 ressortirait délavée). Si Imagick est dispo → conversion sRGB ; sinon, exporter en sRGB depuis Lightroom (consigne à écrire dans le BO).
- [ ] Licences des polices : Cormorant Garamond (SIL OFL) ; Satoshi (Fontshare, ITF Free Font License : vérifier les conditions d'auto-hébergement).
- [ ] Support navigateur : API Popover (menu des langues), View Transitions inter-documents → à vérifier avec `modern-web-guidance` en phase 1/4.
- [ ] Valider `schema-propose.sql` sur une vraie base (aucun SGBD local pour l'instant).

### Commandes utiles
```bash
# Découper une maquette haute en tranches lisibles (PHP GD, sans dépendance)
php -r '$im=imagecreatefrompng("V4.png");$h=imagesy($im);for($y=0,$i=0;$y<$h;$y+=900)imagepng(imagecrop($im,["x"=>0,"y"=>$y,"width"=>imagesx($im),"height"=>min(1000,$h-$y)]),sprintf("v4_%02d.png",$i++));'
```
