# Graph'in Cookies

Extension WordPress de consentement aux cookies, développée par Graph'in pour remplacer Cookie Notice & Compliance sur les sites clients.

## Ce qu'elle fait

- Bandeau conforme aux recommandations de la CNIL : accepter et refuser ont le même poids, lien « Continuer sans accepter », choix par catégorie, choix conservé 6 mois puis redemandé.
- Blocage préalable : Google Analytics, Tag Manager et le pixel Meta sont neutralisés dans le HTML tant que le visiteur n'a pas accepté, même s'ils ont été posés par WPCode ou par le thème. Les vidéos YouTube et Vimeo, les cartes Google Maps et les widgets Trustindex affichent un message à la place, avec un bouton pour les autoriser.
- Google Consent Mode v2.
- Sites multilingues (Polylang, WPML) : le bandeau passe en anglais sur les pages qui ne sont pas en français, avec ses propres textes modifiables dans les réglages. Le contenu de la page « Politique de cookies » générée reste en français.
- Registre des consentements avec IP tronquée, export CSV, purge automatique.
- Page « Politique de cookies » créée à l'activation, générée à partir des services déclarés.
- Couleurs reprises automatiquement d'Enfold (jeu de couleurs « Main Content »), puis de theme.json, puis du Customizer. Réglage manuel possible.
- Ajoute un test positif dans Santé du site.
- Pages de confidentialité et de mentions légales, nom et e-mail du responsable : lus dans la fiche d'identité commune aux extensions Graph'in (Réglages → Identité du site, bibliothèque `includes/graphin-identity/`). La fiche se remplit seule (Yoast, Rank Math, WordPress, Enfold, fouille des mentions légales, de la page contact et du pied de page) et se corrige à la main. La politique de cookies nomme le responsable et renvoie vers les mentions légales quand elles sont connues.

## Remplacement de Cookie Compliance

À l'activation, l'extension :

1. reprend le lien vers la politique de confidentialité, le message s'il a été traduit et les scripts collés dans « Script blocking » ;
2. désactive Cookie Compliance (sans le supprimer) ;
3. reprend ses shortcodes `[cookies_accepted]`, `[cookies_revoke]`, `[cookies_policy_link]` et ses fonctions PHP `cn_cookies_accepted()`, `cn_cookies_refused()` pour que les pages existantes restent intactes.

Aucune page existante n'est modifiée.

## Shortcodes

| Shortcode | Rôle |
|---|---|
| `[graphin_cookies_politique]` | Contenu complet de la politique de cookies |
| `[graphin_cookies_reglages label="Gérer mes cookies"]` | Lien qui rouvre les réglages |

Tout lien vers `#gcook` ou `#cookies`, ou tout élément de classe `gcook-open`, rouvre aussi les réglages (pratique dans un menu Enfold).

## API JavaScript

```js
GCook.open();             // ouvrir les réglages
GCook.granted('analytics'); // true / false
document.addEventListener('gcook:change', e => console.log(e.detail));
```

## Compatibilité

- PHP 7.2 à 8.4, WordPress 5.6 et plus, multisite (activation réseau ou site par site).
- Apache, Nginx, LiteSpeed. OVH et Hostinger.
- Caches de page : le HTML est identique pour tous les visiteurs, le choix est appliqué dans le navigateur. Exclusions déclarées pour WP Rocket, LiteSpeed Cache, Autoptimize et SiteGround Optimizer. Le cache est vidé à chaque enregistrement des réglages.
- Désactiver le blocage côté serveur en cas de besoin : `define( 'GCOOK_DISABLE_BLOCKER', true );` dans `wp-config.php`.

Avec Enfold, laisser désactivé l'onglet « Privacy and Cookies » du thème pour ne pas afficher deux bandeaux.

## Mises à jour

Les mises à jour arrivent par les releases GitHub, via le mécanisme standard de WordPress (auto-update activé à l'installation). Pour publier une version :

1. changer `Version:` et `GCOOK_VERSION` dans `graphin-cookies.php` ;
2. créer un tag `vX.Y.Z` et le pousser.

L'action GitHub vérifie que le tag correspond à la version, construit `graphin-cookies.zip` et l'attache à la release.
