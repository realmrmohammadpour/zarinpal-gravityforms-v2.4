# Changelog

## 2.4.5 — 2026-12-23

- Check stored request details, payment response, reference, amount and delayed feed state before final confirmation.
- Publish zp24_payment_finalized for live, completed payments. Preserve the verification result if an SMS handler fails.
- Keep receipt display free of dispatch side effects and require review for ambiguous prior completions.

## 2.4.4 - 2026-12-23

- Adapt the Persian Gravity Forms 3.0.4 SMS payment callback to its string event contract. Skip its draft creation when there is no active SMS for that event.
- Preserve listener ordering and restore the original callbacks on exit.
- Add the failing stage, source filename and line to new interrupted completion notes. Keep existing review flags and do not replay payments.

## 2.4.3 - 2026-12-23

- Remove the recurring migration count from the dashboard. Retain the migration report and display actionable warnings to administrators.
- Payment processing, receipt handling and feed migration are unchanged.

## 2.4.2 - 2026-11-24

- Resolve configured Gravity Forms Page, Redirect and Message confirmations on an authenticated, verified, fully completed paid receipt, including prior 2.4.1 receipts.
- Delegate confirmation selection and URL/message construction to Gravity Forms; preserve conditional logic, configured query strings and merge tags. Do not replay submission hooks or payment processing.
- Validate allowed redirect hosts and published pages; fall back to the protected internal receipt on invalid targets or unresolved payments.
- Add regression tests for existing paid receipts, native confirmation selection, safe redirects, invalid tokens and replay prevention.

**Validation:** 85 isolated tests and PHP 8.4.24 syntax checks; no live WordPress/Gravity Forms integration test.

## 2.4.1 - 2026-11-24

- Scope a compatibility adapter to the legacy `GFPersian_Snippets::send_payment_status_notification` callback with a string-typed second argument. Preserve the native Gravity Forms action array for other listeners and restore the original hook after completion.
- Handle interrupted post-payment completion conservatively; retain a locally verified Paid entry with matching Ref ID, record review, and do not blindly replay partially executed transactions or notifications/deferred feeds.
- Add regression tests reproducing the reported TypeError, preserving other listeners, handling repeated callbacks, and reviewing interrupted entries.

**Validation:** 55 isolated tests and PHP 8.4.24 lint passed; real WordPress/Gravity Forms/Persian Forms and live gateway integration not tested.

## 2.4.0 — 2026-11-22

- Independent WordPress/Gravity Forms gateway rewrite; replaces SOAP/WSDL with ZarinPal REST API v4.
- Uses the modern `GFPaymentAddOn` feed and payment infrastructure; targets Gravity Forms 3.2.3.1.
- Removes reliance on removed Gravity Forms constant `RG_CURRENT_VIEW` and old `RGFormsModel`/`RGForms` usage.
- Supports merchant UUID, ZarinPal Sandbox and separate source/API currencies (IRT/IRR).
- Ties Authority to the originating GF Entry and a signed, opaque callback token.
- Saves bank amount and currency before redirect, performs server-side Verify with original amount.
- Requires a matching Ref ID for repeat Verify result 101; never auto-fulfills unknown transactions.
- Implements atomic callback lock and idempotent completion/delayed-feed dispatch.
- Captures network uncertainty as `review`, not a false final payment result.
- Adds protected payment receipt page and retry review link with cache-bypass headers.
- Imports legacy 2.3 settings and feeds non-destructively into native GF feeds. Migrated feeds are initially inactive pending review.
- Includes installation, cache exclusion, migration and financial testing checklist.

**Validation:** PHP 8.4 syntax and isolated mocked integration tests. No production or live acquiring test included.
