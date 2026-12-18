# Nexo storefront identity

The storefront introduces independent shops through the objects they sell.
The English headline “Small shops. Big finds.” pairs a short introduction
with a more expressive second line. Malay and Arabic use their own phrasing.

## Mark

Use the [wordmark](../../resources/js/storefront/components/NexoWordmark.vue)
in the storefront header. Keep the lettering left-to-right in every language.
The eight-spoke spark doubles as the [favicon](../../public/nexo.svg).
Leave at least one spark's width clear around the mark.

## Colour and type

| Role | Colour | Use |
| --- | --- | --- |
| Cobalt | `#233fcc` | Wordmark, primary actions and highlighted text |
| Deep cobalt | `#172c9b` | Hover state of filled buttons |
| Butter | `#fde19b` | Photographic backdrop |
| Ink | `#1c1b19` | Headings and body text |
| Paper | `#fcfcfa` | Page background |

Use the [semantic tokens](../../resources/css/tokens.css) in components.
Instrument Sans handles Latin interface copy. The editorial headline uses
Georgia with a serif fallback and italic emphasis. Arabic uses upright IBM
Plex Sans Arabic with increased line height and natural letter spacing.

## Photography and catalogue changes

The [homepage](../../resources/js/pages/Storefront/Home.vue) uses original
AI-generated still lifes for editorial illustration. Keep prices and inventory
claims out of these images. Product photography belongs to the catalogue.

The homepage reads names and URLs from the server. To illustrate another
category, add its WebP in [the homepage image folder](../../public/images/home)
and add the public slug to the photography set. Use a centred subject that
survives a wide crop. Unillustrated categories get a geometric motif.
Test new art at mobile and desktop sizes, including Arabic. The hero image
mirrors in RTL, so keep lettering and directional details out of it.

## Product photography

The six synthetic demo products use AI-generated studio views and close-ups.
Add square WebP files under `resources/images/products/<publicId>/` in display
order, starting with `01.webp` for the cover and `02.webp` for a detail.
Rebuild the frontend to publish changes. These assets are public, so only
include images cleared for public display. No vendor upload is involved.

Category, store and wishlist cards load the cover. The product page also
shows selectable thumbnails when multiple images are available. Products
without matching files retain the decorative print.
