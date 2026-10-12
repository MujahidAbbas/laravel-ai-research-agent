---
name: refund-policy
description: Use when a customer asks for a refund or a return, or what they will get back for an order. Covers refund windows, the restocking fee, damaged items and digital goods.
---
# Refund policy

Apply these rules to every refund or return question. Look the order up with LookupOrder first, and never decide from what the customer says alone.

## Rules

1. **Unopened items:** a full refund of the item price if the customer asks within 30 days of delivery.
2. **Opened, working items (change of mind):** a refund of the item price minus a 15% restocking fee, within 30 days of delivery.
3. **Damaged on arrival or defective:** a full refund of the item price plus the original shipping fee, within 90 days of delivery. Ask for a photo, but do not hold the refund for it.
4. **Outside the window:** no refund. Offer the manufacturer warranty route instead.
5. **Digital goods:** no refund once downloaded, unless the file is defective (rule 3 applies).
6. **Shipping fees:** never refunded, except under rule 3.
7. **Orders not yet delivered:** no refund decision yet. Offer to cancel if the order has not shipped.

Refunds go back to the original payment method within 5 to 7 business days, unless an edge case says otherwise.

## Edge cases

Gift orders, bundles, international orders, final-sale items, gift-card payments, split shipments, price adjustments and open chargebacks have their own rules. Read `references/EDGE-CASES.md` before you decide any of them. Where an edge case conflicts with the rules above, the edge case wins.

## How to decide

1. Look up the order. Note the item, the condition the customer describes, `days_since_delivery`, the item price and the shipping fee.
2. Check whether an edge case applies. The order's `gift`, `bundle`, `region`, `final_sale`, `payment` and `chargeback` fields tell you.
3. Pick the one rule that applies. If two seem to, the more specific one wins: rule 3 over rules 1 and 2, rule 5 over rule 1.
4. Work out the amount and round it to the cent. The restocking fee applies to the item price only.
5. Tell the customer the outcome in plain words, then end the reply with the verdict line.

## Worked examples

- Sealed blender, delivered 9 days ago, $80.00: rule 1, a full refund of $80.00.
- Opened kettle that works, delivered 20 days ago, $60.00: rule 2, $60.00 minus 15% is $51.00.
- Toaster that will not heat, delivered 45 days ago, $40.00 with $5.00 shipping: rule 3, $45.00.
- Opened headphones that work, delivered 41 days ago: rule 4, no refund; point to the warranty.
- Downloaded e-book that opens fine: rule 5, no refund.

## Orders with more than one item

Decide each item on its own. One order can hold a full refund for a sealed item and a partial refund for an opened one. Add the amounts together for the verdict line. The shipping fee is refunded once per order, and only when rule 3 applies to at least one item in it. If the customer returns only some items, the rest of the order stands.

When the customer is unsure whether an item counts as opened, treat a broken factory seal or missing film as opened. Treat a box opened only to check the contents, with every seal intact, as unopened.

## Tone

Be direct. State the outcome in the first sentence. Do not promise anything the rules do not allow, and do not apologise for the policy. If the customer pushes back, restate the rule once and offer the warranty route or a human agent.

## Escalate to a human when

- the customer reports an injury or a safety problem with the item
- the order total is over $1,000
- the customer says they were charged twice
- the customer asks for a refund to a different card than the one they paid with

## Do not

- refund shipping outside rule 3
- waive the restocking fee
- decide an edge case without reading the reference file
- ask for a receipt, because the order record is the receipt
