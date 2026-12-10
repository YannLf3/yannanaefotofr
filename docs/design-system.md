# Design system — « À Travers Nos Yeux » (v1 — 09/12/2026)

> Source de vérité visuelle pour le méga-prompt. Valeurs issues de l'analyse des 4 sites d'inspiration + maquettes Figma.

## 1. Analyse des inspirations (valeurs relevées)
| Site | Couleurs | Polices | Tech / effet repris |
|---|---|---|---|
| project-aperture.com | `#211D20` / `#F2FFF1` | Satoshi + Cormorant Garamond | Lenis ; **galerie en bandes N&B** ; **roll des lettres au hover** ; easing `(.2,.7,.2,1)` |
| dianedesclaux.com | `#FAFBFB` / noir | FT System | **nom répété en grille sur photo plein écran** ; easing `(.16,1,.3,1)` |
| jxdstudio.com | `#0C0C0C` / accent `#C9B6A2` | Akshar XXL + Glory | GSAP + ScrollTrigger + Barba (transitions de page) |
| orastudio.ca | `#242424` | Queens (serif 200 px) + Apercu | serif géant sur photo N&B ; easing `(.87,0,.13,1)` |

## 2. Couleurs (tokens CSS)
Ambiance : **fond crème + sections sombres** (galerie, scène 3D, grille du nom) pour faire ressortir les photos.

```css
:root {
  /* Neutres clairs */
  --c-cream:  #F4EFE6;  /* fond général */
  --c-sand:   #E3D8CB;  /* cartes, fonds de section (taupe-beige clair) */
  --c-taupe:  #C9B6A2;  /* taupe-beige, bordures, déco, texte sur fond sombre */
  /* Sombres */
  --c-ink:    #211D20;  /* texte principal + sections sombres (noir chaud) */
  --c-muted:  #6E6259;  /* texte secondaire — uniquement sur --c-cream */
  /* Accents */
  --c-steel:  #46607A;  /* bleu acier : citation, bloc dons */
  --c-terra:  #A9543A;  /* terracotta : liens, CTA, focus, accents */
  --c-terra-light: #EB8F73; /* terracotta éclairci : accent de texte sur photo sombre (hero) */
  --c-line:   rgb(33 29 32 / .12);
}
```

Contrastes WCAG vérifiés :
- ink/cream 14.5 · ink/sand 11.9 · taupe/ink 8.5 (AAA)
- cream sur steel 5.7 · terra/cream 4.6 · muted/cream 5.2 (AA)
- ⚠️ terra/sand 3.7 et muted/sand 4.2 → **gros texte (≥ 24 px) ou UI seulement** sur `--c-sand`.
- `--c-terra-light` : même teinte que `--c-terra` (OKLCH h 37,7°), plus clair (L 0,74). Ajouté le 2026-12-10 à la demande de Yann pour le mot en italique du hero : `--c-terra` tombe vers 2,7:1 sur la roche de la photo. Sur la photo du hero : 5,8:1 en médiane, 98 % du mot à 3:1 ou plus · terra-light/ink 6,9. **Gros texte sur fond sombre seulement** ; jamais sur `--c-cream` (2,1:1).

## 3. Typographie
- **Display : Cormorant Garamond** (Google Fonts, 400/500 + italique 400), auto-hébergée en woff2.
- **Texte / UI : Satoshi** (Fontshare, 400/500/700), auto-hébergée en woff2.
- `font-display: swap` + `<link rel="preload">` sur les 2 fichiers principaux.

| Token | Usage | Valeur |
|---|---|---|
| `--fs-mega` | hero, grille du nom | `clamp(4rem, 14vw, 12.5rem)` · lh .9 · ls −0.02em · Cormorant 400 |
| `--fs-h1` | titres de page | `clamp(3rem, 8vw, 6.5rem)` · lh 1 · Cormorant 400 |
| `--fs-h2` | titres de section | `clamp(2.25rem, 5vw, 4rem)` · lh 1.05 · Cormorant 400 (italique pour 1 mot clé) |
| `--fs-h3` | cartes | `1.5rem` · lh 1.2 · Satoshi 500 |
| `--fs-body` | texte | `clamp(1rem, .95rem + .2vw, 1.125rem)` · lh 1.6 · Satoshi 400 |
| `--fs-small` | légendes, méta | `.8125rem` · ls .08em · **uppercase** · Satoshi 500 |

Règle : contraste d'échelle fort (titre XXL + petit texte en capitales espacées), comme les 4 inspirations.

## 4. Espacement & grille
- Échelle 4 px : `--s-1:.25rem` … `--s-10:10rem` ; sections : `padding-block: clamp(6rem, 12vw, 10rem)`.
- Grille 12 colonnes, gouttière `clamp(1rem, 2vw, 2rem)`, marges `clamp(1.25rem, 4vw, 4rem)`.
- Rayons : `0` sur les photos (éditorial), `999px` pour les boutons pilule.

## 5. Mouvement (motion)
```css
:root {
  --ease-out:    cubic-bezier(.16, 1, .3, 1);   /* expo-out : entrées, hovers */
  --ease-inout:  cubic-bezier(.87, 0, .13, 1);  /* expo-in-out : transitions de page, rideaux */
  --ease-soft:   cubic-bezier(.2, .7, .2, 1);   /* défilements, galerie */
  --dur-fast: 200ms; --dur-base: 500ms; --dur-slow: 900ms; --dur-page: 1100ms;
}
```
- GSAP : `expo.out` / `expo.inOut` (équivalents).
- Scroll fluide : **Lenis** (lerp .1), synchronisé avec ScrollTrigger.
- Révélations texte : lignes masquées (`overflow:hidden`) + translateY 110 % → 0, décalage 0.06 s par ligne.
- Photos : `clip-path: inset(100% 0 0 0)` → `inset(0)` + scale 1.15 → 1.

## 6. Effets signature retenus
1. **Roll des lettres au hover** (nav, liens CTA) : chaque lettre est dupliquée dans un `<span>` de hauteur 1em avec `overflow:hidden` ; au survol, les deux copies montent de −100 % avec un délai de 0.02 s par lettre ; `--ease-out`, 400 ms. Le texte accessible reste dans un `aria-label`, les spans sont en `aria-hidden`.
2. **Galerie en bandes N&B** (accueil, section Galerie, fond `--c-ink`) : 6 bandes verticales = 6 catégories ; image `filter: grayscale(1)` ; au survol ou au focus, la bande passe en `flex-grow: 3`, en couleur, avec le nom de la catégorie en Cormorant ; petit onglet coloré sous chaque bande (teintes dérivées de la palette). Sur mobile : bandes empilées horizontalement, sans hover.
3. **Nom en grille sur photo** (après le hero ou en intro de la page Nous, fond `--c-ink`) : photo plein écran, « À Travers Nos Yeux » répété en grille (Satoshi 500, `--fs-small`, `--c-cream` à 80 %) ; parallaxe légère de la photo au scroll, la grille reste fixe.

## 7. Accessibilité & repli
- `prefers-reduced-motion: reduce` → pas de Lenis, pas de scène 3D au scroll (image statique du relief), fondus de 200 ms seulement.
- Focus visible : `outline: 2px solid var(--c-terra); outline-offset: 3px`.
- Curseur custom désactivé sur les écrans tactiles (`(hover: none)`).
