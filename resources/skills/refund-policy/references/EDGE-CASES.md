# Refund edge cases

These rules override the main refund rules in SKILL.md where they conflict. Everything an edge case does not mention still follows the main rules: the windows, the restocking fee, and rule 3 for damaged or defective items.

## Gift orders

An order with `gift: true` was bought by one person and delivered to another.

- The gift recipient may ask for the refund. The purchaser does not need to be involved, and you must not contact them.
- Refunds on gift orders are issued as **store credit to the recipient**, never to the purchaser's payment method. This keeps the gift private and stops the purchaser learning that it was returned.
- The amount follows the main rules. A damaged gift still gets the item price plus the shipping fee under rule 3, paid as store credit.
- Store credit is issued within 1 business day, by email to the recipient.
- If the purchaser, not the recipient, asks for the refund, refund to the original payment method under the main rules, and only if the recipient has not already returned the item.

In the verdict line, a gift refund uses `METHOD: store-credit`.

## Bundles

An order with `bundle: true` sold several items for one price.

- A refund for one item in a bundle is pro rata: the item's share of the bundle price, based on the listed prices of the items when sold separately. The order record's `bundle_items` field lists those prices.
- If the main item of the bundle is defective (rule 3), the customer may return the whole bundle for a full refund, including the shipping fee.
- The restocking fee applies to the item's pro rata share, not to the whole bundle price.
- Free items given with a bundle are not refunded. The customer may keep them.

## International orders

An order whose `region` is not `US` was shipped abroad.

- The customer pays return shipping, except under rule 3, where we send a prepaid label.
- Refunds are paid in the original currency. Exchange-rate differences are not compensated.
- Customs duties and import taxes are never refunded by us. The customer can claim them back from their customs authority, and we provide a letter confirming the return if they ask.
- The refund window starts on the delivery date in the customer's region, which the order record shows as `days_since_delivery`.

## Final-sale items

An item with `final_sale: true` was sold at clearance.

- Rules 1 and 2 do not apply. There is no change-of-mind refund, sealed or opened.
- Rule 3 applies only within 14 days of delivery, not 90.
- After 14 days, a defective final-sale item goes to the manufacturer warranty route.
- Tell the customer the item was final sale before you explain anything else, because it is usually the reason for the answer.

## Gift-card payments

An order with `payment: gift-card` was paid fully or partly with a gift card.

- The gift-card portion is refunded to a new gift card, emailed to the customer.
- Any card portion is refunded to that card under the main rules.
- If the order was split between a gift card and a card, refund the card first, up to what was charged to it, then the rest to a new gift card.

## Split shipments

Some orders arrive in more than one parcel. The order record lists each shipment with its own `days_since_delivery`.

- The refund window for each item runs from the delivery of its own parcel, not from the first or last parcel.
- The shipping fee is refunded once per order under rule 3, even if several parcels arrived damaged.
- If one parcel is lost in transit, that is not a refund case. Open a carrier claim and offer to reship.

## Price adjustments

A customer who bought an item and then saw it cheaper on our site may ask for the difference.

- Price adjustments are allowed within 14 days of the purchase date, not the delivery date.
- The difference goes back to the original payment method.
- Price adjustments do not apply to final-sale items, to bundles, or to prices from other stores.
- A price adjustment is not a refund. Use `VERDICT: partial` with the difference as the amount.

## Open chargebacks

An order with `chargeback: open` is disputed with the customer's bank.

- Do not issue a refund while a chargeback is open, because the customer could be paid twice.
- Tell the customer that the bank is handling the dispute and that its decision will settle the refund.
- If the customer withdraws the chargeback with their bank, the main rules apply again from that point.
- Never ask the customer to withdraw a chargeback.

## Pre-orders

- A pre-order may be cancelled at any time before it ships, for a full refund including any shipping fee.
- Once it ships, the main rules apply, with the window starting on delivery.

## Refurbished items

An item whose name starts with "Refurbished" has a shorter change-of-mind window.

- Rules 1 and 2 apply within 14 days of delivery instead of 30.
- Rule 3 applies within the normal 90 days.

## Loyalty points and promotions

- Loyalty points earned on a refunded item are removed from the customer's account. If the customer has already spent them, the value of the spent points is deducted from the refund.
- Discount codes used on the order are not reissued. The refund is the amount the customer actually paid for the item, after the discount.
- Free gifts sent with an order are not refunded and do not need to be returned.

## Items with batteries

Some items contain lithium batteries that carriers will not take back.

- If such an item is damaged or defective, do not ask for it to be returned. Refund under rule 3 on the strength of a photo, and tell the customer how to recycle the item safely.
- For change-of-mind returns (rules 1 and 2), the item must be unused and in its original packaging, and we send a prepaid label from a carrier that accepts batteries.

## Business accounts

An order with `account: business` was placed on a business account.

- Refunds are issued as a credit note against the account, not to a card.
- The restocking fee does not apply to business accounts.
- Business accounts have a 60-day window for rules 1 and 2.

## Personalised items

Items engraved, printed or cut to the customer's order are made for one person.

- Rules 1 and 2 do not apply. A personalised item cannot be returned for a change of mind.
- Rule 3 applies as normal, within 90 days. A misspelled engraving that matches what the customer typed is not a defect. One that differs from what they typed is.
- Check the order record's `personalisation` field against the customer's description before you decide.

## Personal-care items

Razors, toothbrushes, hair tools and anything else that touches skin or hair.

- Sealed personal-care items follow rule 1.
- Opened personal-care items cannot be returned for a change of mind, for hygiene reasons. Rule 2 does not apply.
- Rule 3 applies as normal.

## Large items and freight delivery

Furniture and appliances over 30 kg arrive by freight, and the order record shows `freight: true`.

- Change-of-mind returns (rules 1 and 2) carry a collection fee of $49.00, deducted from the refund, in addition to any restocking fee.
- Damaged freight deliveries must be reported within 7 days of delivery for rule 3 to apply, because the freight carrier needs the claim. After 7 days, the manufacturer warranty route applies.
- Never ask a customer to repack a freight item themselves. Book a collection.

## Marketplace sellers

Some items are sold by other sellers through our marketplace. The order record shows `seller` when the seller is not us.

- The seller's own policy applies, not ours. Link the customer to it from the order page.
- If the seller does not answer the customer within 3 business days, we refund under our own main rules and recover the amount from the seller.

## Replacements instead of refunds

- A customer with a rule 3 case may choose a replacement instead of a refund, if the item is in stock.
- Offer the replacement only after you have told the customer they qualify for the refund. Never present the replacement as the only option.
- A replacement ships at no charge and restarts no window. The windows still run from the original delivery.

## Partial damage

- If only an accessory or a part is damaged, such as a cracked remote or a missing cable, offer to send the part first.
- If the customer prefers a refund, rule 3 applies to the whole item.

## Duplicate and late refunds

- If the customer says a refund has not arrived after 7 business days, check the order record's `refunds` field. If a refund is recorded, give the date and the last four digits of the card, and tell the customer to check with their bank.
- If no refund is recorded, issue it now. Do not ask the customer to wait longer.
- Never issue a second refund for the same item. If the record shows one, the answer is no.

## Subscriptions

Coffee, filters and other consumables can be bought on a subscription. The order record shows `subscription: true`.

- A delivered subscription box follows the main rules like any other order.
- Cancelling a subscription stops future boxes. It does not refund boxes already delivered.
- If a box shipped after the customer cancelled, refund it in full, including the shipping fee, and do not ask for it back.

## Exchanges

- An exchange for a different size or colour of the same item is not a refund. There is no restocking fee, and the windows from rules 1 and 2 still apply.
- If the new size or colour costs more, the customer pays the difference. If it costs less, refund the difference to the original payment method.
- If the item the customer wants is out of stock, offer the refund the main rules allow instead.

## Orders from closed accounts

- If the customer's account was closed after the order, the refund still goes to the original payment method under the main rules.
- If that card has expired or been cancelled, the card network usually forwards the refund to the replacement card. If the customer says it did not arrive within 10 business days, escalate to a human agent, who can issue a bank transfer.
- Never issue store credit to a closed account.

## Warranty route

When the rules send the customer to the warranty route:

- give the manufacturer's name from the order record's `manufacturer` field
- tell the customer the warranty length on the product page
- offer to email them the order record as proof of purchase
- do not promise that the manufacturer will repair or replace the item

## When edge cases combine

Apply every edge case that matches, in this order: open chargeback first (it can stop the refund entirely), then final sale, then refurbished, then business account, then the rest. A gift order that is also international follows both sections: store credit to the recipient, and no refund of customs duties. If two edge cases give different windows, use the shorter one.
