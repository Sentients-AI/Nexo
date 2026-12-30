# ADR-0034: Verified-purchase ratings and private review text in the demo

- **Number:** 0034
- **Status:** Proposed
- **Date:** 2026-12-30
- **Decision owner:** Project owner

## Context

FR-REV-01 calls for one review per delivered purchase line. Demo checkout
stores a snapshot of the lines for each store order. Staff moderation
remains on hold.

## Problem

How can a buyer rate a product they received without exposing order
details or publishing free text before moderation is available?

## Decision drivers

Verify delivery and ownership, prevent duplicate ratings, separate stores
and make the audience for a review clear before submission.

## Considered alternatives

One rating per product would exclude repeat purchases. Matching a title
or SKU risks attaching a review to a different item. Publishing comments
immediately exposes unmoderated text.

## Decision

Limit the feature to the isolated demo and guarded tests. Offer a review
form on each eligible line in the buyer's order history. Require a verified
buyer, an integer rating from one to five and a nonblank plain-text review
of at most 2,000 characters. Explain that the score contributes to the
public product average and only the buyer can see their text in the app.
Submissions are final in this slice. Render the saved review on the receipt.

Engagement obtains proof through an Ordering contract. In the submission
transaction, lock the store order, recheck buyer ownership and delivery,
and resolve the exact line from the stored snapshot. Use a Catalogue
contract to resolve the variant to its product within that vendor. Reject
unresolvable lines. Never trust a submitted product ID, vendor or status.

Allow one review per order, store and line position regardless of quantity.
A later purchase is independently eligible. A return after delivery does
not erase the purchase experience. Reject duplicate submissions without
changing the original score, including concurrent requests.

Show only the rating count and mean rounded to one decimal place on
visible product pages, or a no-ratings state. Aggregate eligible scores
for that vendor and product across its variants. Exclude hidden scores.
Do not send review text, buyer identities or order references to public
clients. Provide English, Malay and Arabic UI. Defer photos, public text,
replies, reports and moderation. Never publish private comments later
without the buyer's explicit consent.

## Positive consequences

Buyers can review delivered purchases and shoppers can compare ratings
without a new staff workflow.

## Negative consequences

Shoppers cannot read comments or see vendor replies in this slice.

## Risks

A single rating can be inferred from an average of one. Explain the
public score clearly. Keep submitted text out of logs and public payloads.

## Testing implications

Cover cross-buyer and cross-store attempts, invalid lines, undelivered
and cancelled orders, returned items, multiple units, repeat purchases,
duplicate races, rating bounds, hidden scores, aggregate rounding and
private text isolation. Test all three locales and keyboard navigation.

## Migration implications

Add an Engagement-owned demo_reviews table with a unique key on order,
vendor and line position, scoped foreign keys for store order and product,
and a database check for ratings from one to five. No historical rewrite.

## Related

ADR-0026, ADR-0028, ADR-0029, FR-REV-01 and FR-REV-03.
