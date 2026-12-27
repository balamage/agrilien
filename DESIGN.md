# Design

The look of Agrilien, version 2. So far only the landing page uses it (`public/assets/css/site.css`, `templates/site-header.php`, `templates/site-footer.php`). The other pages still use `style.css`.

## Idea

A Congolese popular painting you can shop from. The road comes down from the Virunga hills with the harvest and ends at the lake. The loaded chukudu carries real listings as price signs.

## Colour

| Name | Value | Use |
|---|---|---|
| Lake | `#0b57b4` | Hero sky, footer, big price |
| Sky | `#1668c9` | Shore, potato background |
| Pale sky | `#cfe6fd` | Empty state, messages |
| Sulphur | `#ffc928` | Price signs, selected category, the steps section |
| Hill | `#1a7a40` | Seller section, "Vérifié" |
| Ink | `#221a2b` | Text, secondary buttons |
| Ember | `#c8321c` | Main buttons only |
| Wood | `#c98a4b`, `#8a5529` | Sign frames and posts |

Colour comes in large flat areas. No gradients between hues, no shadows, no glow.

## Type

- Sansita 800 and 700: headings, product names, prices.
- Atkinson Hyperlegible Next: everything else. Its slashed zero is intended.
- Both are self-hosted in `public/assets/fonts`. Sentence case everywhere.

## Parts

- **Price sign:** name, price, unit, on a painted board with a wooden post. Always show the unit.
- **Harvest drawings:** one per category in `public/assets/images/recoltes`, chosen by `category_art()`. They stand in when a listing has no photo, so each shows the category, not one product.
- **Buttons:** ember for the main action, ink for the others, 48px high, 8px corners.
- **Icons:** Lucide, 20px, stroke 2, through `icon()`. No emoji.

## Motion

The chukudu rolls in once and its signs go up. Nothing loops. All motion stops with `prefers-reduced-motion`.

## Rules

- No invented figures, reviews or partners.
- Say plainly that payment and delivery happen between people.
- Keep the volcano calm: Nyiragongo destroyed parts of Goma in 2002 and 2021.

The drawings were made for this project as SVG code; no photo or outside artwork is used.
