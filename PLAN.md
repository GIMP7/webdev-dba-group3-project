# Halukay – Project Plan

Deadline: 15 Dec 2026, 11:59 PM (COMP 016 Web Dev + COMP 018 DBA, Group 3)
Deliverables: zipped htdocs/Halukay + exported .sql, and a technical report PDF.
Last updated: 19 Nov 2026 (steps 5-11 implemented; frontend restyled black and white; profile page added; manual runtime verification pending)

## To resume in a new chat
Open the "WebDev + DBA Project" in Claude Desktop (so the `halukay` folder server connects),
then say: "Read PLAN.md in the halukay folder and continue from the first unchecked step."

## Decisions made
- Multi-seller marketplace (Lazada/Shopee style), one order per seller at checkout.
- All 13 tables from the proposal, including Offer and Counter_Offer (bargaining).
- Discounts kept: automatic markdown for old listings when the seller opts in
  (product.auto_markdown). 30+ days = 10% off, 60+ days = 20% off, computed in view v_product_pricing.
- Departments: Women, Men, Kids, Unisex. Listings show size, condition and color (one item per listing, no pickers).
- Money is decimal(10,2). Images are uploaded to uploads/ and the path is stored in product_image.img_url.
- Design: black and white, Inter, no accent colour and no taglines. Inspired by Uniqlo PH, not copied.
- Frontend (19 Nov): one stylesheet, assets/css/style.css, with spacing, type and colour tokens at the top; the old per-area CSS files (admin, auth, cart, catalog, checkout, home, offers, orders, reviews, seller) are no longer loaded and can be deleted. Header is logo, search and account links, then one browse row (departments, categories). Photos keep alt text (the product name). Pages include offer.php (make an offer), review.php (review a delivered order) and profile.php (edit name and contact, change password, manage saved delivery addresses; the header name links to it). The legacy offer_action.php and review_action.php routes redirect to their new pages. Cart script lives in assets/js/cart.js.
- Plain CSS now; Bootstrap can be added if wanted for the report.
- Rules for all code: PDO prepared statements only, every output through e(), passwords with
  password_hash/password_verify, role checks on every protected page, session_regenerate_id on login.
- SQL style: lowercase keywords and identifiers, short aliases without "as".
- Forms: every POST form has csrf_field() and its handler checks csrf_valid(). Logout is POST-only. Registration allows only Buyer or Seller (Admin is seeded, never self-registered). Password limit 8-72 chars (bcrypt cuts off at 72 bytes). Login shows one generic error for wrong email or password.

## Status
- [x] Proposal, ERD and data dictionary (submitted)
- [x] Frontend home page draft, ported to PHP (index.php, includes/, assets/css/style.css)
- [x] Schema file written: database/halukay.sql (NOT yet imported or tested)
- [x] Import halukay.sql in phpMyAdmin (17 Nov: "successfully finished, 20 queries executed"; seed rows inserted: 7 categories, 4 users, 1 address, 8 products). Two harmless #1046 "No database selected" lines showed on the first statements; ignore unless tables are missing. Quick sidebar check of 13 tables + view still worth doing.

## Build order
1. [x] config/db.php (PDO connection) + includes/init.php (session start, helpers). Tested 17 Nov via test_db.php: 13 tables, 1 view, 4 users, markdown prices correct. Temporary test_db.php removed 18 Nov.
2. [x] Auth: register.php, login.php, logout.php; header shows Log in / account / Log out by session. Confirmed 17 Nov: registered a new buyer (user_id 5, hash stored) and logged in. Not yet confirmed by user: Log out button, bad-input messages, seed-account login. Files: register.php, login.php, logout.php (POST + CSRF), header.php loads init.php and shows Log in/Sign up or name + Log out; init.php has post_str(), csrf_token(), csrf_field(), csrf_valid(); style.css has form styles.
3. [x] Home page reads real products (New arrivals, Price drops) using v_product_pricing (implemented and confirmed locally 18 Nov)
4. [x] Catalog: catalog.php with department tabs, category, size, color, search; product.php detail page (implemented 18 Nov; runtime verification pending)
5. [x] Seller: shop dashboard, product create/edit/delete with image upload, mark offers and markdown (implemented 18 Nov; runtime verification pending)
6. [x] Cart and wishlist (add/remove), plus Fetch API add-to-cart (implemented 18 Nov; runtime verification pending)
7. [x] Checkout: address, one order per seller, payment row (COD/Manual), in a database transaction; item set to Sold (implemented 18 Nov; runtime verification pending)
8. [x] Orders: buyer order history, seller order management (Pending > Packed > Shipped > Delivered) (implemented 18 Nov; runtime verification pending)
9. [x] Offers: buyer offer, seller accept/reject/counter, accepted price flows into order_item.final_price (implemented 18 Nov; runtime verification pending)
10. [x] Reviews: buyer reviews a delivered order (implemented 18 Nov; runtime verification pending)
11. [x] Admin: manage users, listings, categories (implemented 18 Nov; runtime verification pending)
12. [ ] Security and QA pass: test each page as buyer/seller/admin/logged-out, try bad input, check escaping (implementation review remains; live role and edge-case checks pending)
13. [ ] Export final .sql from phpMyAdmin, zip htdocs/Halukay

## Suggested schedule
- 18-19 Nov: steps 1-3
- 20-23 Nov: steps 4-5
- 24-27 Nov: steps 6-8
- 28 Nov-1 Dec: step 9
- 2-4 Dec: steps 10-11
- 5-7 Dec: Fetch API polish, remaining pages
- 8-11 Dec: step 12, step 13
- 12-14 Dec: report PDF, final zip, submit (buffer day on the 14th)
Write report sections as each step finishes, not at the end.

## If time runs short, cut in this order
1. Admin screens down to user list and listing removal only
2. Counter-offers (keep plain offers accept/reject)
3. Reviews
Do not cut: auth, product CRUD, catalog, cart, checkout, orders, one working Fetch API feature.

## Technical report outline (map to semester modules)
1. Overview and objectives (from the proposal)
2. Architecture: XAMPP, folder structure, request flow, includes (header/footer/card)
3. Database design: ERD, data dictionary, constraints, view, transactions (COMP 018 lessons 1-8)
4. Frontend: HTML5 semantics, CSS, responsive layout, JavaScript DOM and Fetch API (Web Dev lessons 2-6)
5. Backend: PHP, MySQL connection, CRUD walk-through (lessons 7-8)
6. State management: PHP sessions, login/logout, role-based access
7. Security: prepared statements, output escaping, password hashing, upload checks
8. Testing and screenshots
9. Limitations and future work

## Seed accounts (database/halukay.sql)
admin@halukay.test / Admin123!, seller@halukay.test / Seller123!, shopb@halukay.test / Seller123!, buyer@halukay.test / Buyer123!
Change or remove before any real use.
