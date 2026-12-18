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
include images cleared for public display. These are fallback assets. When a vendor uploads photos, the uploaded
gallery takes precedence. Removing the last upload restores the fallback.

Category, store and wishlist cards load the cover. The product page also
shows selectable thumbnails when multiple images are available. Products
without matching files retain the decorative print.

## Seller photo management

Verified owners and managers can open a product under `/vendor/products`
and upload one JPEG, PNG or WebP at a time. A pending store can edit
drafts only. Blocked products cannot be edited. Use up to six photos per
product, each at most 2 MiB, 8 million pixels and 6,000 pixels on either
side. The first upload is the cover. Removing it promotes the next photo.

Apply the additive `product_images` migration before serving this code.
Enable PHP GD with JPEG, PNG and WebP support. Keep the private directory
`storage/app/product-images` writable and persistent across releases and
back it up with the database. The server stores only re-encoded WebPs up
to 1,600 pixels on the longest side. Public requests check sellability.
Vendor previews require a verified session with access to that product.
