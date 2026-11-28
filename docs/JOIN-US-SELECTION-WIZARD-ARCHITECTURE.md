# Join Us Selection Wizard - Architecture Note

## Premium presentation layer (V2.0)

The wizard keeps the existing server contract and wraps its three steps in a
stable 800px dialog. A compact header and a single shared footer sit outside the
only scrollable region (`.c2eu-wizard-body`), so navigation and dialog controls
remain available on short viewports. The footer owns the shared Back, Continue,
Checkout, and non-interactive progress components.

All tokens are scoped to `.c2eu-wizard-dialog`. Work countries and taxonomy
categories share one selectable-chip component; wizard buttons do not reuse the
pricing-card `.c2eu-join-button` class. The review step builds summary chips
with DOM creation and `textContent`, while price and duration remain trusted
server-rendered values. No field, nonce, endpoint, order metadata, ledger
schema, or authorization rule changes in V2.0.

## Entry and submission

The existing package cards, shortcodes, product mapping, pricing, and Join-state
guards remain owned by `Click2EU_Membership_Phase_One`. Each eligible Join form
will render a package-specific button that opens an accessible three-step dialog.
The dialog posts the selected package, work-country codes, taxonomy term IDs,
Candidate-country code, renewal ID (when applicable), and the existing package-
scoped nonce back to the existing `process_join()` endpoint. JavaScript manages
navigation, counts, search, focus, and duplicate-click prevention only; the
server derives every trusted label, product, duration, and price again.

## Validated purchase context

A new plugin service centralizes the exact allowed work-country map, WooCommerce
Candidate-country lookup, taxonomy validation, normalized category sets, and
snapshot helpers. `process_join()` validates all arrays, rejects malformed or
oversized input, requires at least one work country, requires one to three real
`job_listing_category` terms, and validates residence against WooCommerce's
allowed countries before adding exactly one mapped membership product.

The cart retains legacy `click2eu_category_id` / `click2eu_category_name` for
compatibility and adds normalized category arrays, work-country arrays, and the
Candidate-country snapshot. The selected residence is applied only to the
current WooCommerce customer/checkout billing-country default; no store, tax,
currency, shipping, gateway, or global country option is changed.

## Membership ledger and migration

The existing membership table gains `category_term_ids longtext` and
`category_labels longtext`. Each contains a JSON array derived from validated
server-side terms. The existing scalar `category_term_id` and `category_label`
remain the first/primary category so historical queries and integrations remain
valid. Schema version increments from `3.0.0` to `3.1.0`; `dbDelta()` adds the
columns in place. Existing rows need no destructive backfill: readers treat a
missing/empty/invalid array as the legacy scalar one-element set.

A relationship table is unnecessary because the set is capped at three,
membership rows are immutable purchase snapshots, and authorization begins from
the already-selected effective membership rather than querying membership rows
by arbitrary category membership.

## Authorization

`Click2EU_Category_Access` obtains the normalized category set from the effective
membership. Job authorization succeeds only when a job has at least one selected
category. Resume-category authorization unions only the configured mappings for
the selected job categories. Legacy memberships continue to authorize exactly
their scalar category; no selection grants access to unselected categories.

## Classic Checkout, Blocks, and HPOS

The existing Classic line-item/order hooks and Store API order hooks remain.
Both paths call the same snapshot writer and use WooCommerce CRUD exclusively.
Order metadata stores `_click2eu_work_country_codes`, labels,
`_click2eu_job_category_ids`, labels, `_click2eu_candidate_country`, label, and
`_click2eu_package_key`, while retaining legacy scalar metadata. Equivalent
validated snapshots are stored on the membership line item. No direct order
post-meta SQL is introduced, so HPOS remains supported.

## Renewal and upgrade compatibility

Renewals must use the identical normalized category set and package. The wizard
prefills the source membership set and server validation rejects a changed set.
Legacy rows compare as one-element sets. Upgrades keep their existing eligible
target rules and copy the complete source category set plus original country
snapshots into the upgrade cart/order. Activation validates deterministic sorted
set equality instead of only the primary scalar. Existing conflict, ownership,
payment, duration, scheduling, expiration, reversal, notification, and one-item
rules remain unchanged.
