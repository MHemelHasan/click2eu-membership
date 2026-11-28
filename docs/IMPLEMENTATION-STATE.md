# Click2EU Membership - Implementation State

## Repository

- Branch: `staging` only; `master` was not modified or merged.
- Baseline for the Join Us wizard: `ac08e9cb8822bc0e669262eb98dfe186b24744ab`.
- Plugin version: `0.9.2`.
- Membership schema target: `3.1.0`.
- Source of truth: `docs/JOIN-US-SELECTION-WIZARD-PLAN.md`.
- Architecture: `docs/JOIN-US-SELECTION-WIZARD-ARCHITECTURE.md`.

## Current implementation

The Join Us purchase entry is now an accessible three-step wizard:

1. One or more work countries from the exact 24-country plugin allowlist.
2. One to three real `job_listing_category` terms, with search and a hard UI/
   server maximum of three.
3. A WooCommerce-supported Candidate residence country and server-rendered
   package/price/selection summary.

The wizard retains the selected package, posts to the existing nonce-protected
`process_join()` path, adds exactly one existing mapped product, and opens the
existing WooCommerce Checkout. Existing active, pending, on-hold, unresolved-
order, renewal, Candidate-role, price, product, duration, payment, activation,
expiration, HPOS, and notification behavior remains in place.

## Data and migration

Schema `3.1.0` adds two `longtext` JSON snapshot columns to the existing
membership table:

- `category_term_ids`
- `category_labels`

The legacy scalar `category_term_id` and `category_label` remain the primary
category. Empty/invalid array fields on a legacy row fall back to that scalar;
there is no destructive backfill and no new table.

Validated WooCommerce order and line-item metadata:

- `_click2eu_work_country_codes`, `_click2eu_work_country_labels`
- `_click2eu_job_category_ids`, `_click2eu_job_category_labels`
- `_click2eu_candidate_country`, `_click2eu_candidate_country_label`
- `_click2eu_package_key`

Legacy package/category/duration/renewal keys are retained. All order writes use
WooCommerce CRUD and the existing Classic and Store API hooks.

## Authorization and lifecycle compatibility

- Active Candidates receive access only to jobs matching at least one selected
  category.
- Resume-category authorization uses the union of configured mappings for only
  those selected job categories.
- Legacy memberships resolve to one selected category.
- Renewal requires the identical sorted category set and package.
- Upgrade quotes, carts, ledger creation, and activation copy/compare the full
  source set. Historical country snapshots absent from legacy upgrade sources
  remain empty rather than fabricated.
- Candidate residence prefills only the current Checkout billing country. No
  WooCommerce store, tax, shipping, currency, gateway, or country setting changes.
- Admin membership rows show all categories, work countries, and residence;
  legacy country fields show `Not recorded (legacy)`.

## Verification

- Join wizard validation/integration suite: PASS 34/34.
- Existing Stage 1 static/mock: PASS 102/102.
- Existing Stage 2: PASS 90/90.
- Existing Stage 3/final authorization: PASS 38/38.
- Total automated assertions: PASS 264/264.
- PHP 8.2 lint: PASS.
- PHP 8.4 lint: PASS.
- Git whitespace check: PASS.
- Local database migration execution: NOT TESTED; LocalWP MySQL was not running.
- Classic/Block browser Checkout, BACS payment, and real activation: NOT TESTED.

## Remaining acceptance

On the isolated test site, run the three-step wizard on desktop/mobile, Classic
Checkout and Checkout Block where used, new Candidate registration, existing
Candidate login, Employer rejection, billing-country prefill/tax display,
pending/manual-payment activation, three-category access, renewal, upgrade,
admin row, expiration, and reversal checks. Do not deploy production until these
owner-run results pass.
