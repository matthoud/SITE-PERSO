# Identité visuelle — phase 2

Maquettes (desktop, mobile, planches d'identité) : https://claude.ai/artifact/2rRxXhZ3tuSY72E5jhamuw

**Direction retenue le 10/12/2026 : « graphite et ambre ».** Elle remplace la première proposition « console » (menthe et bleu acier), gardée sur le canvas pour mémoire.

Un gris neutre, un seul accent chaud et des titres à empattements. Le ton est posé et éditorial : un portail qui se lit comme un carnet technique. Le portfolio utilise la même charte et le même accent. Il se distingue par sa sous-navigation et sa mise en page, pas par une couleur.

## Couleurs

| Rôle                                      | Sombre (défaut)                    | Clair                              |
| ----------------------------------------- | ---------------------------------- | ---------------------------------- |
| Fond                                      | `#121212`                          | `#F6F4F0`                          |
| Surface (cartes)                          | `#1B1B1B`                          | `#FFFFFF`                          |
| Surface 2 (tuiles, survol)                | `#242424`                          | `#EEEAE3`                          |
| Bordure                                   | `#2E2E2E`                          | `#DDD7CC`                          |
| Séparateur                                | `#262626`                          | `#E6E1D8`                          |
| Texte                                     | `#F2EFEA`                          | `#1A1814`                          |
| Texte secondaire                          | `#D9D4CC`                          | `#3A362F`                          |
| Texte discret                             | `#A39E96`                          | `#6B655C`                          |
| **Ambre : actions, liens, élément actif** | `#F59E0B` (texte dessus `#1A1206`) | `#B45309` (texte dessus `#FFFFFF`) |
| Ambre au survol                           | `#FBBF24`                          | `#92400E`                          |

L'ambre est réservé aux actions. Les statuts ont leurs propres couleurs, désaturées pour ne pas concurrencer l'accent :

| Statut                                        | Sombre    | Clair     | Teinte de fond (badge, sombre) |
| --------------------------------------------- | --------- | --------- | ------------------------------ |
| Opérationnel, en production, en ligne, publié | `#7BC48F` | `#2F7A46` | `#1E2A21`, bordure `#2F4A36`   |
| Dégradé, en pause, brouillon, à compléter     | `#E9C46A` | `#8A6100` | `#33291A`                      |
| Indisponible, abandonné, erreur               | `#E5675B` | `#B83A2F` | `#2A1517`                      |
| Maintenance, en développement, privé          | `#8FA8C8` | `#45658F` | `#262A31`                      |
| Terminé                                       | `#D9D4CC` | `#3A362F` | —                              |

Un statut est toujours écrit en toutes lettres, jamais signalé par sa seule couleur. En thème clair, chaque couleur de texte garde un contraste de 4,5:1 au minimum sur le fond.

## Typographies

- **Fraunces** 500/600 : titres. Empattements doux, `letter-spacing: -0.015em`.
- **Inter** 400/500/600 : texte et interface. Taille de base 15 px.
- **JetBrains Mono** 400/500 : code, chemins (`/docs`), versions, dates, étiquettes.
- Échelle : 52 · 42 · 30 · 24 · 18 · 15 · 13 · 12.

## Formes et rythme

- Rayons : 8 à 10 px (boutons, champs), 12 à 14 px (cartes), 4 px (étiquettes), 999 px (filtres en pastille).
- Cibles tactiles de 44 px minimum. Contenu limité à 1200 px de large (1360 px pour les docs).
- Animations : transitions de 150 à 200 ms sur la couleur et l'opacité. `prefers-reduced-motion` respecté.

## Principes repris dans les maquettes

- Accueil en blocs courts, chacun renvoyant à sa rubrique. Aucun bloc parcours ou compétences.
- Docs sur 3 colonnes : arbre à gauche, contenu au centre, sommaire à droite. Sur mobile, l'arbre et le sommaire passent dans un panneau qui s'ouvre depuis le bas de l'écran.
- Mobile : menu plein écran, bascule du thème dans le menu. L'admin mobile a une barre d'onglets en bas et un bouton « créer ».
- Les contenus manquants s'affichent comme « à compléter » (jaune, bordure en pointillés), jamais comme un faux contenu.
