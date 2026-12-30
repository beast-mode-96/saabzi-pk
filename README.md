# Saabzi.pk — Wholesale Market (live-ready pilot)

Pakistan online local wholesale fruit, vegetable and grocery market.
Pilot: Johar Town, Lahore, maximum 4 km, Cash on Delivery.

## Formula
- Wholesale units: kg / dozen / crate / sack / piece, minimum order quantity per product.
- One vendor per order in pilot. Vendor commission 8%, transparent vendor ledger, next-day payout.
- Delivery fee: 0–2 km Rs 99, 2–3 km Rs 129, 3–4 km Rs 159. Outside 4 km: order rejected.
- Service fee: 4% of subtotal, minimum Rs 20, maximum Rs 75.
- COD only. On delivery, COD collected is recorded; rider cash-drop tracked (`cash_dropped`).
- Totals computed server-side from the products table. Client totals are never trusted.
- Pricing single source: `config/pricing.json`.

## Security (critical fixes)
- Admin endpoints require `Authorization: Bearer <SAABZI_ADMIN_TOKEN>`, constant-time compare, fail closed if unset.
- Order status allowlist: pending, confirmed, packed, out_for_delivery, delivered, cancelled.
- Customer name/phone/address encrypted at rest with AES-256-GCM (`SAABZI_DATA_KEY`, base64 32 bytes), decrypted only for authenticated admin. Never stored plaintext.
- DB credentials from environment only, fail closed. Admin page escapes all fields (XSS).

## Live checklist (Sultan / hosting steps)
1. Create MySQL database, import `db.sql`.
2. Set environment variables on hosting: `SAABZI_DB_HOST`, `SAABZI_DB_USER`, `SAABZI_DB_PASS`, `SAABZI_DB_NAME`, `SAABZI_ADMIN_TOKEN` (long random), `SAABZI_DATA_KEY` (generate: `php -r "echo base64_encode(random_bytes(32));"`). Keep the data key backed up privately — losing it makes customer records unreadable.
3. Replace seed vendor/products/prices/stock with real vendor rates. Do not launch on sample prices.
4. Serve over HTTPS only. Point saabzi.pk domain to this hosting.
5. Test one real COD order end to end, then admin status flow, then vendor payout ledger.

## Honest not-ready list
- No online payment gateway (COD only by design for pilot).
- No vendor self-onboarding or vendor login yet; vendor/products added by admin in DB.
- No rider app; cash-drop is a tracked field, reconciliation is manual in pilot.
- Food licence, tax and business registration sign-off still required before public launch.
- 96 one-login ecosystem integration is a later step; pilot admin uses its own token.

## Tests
`python3 tests/test_saabzi.py` — static + formula tests (no database needed).
PHP runtime test still needed on hosting (PHP CLI was not available in the build environment).
