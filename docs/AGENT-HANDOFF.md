# Agent Handoff - Join Us Selection Wizard

## 2026-11-29 - Premium Join Wizard V2.0

- Presentation-only redesign is implemented on `staging`; backend contracts and
  schema remain unchanged.
- Browser evidence under `scratch/visual-evidence/` uses the production CSS/JS
  and representative real markup/data in an isolated harness.
- Responsive harness: PASS 12/12; wizard suite: PASS 42/42; existing Stage
  suites: PASS 192/192; PHP 8.2/8.4 lint: PASS.
- Still required: owner acceptance on the installed test site, actual Cariera
  inheritance review, Classic/Block Checkout, payment, renewal, and locked
  category runtime checks. LocalWP HTTP/MySQL were offline during this work.

## Current checkpoint

- Repository: `MHemelHasan/click2eu-membership`
- Branch: `staging`
- Baseline: `ac08e9cb8822bc0e669262eb98dfe186b24744ab`
- Plugin version: `0.9.2`; membership schema `3.1.0`.
- Never use stale `develop`, modify `master`, or edit themes/vendor/core.

## Implementation map

- Wizard rendering/submission/order snapshots: `click2eu-membership.php`
- Central selection validation: `includes/class-click2eu-join-selections.php`
- Ledger migration/fallback: `includes/class-click2eu-memberships.php`
- Checkout/order validation: `includes/class-click2eu-orders.php`
- Multi-category authorization: `includes/class-click2eu-category-access.php`,
  `includes/class-click2eu-access.php`, `includes/class-click2eu-route-policy.php`
- Renewal/upgrade preservation: `click2eu-membership.php`,
  `includes/class-click2eu-upgrades.php`, `includes/class-click2eu-memberships.php`
- Admin display: `includes/class-click2eu-admin.php`
- Candidate/status/notification display: dashboard, status, notification templates
- UI: `assets/join-wizard.js`, `assets/membership.css`
- Tests: `scratch/test-join-wizard.php` plus all existing suites

The legacy scalar category remains primary. Always use
`Click2EU_Join_Selections::membership_category_ids()` when evaluating the full
entitlement, and `category_sets_equal()` for renewal/upgrade comparisons.

## Test state and next action

Automated tests pass 264/264 and PHP 8.2/8.4 lint passes. LocalWP MySQL was
offline, so `dbDelta()` was source-verified but not executed locally. Browser,
Checkout Block, payment, mail, and live tax effects were not asserted.

Next: install the eventual `staging` checkpoint on the isolated test site, allow
schema migration to `3.1.0`, verify both new three-category and legacy one-
category memberships, then run the plan's UI/Checkout/Admin acceptance matrix.
Do not merge or deploy until the owner confirms those results.
