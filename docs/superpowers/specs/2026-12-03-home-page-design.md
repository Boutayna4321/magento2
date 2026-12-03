# Home page redesign (Hyvä) — design

Status: approved direction (mockup v2, `.superpowers/brainstorm/…/home-b2.html`), 2026-12-03.

## Intent

The project is about to be shared in a public post with a link to the GitHub repo. The home page is
the first screen people see. It must look like the storefront of a real premium outdoor brand built
on Magento + Hyvä, show the custom modules in their natural place, and contain nothing that looks
generated or fake. Every link and button must lead somewhere that works.

## Goals

- Elegant, photography-led storefront: restrained palette, one type family, square corners.
- Recognisably Hyvä: Hyvä header, product cards, Alpine.js behaviour, Tailwind v4 build.
- Each custom module visible where a shopper would meet it: Store Pickup (utility bar, split block),
  Store Locator (header icon, split block), Loyalty (AlpineClub band), Blog (Journal), Product Labels
  (flags on product cards), FAQ and Legal pages (service row, footer), translations (language switch).
- Every interactive element works: links go to real routes, tabs switch, the store finder filters,
  the newsletter form posts to Magento's newsletter, wishlist hearts use Hyvä's wishlist action.
- A little motion: one hero load sequence, gentle reveal of sections on scroll, image zoom on hover
  of category tiles. Respect `prefers-reduced-motion`.
- Works on mobile, keyboard focus visible, WCAG AA contrast.

## Non-goals

- Redesigning category, product, cart or checkout pages.
- New module features (no loyalty tiers, no map provider).
- Real store photography or brand identity beyond the mockup.

## Anti-goals

- Any claim on the page that the code does not back (fake tiers, invented stats).
- AI-template tells: eyebrow labels, emoji, arrows in buttons, cream + terracotta, card-kit shadows.

## Approaches considered

- **A. Storefront with modules in context (chosen).** One page that reads as a real shop and shows
  the modules where a shopper meets them. Serves both recruiters and developers.
- B. Editorial storefront without modules: prettier, but the work is invisible on the page.
- C. Storefront plus a separate "about the project" page: breaks the real-shop impression.

## Design tokens

- Colours: snow `#fff`, granite `#1c2326` (text), glacier `#2f4a4e` (brand), mist `#eef1f0`
  (panels), slate `#5e6b6e` (secondary text), line `#dde2e1`, sale `#9b2c2c`.
  Hyvä tokens: primary = glacier, secondary = granite.
- Type: Archivo (variable, width axis), self-hosted woff2. Headings weight 400–500 at width 118,
  body 400 at width 100.
- Radius 2px on buttons and inputs, 0 on images.

## Page structure (top to bottom)

1. Utility bar: store pickup promise, Magento store switcher (languages).
2. Hyvä header: logo, category menu, search, store locator icon, account, mini-cart.
3. Hero: full-bleed mountain photo, headline, one sentence, buttons "Voir la collection" (catalog
   category) and "Trouver un magasin" (`/store-locator`).
4. Categories: four tiles from real categories (image, name, product count) linking to them.
5. Products: tabs New / Best sellers / On sale, each a server-rendered product list (Hyvä product
   list item), switched with Alpine.js without reload. Product labels shown as flags.
6. Store pickup split: photo + text + store finder (filters active stores from StoreLocator by city
   or postcode, client side) + list of stores with hours; "Voir tous les magasins" link.
7. AlpineClub band: photo, the real rule (1 point per €10 spent, redeemable at checkout), button to
   create an account or, when logged in, to the balance page.
8. Journal: latest three active blog posts, linking to the post pages.
9. Service row: returns (RMA page), delivery, secure payment, FAQ link.
10. Footer: newsletter form, shop / help / legal links (LegalPages), country list.

## Data and wiring decisions (builder's calls, to check)

- Home blocks are layout + templates + view models in the child theme / a small
  `AlpineCommerce_HomePage` module; no CMS content. Copy goes through `__()` with fr/de/es/it CSV.
- Blog, stores and labels are read through the existing repositories (service contracts).
- Hero and editorial photos are Unsplash (free licence), downloaded and served from the theme
  `web/images`, resized and in WebP.
- Demo content: add enough stores (StoreLocator) and blog posts for the blocks to look real,
  through a data patch in the new module so a fresh install shows the same page.
- Broken routes found while wiring (for example blog post URLs) are fixed as part of this work.

## Revision 2 (2026-12-03): brand pass

Feedback on the first build: it read as a well-dressed Magento demo, not as a brand. Causes: catalog
packshots unrelated to the mountain story, a retailer's page (tabs, ratings, add-to-cart, service row),
Hyvä commerce chrome on every card, eight sections of equal weight, and a project name as the shop name.

Decisions:
- Storefront brand **Cordée** (the roped party of climbers); the repository stays AlpineCommerce.
  "Neve" was rejected because a Luma product already carries that name.
- Five moments on the home page: full-height hero with one call to action, category tiles on models (4:5),
  one curated rail "New this winter", store pickup, journal, club band. Service row removed.
- What's New holds a fixed winter edit of jackets, fleeces and packs in a muted palette (`CurateWinterEdit`).
- Product cards everywhere: picture, name, price, colour dots (a click switches the picture), wishlist on the
  picture. Size, ratings, compare and add to cart live on the product page.
- The tabbed rail stays available as the `ShopTabs` virtual type for other pages.
