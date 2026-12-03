# Infinite Box — Handover #22 (2026-11-05 → 2026-12-03)

Session #22. Started from Handover #21. Focus: **white UI** (Phase 19), modelled on
<https://shop.rtbtechnology.com/th> (the owner's "clean and simple" example). Built as a separate
draft first ("do not edit or replace our previous work"), reviewed by the owner in the browser
pane, then approved as the major change and moved into `site/`.

## State at session start (checked)

| Check | Reality |
|---|---|
| Git | `main` 2 commits ahead of `origin/main`: `1d214db` 404 page and `32d045c` server-side SEO (`product.php`, `shop.php`, `catalog.inc.php`, `.htaccess` rewrites). Neither had a handover |
| Live site | **Those two commits were never uploaded** (checked 2026-12-03: Hostinger's own 404 page, `/shop.php` 404, live `styles.css` = the dark version). They go up with this release (step 2 below) |

## What this session did

| # | Commit | Change |
|---|---|---|
| 1 | `1de7d2e` | Draft copy `drafts/white-ui/` (no admin/PHP/sitemap, robots disallow, visit stats off, "White UI draft" tag). Theme tokens → light grey page `#f4f4f5`, white cards, dark text, IBM Plex Sans body (Space Grotesk headings kept), orange `hsl(21 100% 45%)` for actions. Two-row header: logo, **search box** (`shop.html?q=`), EN/TH, account (icon by CSS so `auth.js` can still rewrite the text), cart; row 2 **Categories ▾** (from `store_settings.product_categories`, links `shop.html?cat=`) + Shop / Custom Orders / Materials / About / FAQ / Contact. Home hero as one white banner card; compact product cards (2-line name, material tag, bold price; 2/3/4/5 columns); shop reads `?q=` and `?cat=`; product + cart in white cards |
| 2 | `1abf500` | Home slideshow **swipeable** (touch swipe / mouse drag, `touch-action: pan-y` keeps vertical scrolling) and **smaller** (square, max 440px on desktop, inset in the card; whole banner + trust strip fit one screen) |
| 3 | `103a0c2` | **Our work lightbox**: tap a photo → large view, arrows / swipe / arrow keys / Esc; photos with a `-1080.jpg` copy use it via `data-full` |
| 4 | `08eba1e`, `5f72919` | Owner's new photo **Mazda3 BN screen mount** (`Home Page Pictures/…/Mazda3 BN Screen Mount Phone Holder.png`) → `mazda3-bn-screen-mount-1080/600.jpg`: slideshow slide 2, Our work tile 3; replaced once with the owner's black-logo version |
| 5 | `b59a16e` | Our work shows **only full rows**; "Show more (n)" / "Show less" reveals the rest (follows the column count on resize; 14 photos → 12 + button on desktop/tablet, all 14 on phones) |
| 6 | `11c3242` | **White UI moved into `site/`** (draft-only bits left out). Also: server-rendered card in `catalog.inc.php` matches the new markup; Materials cards white; Admin header uses `icon-dark.png`; 12 Thai strings in `i18n/th.json`; `build-th.mjs` now rewrites `data-full` paths for `/th/`; cache `?v=23` on `styles.css`, `partials.js`, `products.js`, `i18n.js`/`i18n-th.js`, `admin.js` |

The last dark-theme commit is tagged **`dark-ui-final`** (`32d045c`) for an easy rollback.
`drafts/white-ui/` is kept as the design record but is now **superseded by `site/`**; don't deploy it.

## Tests (local, `site/` on http-server :8790)

- All 37 customer pages (20 EN + 17 TH) load with the new header/footer, grey page, no broken images, no sideways scroll at 1280px; `account.html` redirects to login when signed out (as before).
- Home: 5 product cards, 9 slides, swipe moves slides, lightbox opens tile 3 at 1080px, "Show more (2)", Categories menu links `shop.html?cat=…`, no draft tag.
- Shop: `?cat=Enclosures` selects the chip (empty-category message), `th/shop.html?q=bmw` → 1 result + ผลการค้นหา note, search box keeps the query.
- Product page + add to cart + cart totals (in the draft; same code). No checkout run (Stripe is live).
- Phone size 375px: header, menu with search, banner, cards; no sideways scroll.
- Admin: needs the owner's sign-in; static layout checked with scripts off (white, readable). **Owner to check Admin after upload.**
- **Not tested locally:** `shop.php` / `product.php` / `catalog.inc.php` (no PHP on this PC any more; the old scratchpad PHP is gone). They were tested in October; the only change now is the card markup. Hence the two-step upload.

## Deploy (owner, Hostinger File Manager → `public_html`)

Upload packages are in `deploy/` (git-ignored; rebuild from git if needed). Both use forward-slash paths: **Upload the zip → Extract → folder `.` → Overwrite on**, then delete the zip from `public_html`.

**Step 1 — `deploy/step1-white-ui.zip` (50 files: the white design).** All HTML (EN, TH, admin), `styles.css`, `partials.js`, `products.js`, `i18n-th.js`, `admin.js`, the two Mazda3 BN photos. Safe: static files only.
Check: <https://infinite-box.co/> is white with the search box; <https://infinite-box.co/th/> Thai; Admin opens and looks right. If a page still looks dark, hard-refresh (Ctrl+F5).

**Step 2 — `deploy/step2-server-pages.zip` (5 files: SEO + 404, first time live).** `.htaccess`, `404.html`, `shop.php`, `product.php`, `catalog.inc.php`.
Check right after: <https://infinite-box.co/shop.html> and a product page load normally; <https://infinite-box.co/no-such-page> shows the Infinite Box "Page not found". Claude can verify the server output (view-source has the product cards / Product data).
**If shop or product pages break:** upload `deploy/rollback/.htaccess` (the current live one, from `7390e49`) over `public_html/.htaccess`. Without the new rewrite rules the plain `shop.html` / `product.html` are served again (they work without PHP), and missing pages fall back to Hostinger's 404.

## Open items

1. Owner uploads step 1 + step 2, then Claude verifies live (and resubmits the sitemap / IndexNow if wanted).
2. Owner proofreads the new Thai strings: ค้นหาสินค้า, ค้นหา, หมวดหมู่สินค้า, ผลการค้นหา “…”, ล้างการค้นหา, ไม่พบสินค้าที่ตรงกับคำค้นหา, ปิด, ดูเพิ่มเติม, ย่อลง, and the two Mazda3 BN photo descriptions.
3. Four Our work photos only exist at 600px (BMW E90 insert ×2, cup holder tray, W201 cup holder) and look soft when enlarged — send the originals for 1080px copies.
4. `push main` when the owner says so (local `main` is ahead; tag `dark-ui-final` is local only).
5. Carried over: owner proofreads `i18n/th.json`; Rich Results Test; email spam re-check; orphan Storage image; FTP credentials for `deploy.sh`.

## Next session (#23) options

1. Verify the live upload (+ Rich Results Test on a product page now that `product.php` is live).
2. Restyle the remaining inner pages (About, Custom order, FAQ, Contact, Account, Order) into white cards like Shop/Product.
3. Services pages in both languages (รับปริ้น 3D, รับออกแบบชิ้นงาน, reverse engineering).
4. Admin: mark orders shipped + "your order shipped" email with tracking number.
