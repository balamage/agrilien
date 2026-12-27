# Design

The look of the whole app: the original Agrilien design, with readable lettering. One stylesheet, `public/assets/css/site.css`; shared layout in `templates/header.php` and `footer.php`.

The owner asked twice to keep the original look. Improve details; do not replace the layout, the colours or the headings.

## Colour

| Name | Value | Use |
|---|---|---|
| Forest | `#153d2a` | Hero, headings, main buttons |
| Deep forest | `#102f21` | Sidebar, footer |
| Lime | `#d4ef67` | Hero button and accent word, active menu item, unread counts |
| Moss | `#5f7a35` | The italic word in headings on a light background |
| Field, paper | `#f7f7f1`, `#fffefa` | Page and header backgrounds |
| Ink, soft ink | `#1c2b21`, `#59665b` | Text |

Red is only for signing out, errors, refusals and deleting.

## Type

- **Manrope** for headings and prices, **DM Sans** for everything else, **Gelasio italic** for the one accent word of a heading. All self-hosted. Gelasio has the shapes of Georgia, which phones do not have.
- No text below 14px. Sentence case, no wide letter-spacing.
- Headings are only slightly tightened (-0.03em at most), so words stay apart.

## Parts

- **Heading:** a short line with a dash, then a title that ends on an italic word (« Mes *annonces.* »).
- **Hero:** the arched field photo with its stamp, caption and product count.
- **Cards:** white, thin pale border, rounded. Numbers on the dashboards sit in the same cards.
- **Forms:** large heading on the left, white card on the right.
- **Icons:** Phosphor duotone from `icons.svg`, through `icon()`. No emoji, because they look different on every phone.
- **Harvest drawings:** one per category in `recoltes/`, shown when a listing has no photo.
- **Phones:** the sidebar becomes a tab bar with four links and a menu; tables become cards.

## Photo

`champ.webp` is a stock photo from Unsplash (photo-1500382017468-9049fed747ef). It does not show Nord-Kivu; replace it with a local photo when there is one.
