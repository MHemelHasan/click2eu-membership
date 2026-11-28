# Click2EU — Join Us 3-Step Candidate Selection Wizard

**Project:** Click2EU
**Plugin:** `click2eu-membership`
**Implementation branch:** `staging`
**Baseline:** Latest verified `staging` implementation after Employer Verification & Resume work
**Implementation agent:** Codex
**Scope:** Replace the current Join Us package/category selection interaction with a three-step wizard before WooCommerce Checkout.

---

## 1. Objective

Redesign the Candidate's Join Us purchase-entry process.

Currently:

1. Candidate clicks a membership package's Join button.
2. A job-category dropdown appears.
3. Candidate selects one category.
4. Candidate clicks Join.
5. The plugin adds the selected membership product to the WooCommerce cart and redirects to Checkout.

New flow:

1. Candidate clicks a package's Join button.
2. A three-step wizard opens.
3. Step 1: Select one or more countries where the Candidate wants to work.
4. Step 2: Select up to three job categories.
5. Step 3: Select the Candidate's current country of residence and review the selected package and price.
6. Candidate clicks Continue / Buy.
7. The existing WooCommerce Checkout opens with the selected membership product and all selection data preserved.
8. Candidate registration, payment, manual payment verification and membership activation continue through the existing process.

The wizard must fit the existing Click2EU visual design and use the supplied EuroVisa screenshots as interaction/layout references, not as assets to copy.

## 2. Non-negotiable existing behavior

The following behavior must not be changed by this project:

- Homepage package cards and their existing design.
- Basic, Pro, Premium and Elite package definitions.
- Existing product IDs, prices, currencies and durations.
- Existing Join Us page and Elementor placement.
- Existing login and registration flow.
- Candidate registration during WooCommerce Checkout.
- Existing Candidate role assignment.
- Existing WooCommerce Checkout and account creation behavior.
- Existing payment methods and manual payment verification.
- Order status handling and membership activation.
- Membership expiration and renewal lifecycle.
- Notification system.
- WooCommerce HPOS compatibility.
- Existing logged-in Candidate behavior.
- Existing active/pending/already-purchased membership notices and management links.
- Existing Employer and Administrator behavior.

In particular, do not change the current logic that detects an active membership, unresolved order, pending payment or existing membership state and displays the appropriate management/message state instead of starting an invalid new purchase.

Do not introduce a new checkout implementation or bypass WooCommerce.

## 3. Wizard interaction and design

Implement one accessible, responsive, three-step wizard.

The wizard should:

- Open when the Candidate clicks Join on a package card.
- Retain the package selected by that specific button.
- Display the selected package consistently through all steps.
- Use a step indicator (1 of 3, 2 of 3, 3 of 3).
- Provide Continue and Back navigation.
- Preserve selections when navigating backward and forward.
- Validate each step before allowing Continue.
- Prevent duplicate submissions.
- Work on desktop, tablet and mobile.
- Follow the existing Click2EU membership design system, typography, spacing, colors, borders, buttons and responsive behavior.
- Use accessible labels, keyboard interaction, focus handling and clear validation messages.
- Avoid relying on client-side values for security-sensitive decisions.

Do not copy the EuroVisa logo. Use Click2EU branding or the existing visual style without adding a new logo requirement.

### Step 1 — Countries where the Candidate wants to work

**Suggested heading:** Build Your Route to Europe

**Suggested supporting text:** Where do you want to work?

Replace the current category dropdown interaction with a country-selection interface.

Countries must be displayed as selectable chips/buttons, similar to the first reference screenshot.

Allow multiple selections with no artificial maximum. The Candidate may select one, several or all available countries.

Initial country list, based on the supplied reference screenshot:

1. Germany
2. Netherlands
3. Austria
4. Belgium
5. Ireland
6. Sweden
7. Norway
8. Denmark
9. France
10. Spain
11. Italy
12. Portugal
13. Poland
14. Czechia
15. Slovenia
16. Croatia
17. Serbia
18. North Macedonia
19. Montenegro
20. Kosovo
21. Albania
22. United Arab Emirates
23. Qatar
24. Canada

**Australia must not be included.**

The list should be maintained centrally in the plugin, not duplicated in multiple frontend scripts or templates.

Requirements:

- Each country has a stable internal code/value and a display label.
- Country selection is multi-select.
- Selected chips have a clearly distinguishable selected state.
- Show the number of selected countries.
- Allow deselection.
- Do not impose a maximum selection count.
- Require at least one selected country before continuing.
- Preserve all selected countries in subsequent steps.
- Do not invent or display live job vacancy counts. The reference screenshot's vacancy counts are illustrative only; no job-count calculation is required in this implementation.

The country data must be validated server-side against the plugin's allowed-country list.

### Step 2 — Job Categories

**Suggested heading:** What type of work do you do?

Use the existing WordPress taxonomy:

`job_listing_category`

Do not create a separate category taxonomy or duplicate category records.

Replace the current single-select dropdown with a responsive list/grid of selectable category chips/buttons, similar to the second reference screenshot.

Requirements:

- Load categories dynamically from `job_listing_category`.
- Display the actual category names configured in WordPress.
- Allow multiple selections.
- Maximum selection: **3 categories**.
- Minimum selection: **1 category**.
- Clearly distinguish selected and unselected categories.
- Show the selected count, e.g. `2 selected`.
- Disable or prevent further selection after three categories have been selected.
- Allow deselection so another category can be selected.
- Provide a category search field if the category list is long.
- Preserve selected categories when navigating backward and forward.
- Validate every submitted term ID server-side and confirm it belongs to `job_listing_category`.
- Do not hardcode category names from the screenshot.

The UI may use category icons where appropriate, but icons must not replace the real WordPress category labels.

### Step 3 — Candidate's country and purchase overview

**Suggested heading:** Where are you coming from?

**Supporting text:** The country you live in now.

Display a country selector for the Candidate's current country of residence.

The main expected audience includes:

- Bangladesh
- India
- Nepal
- Bhutan
- Pakistan

Do not restrict the implementation to these five countries without checking the existing WooCommerce store country configuration. Use the appropriate WooCommerce country data as the source of valid country codes and labels, ensuring the main expected countries are available when permitted by the store's configuration.

This selection represents the Candidate's current country of residence, not the countries where they want to work.

Display a purchase summary containing:

- Selected package name.
- Actual current WooCommerce product price.
- Currency and applicable price formatting.
- Selected work countries.
- Selected job categories.
- Selected country of residence.

Example:

- Package: Basic
- Price: actual Basic product price
- Work countries: Germany, France, Portugal
- Job categories: Healthcare, Manufacturing, Metalwork
- Your country: Bangladesh

The package price must always be retrieved from the actual WooCommerce product. Never hardcode a price in JavaScript or HTML.

The final button should clearly indicate that the Candidate is continuing to checkout, e.g. **Continue to Checkout** or **Buy & Continue**.

On submission, validate all data again on the server before adding the product to the cart.

## 4. Existing package selection and product mapping

The current package product mapping is:

| Package | Product ID |
| ------- | ---------: |
| Basic   |      11868 |
| Pro     |      11869 |
| Premium |      11870 |
| Elite   |      11871 |

The current package durations are:

| Package | Duration |
| ------- | -------: |
| Basic   |  30 days |
| Pro     |  90 days |
| Premium | 180 days |
| Elite   | 365 days |

These values are reference information from the current plugin. Do not change them.

Use the existing `Click2EU_Config` and product mapping rather than introducing a second package configuration.

The package selected from the Elementor/package card must be validated against the server-side package/product mapping.

A Candidate must not be able to change a Basic selection into Elite by modifying a hidden field or browser request.

## 5. Order and cart data architecture

This is a critical part of the implementation.

All selections must survive:

- Wizard navigation.
- Redirect to Checkout.
- Checkout account registration.
- Existing-user login during Checkout.
- Classic Checkout.
- HPOS order persistence.
- Order status changes and membership activation.

The selected data belongs to the WooCommerce order and its membership purchase context.

### 5.1 Required order data

Persist these values using WooCommerce CRUD APIs.

Suggested order metadata:

| Meta key                            | Value                                  |
| ----------------------------------- | -------------------------------------- |
| `_click2eu_work_country_codes`      | Array of selected work-country codes   |
| `_click2eu_work_country_labels`     | Array of selected work-country labels  |
| `_click2eu_job_category_ids`        | Array of selected category term IDs    |
| `_click2eu_job_category_labels`     | Array of selected category labels      |
| `_click2eu_candidate_country`       | Candidate's country-of-residence code  |
| `_click2eu_candidate_country_label` | Candidate's country-of-residence label |
| `_click2eu_package_key`             | Validated package key                  |

The exact metadata representation must be compatible with WooCommerce CRUD and HPOS. Do not write directly to `wp_posts` or `wp_postmeta` for order data.

### 5.2 Order-item metadata

Store the selected package and selection snapshot on the membership line item as appropriate.

The order item must contain enough validated information to identify:

- Package.
- Selected work countries.
- Selected categories.
- Candidate country.

This snapshot must remain available even if category names or country display labels change later.

Do not trust frontend labels. Derive category labels and package information from validated server-side records.

### 5.3 Cart persistence

The existing cart currently carries:

- `click2eu_package`
- `click2eu_category_id`
- `click2eu_category_name`
- Renewal-related metadata.

Replace the single-category purchase context with a validated multi-category context while preserving legacy keys wherever needed for backward compatibility.

Add corresponding multi-category and country data to the cart item.

The selected data must survive the WooCommerce checkout registration/login process.

Do not place sensitive or trusted purchase data only in JavaScript state or query-string parameters.

### 5.4 Candidate profile

Do not add Candidate user-meta fields for these selections in this implementation.

The order is the source of truth for the purchase snapshot.

Keep the data structure suitable for future Candidate profile display without implementing that feature now.

## 6. Membership category compatibility — critical architecture change

The existing membership ledger stores one:

- `category_term_id`
- `category_label`

The new flow allows up to three categories.

Simply saving three category IDs on the WooCommerce order is not sufficient. Membership authorization must recognize all selected categories.

Before implementation, audit all usages of:

- `category_term_id`
- `category_label`
- `create_pending()`
- `activate_membership()`
- `Click2EU_Category_Access`
- `Click2EU_Route_Policy`
- `Click2EU_Upgrades`
- Renewal validation
- Membership dashboard
- Admin membership listing
- Category restriction messages

Choose a backward-compatible storage strategy.

Recommended direction:

- Preserve the existing scalar `category_term_id` and `category_label` as the primary/legacy category for compatibility.
- Add a structured multi-category field to the membership ledger, such as `category_term_ids` and `category_labels`, with an appropriate schema migration.
- Keep existing records valid: if no multi-category data exists, interpret the legacy scalar category as a one-element selection.
- Use a normalized, validated representation. Do not store arbitrary user-supplied JSON without validation.
- Update category authorization to recognize all categories in the active membership.
- Ensure all existing membership queries and restrictions continue to work for legacy records.

The exact schema design must be justified before coding. A separate relationship table may be considered if it is safer than a JSON/text column, but do not introduce unnecessary tables.

### Membership access behavior

A Candidate with an Active membership should receive the category access granted by all selected categories.

For example, if the Candidate selected Healthcare, Manufacturing and Metalwork, the membership must authorize all three categories according to the existing category authorization rules.

Do not accidentally grant access to every job category.

Do not let a user modify order/cart metadata to grant themselves extra categories.

## 7. Renewal and upgrade compatibility

The existing plugin has strict renewal and upgrade rules.

Preserve:

- Active membership checks.
- Existing pending/scheduled order restrictions.
- Renewal ownership validation.
- Product/package validation.
- Existing upgrade eligibility.
- Renewal order relationships.
- Activation conflict handling.
- Expiration scheduling.
- Payment reversal behavior.

The current renewal logic compares one category ID. Audit this carefully before introducing multi-category support.

For existing memberships without multi-category metadata, use their legacy single category.

For new memberships, preserve the selected category set throughout the purchase lifecycle.

Renewal/upgrade behavior must not silently become more permissive. If category-set comparison needs to change, use a deterministic comparison of validated category IDs and document the chosen rule.

Do not redesign the renewal/upgrade user experience as part of this task.

## 8. Checkout country behavior

The Step 3 country is the Candidate's country of residence.

Pass it into Checkout and prefill WooCommerce billing country using the selected country code, subject to WooCommerce's supported-country rules.

The selected country must also be stored separately as `_click2eu_candidate_country` so the original wizard selection remains available in the order.

Do not confuse:

- Work countries selected in Step 1.
- Candidate's country of residence selected in Step 3.
- Any other billing address fields.

Do not silently change shipping, tax, currency, payment method or store-wide WooCommerce country settings.

Check the site's existing tax and billing-country configuration before implementing the prefill behavior. Any tax calculation impact must be documented and tested.

The Candidate should still be able to complete the existing Checkout registration/login process.

## 9. Admin membership view

The existing admin page is:

`WP Admin → Click2EU Memberships`

Currently it displays:

- Candidate.
- Package / Category.
- Category Authorization.
- Order.
- Status.
- Activation and expiration dates.
- Renewal information.
- Review status.

Extend the existing membership row to show:

- Package.
- All selected job categories.
- All selected work countries.
- Candidate's country of residence.
- Existing membership status and order information.

The data must be retrieved from the correct WooCommerce order/membership records.

For legacy orders, show the available legacy category and a clear placeholder for missing country data. Do not fabricate historical selections.

Preserve existing admin capability checks, escaping, pagination/filtering behavior and HPOS-compatible order retrieval.

Do not create a separate admin membership page.

## 10. Existing checkout and payment process

After the wizard is completed:

- Add exactly one valid membership product to the cart.
- Preserve the existing product quantity rule.
- Preserve the existing clean Checkout URL.
- Preserve current checkout registration requirement.
- Preserve Candidate role assignment for new checkout registrations.
- Preserve existing Candidate login behavior.
- Preserve current payment gateway behavior.
- Preserve manual payment verification.
- Preserve order status transitions.
- Preserve membership activation and expiration.

The wizard must not create a membership record before a valid WooCommerce order exists.

The membership should continue to be created through the existing order-processing path.

Do not create a parallel payment or membership activation handler.

## 11. Existing Join Us state handling

The current Join Us implementation includes special states for:

- Active membership.
- Pending membership.
- On-hold order.
- Expired membership.
- Existing unresolved order.
- Renewal flow.

Preserve these behaviors.

The new wizard should not bypass or override existing state detection.

For example, a Candidate who already has an active membership must continue to receive the existing management/renewal behavior rather than being allowed to create a conflicting initial purchase.

Do not remove or weaken existing order/cart validation in `Click2EU_Orders`.

## 12. Current implementation files to inspect

The current `staging` source includes:

- `click2eu-membership.php`
- `includes/class-click2eu-config.php`
- `includes/class-click2eu-memberships.php`
- `includes/class-click2eu-orders.php`
- `includes/class-click2eu-admin.php`
- `includes/class-click2eu-upgrades.php`
- `includes/class-click2eu-category-access.php`
- `includes/class-click2eu-payment-notice.php`
- `includes/class-click2eu-dashboard.php`
- `assets/membership.css`

The current Join Us wizard entry points are in the `Click2EU_Membership_Phase_One` class in `click2eu-membership.php`, including:

- `join_shortcode()`
- `join_form()`
- `process_join()`
- `cart_item_data()`
- `classic_order_item_meta()`
- `classic_order_meta()`
- `block_order_meta()`

The current checkout and order processing integration is in:

`includes/class-click2eu-orders.php`

The current membership ledger is in:

`includes/class-click2eu-memberships.php`

The existing admin membership list is in:

`includes/class-click2eu-admin.php`

These are starting points, not permission to rewrite entire classes. Inspect actual current code and make the smallest coherent changes.

## 13. Security and validation requirements

All submitted wizard data must be validated server-side.

Requirements:

- Nonce protection.
- Sanitize all input.
- Validate package key against configured products.
- Validate all country codes against the allowed list.
- Validate candidate country against supported WooCommerce countries.
- Validate category IDs against `job_listing_category`.
- Enforce minimum one and maximum three categories on the server.
- Enforce at least one work country.
- Reject duplicate/invalid IDs.
- Reject malformed arrays and oversized payloads.
- Derive all display labels server-side.
- Never trust posted prices or product IDs.
- Never trust client-supplied package labels.
- Prevent duplicate wizard submissions and duplicate cart items.
- Preserve existing one-membership-product-per-order rule.
- Use safe redirects.
- Avoid exposing internal errors or database details to the frontend.

## 14. UI/UX acceptance criteria

### Step 1

- [ ] Heading and supporting text are visible.
- [ ] Country chips are responsive.
- [ ] Multiple countries can be selected.
- [ ] Selected/unselected states are clear.
- [ ] Selected count updates correctly.
- [ ] Australia is absent.
- [ ] At least one country is required.
- [ ] Back/Continue preserves selections.

### Step 2

- [ ] Categories load from the real taxonomy.
- [ ] Categories appear as selectable chips/buttons.
- [ ] Multiple selection works.
- [ ] Maximum three is enforced.
- [ ] Minimum one is enforced.
- [ ] Selected count updates correctly.
- [ ] Search works if implemented.
- [ ] Back navigation preserves work-country selections.

### Step 3

- [ ] Candidate country selector works.
- [ ] Bangladesh, India, Nepal, Bhutan and Pakistan are available when supported by WooCommerce.
- [ ] Selected package is correct.
- [ ] Price is read from the real product.
- [ ] Selected work countries are summarized.
- [ ] Selected categories are summarized.
- [ ] Candidate country is summarized.
- [ ] Back navigation preserves all selections.
- [ ] Continue submits only once.

### Checkout

- [ ] Correct product is added.
- [ ] Correct package is retained.
- [ ] Checkout opens using the existing WooCommerce flow.
- [ ] Registration works for a new Candidate.
- [ ] Existing Candidate can log in and continue.
- [ ] Employer cannot purchase Candidate membership.
- [ ] All selection metadata survives Checkout.
- [ ] Billing country is correctly prefilled.
- [ ] No duplicate membership item is created.
- [ ] Existing payment verification and activation work.

### Admin

- [ ] Admin membership row displays all selected categories.
- [ ] Admin membership row displays all selected work countries.
- [ ] Admin membership row displays Candidate country.
- [ ] Existing package/order/status fields remain correct.
- [ ] Legacy records render safely.

## 15. Automated regression tests

Add meaningful tests for:

1. Each package maps to its correct existing product.
2. Invalid package values are rejected.
3. Multiple work countries are accepted.
4. Invalid work-country codes are rejected.
5. Australia is not accepted.
6. One category is accepted.
7. Three categories are accepted.
8. Four categories are rejected.
9. Duplicate category IDs are rejected or normalized safely.
10. Invalid taxonomy term IDs are rejected.
11. Candidate country validation works.
12. Package price is derived server-side.
13. Cart contains exactly one membership product.
14. All selected data survives cart-to-order processing.
15. Classic Checkout order metadata works.
16. Checkout Block/Store API metadata hooks remain supported where applicable.
17. HPOS CRUD persistence works.
18. Membership ledger stores all selected categories.
19. Legacy single-category membership still works.
20. Category authorization grants only selected categories.
21. Renewal and upgrade restrictions remain valid.
22. Admin membership listing displays all selection data.
23. Existing active/pending/unresolved order states remain unchanged.
24. New Candidate registration still assigns the Candidate role.
25. Existing Candidate login during Checkout still works.
26. Employer purchase attempts are blocked.
27. Payment verification and membership activation remain unchanged.
28. Duplicate submissions do not create duplicate orders or memberships.

Do not modify tests merely to make them pass. Test real behavior and meaningful failure cases.

## 16. Git and implementation discipline

- Work only on `staging`.
- Verify current branch, HEAD, origin/staging and working tree before editing.
- Preserve all existing local changes.
- Do not use stale `develop`.
- Do not modify `master`.
- Do not merge or force-push.
- Do not modify WordPress core, Cariera parent theme, child theme or vendor plugins.
- Implement plugin-only changes.
- Do not bypass Cariera license validation.
- Do not change unrelated membership lifecycle behavior.
- Keep changes focused and reviewable.

Before implementation, produce a short architecture note identifying:

1. How the wizard will be launched from the existing package Join buttons.
2. How wizard selections will reach the existing `process_join()` path.
3. How multiple categories will be represented in the membership ledger.
4. How existing category authorization will recognize all selected categories.
5. How order metadata will be written for Classic Checkout and Checkout Block.
6. How existing renewal/upgrade compatibility will be preserved.

Then implement the approved plan.

## 17. Documentation

Create:

`docs/JOIN-US-SELECTION-WIZARD-PLAN.md`

This file is the implementation source of truth.

After implementation, update:

- `docs/IMPLEMENTATION-STATE.md`
- `docs/AGENT-HANDOFF.md`
- `docs/IMPLEMENTATION-LOG.md` (append; do not erase previous history)
- `docs/TEST-REPORT.md`

Record:

- Architecture decisions.
- Schema changes and migration behavior.
- New metadata keys.
- Files changed.
- Test results.
- Regression results.
- Remaining browser/live acceptance requirements.
- Exact next action.

## 18. Completion and release gate

Implementation is not complete merely because the wizard UI renders.

The task is complete only when:

- All three wizard steps work.
- Validated data reaches the cart and WooCommerce order.
- Multi-category membership access works.
- Admin can inspect all selected values.
- Existing checkout registration works.
- Existing payment verification and activation remain unchanged.
- Renewal/upgrade and legacy membership regression tests pass.
- Automated tests and PHP lint pass.
- The final diff has been reviewed.
- Changes are committed and pushed to `staging`.
- Working tree is clean.
- `master` remains untouched.

Live visual and payment acceptance must be reported separately from automated test results.

**Do not deploy to production or merge to `master` without explicit owner approval.**
