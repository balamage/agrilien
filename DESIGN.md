# Design

The look of the whole app. One stylesheet, `public/assets/css/site.css`; shared layout in `templates/header.php` and `footer.php`.

## Idea

The hills of Nord-Kivu at first light, painted flat in layers of green. On the landing page a loaded chukudu brings the harvest to town, and its price signs are real listings. Inside the app the same greens stay quiet and the work comes first.

## Colour

| Name | Value | Use |
|---|---|---|
| Forest | `#0d3b26` | Headings, sidebar, statistics, footer |
| Green | `#17703f` | Main buttons, icons, links |
| Tender | `#bfe0b2` | Confirmed states, avatars, pictures |
| Mist | `#e9f5df` | Hero sky, selected rows, notes |
| Maize | `#f4b92f` | Price signs and unread counts only |
| Ink | `#12281c` | Text and field borders |
| Wood | `#c98a4b`, `#8a5529` | The chukudu, sign frames |

Red (`#9b2f17` on `#fbe3dc`) is only for errors, refusals and deleting. No gradients between hues, no glow, no drop shadows.

## Type

Familjen Grotesk for everything, self-hosted, weights 400 to 700. Sentence case everywhere.

## Parts

- **Price sign:** name, price and unit on a painted board. Always show the unit.
- **Harvest drawings:** one per category in `recoltes/`, shown when a listing has no photo.
- **Icons:** Phosphor duotone from `icons.svg`, through `icon()`. No emoji.
- **Buttons:** green for the main action, white with a pale border for the others, red text to delete.
- **Badges:** the state of an order or listing, always with a word.
- **Phones:** sidebar becomes a tab bar with four links and a menu; tables become cards.

## Motion

On the landing page the chukudu rolls in once and its signs go up. Nothing loops, and everything stops with `prefers-reduced-motion`.

## Rules

- No invented figures, reviews or partners.
- Say plainly that payment and delivery happen between people.
- Keep the volcano calm: Nyiragongo destroyed parts of Goma in 2002 and 2021.

The drawings were made for this project as SVG code; no photo or outside artwork is used.
