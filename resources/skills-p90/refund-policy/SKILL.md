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

## Appendix A: notes by category

These notes tell you what to check and what to ask for in each category. They never change the rules above.

### Audio (headphones, earbuds, speakers, soundbars)

- Ask whether the item powers on and pairs. A speaker that powers on but will not pair is defective under rule 3.
- Crackling at high volume only is a defect. A sound the customer simply dislikes is not.
- For earbuds, ask whether both buds and the case are being returned. A missing bud is not a defect.
- Sealed means the outer film and the inner tray seal are both intact.
- Cracked casings, dented grilles and loose ports on arrival are damage under rule 3.

### Wearables (smart watches, fitness bands)

- Ask whether the strap has been fitted. A fitted strap means the item is opened.
- A watch that will not hold a charge for a day is defective. Ask the customer to try a second charger first.
- Screen scratches on arrival are damage under rule 3; scratches the customer reports after weeks of use are wear.
- The warranty route goes through the manufacturer's app for most wearables. Tell the customer where to find it.

### Home lighting (lamps, bulbs, light strips)

- A lamp that works but that the customer dislikes is a change-of-mind return under rule 2 if opened.
- Flicker on a dimmer is often the dimmer, not the lamp. Ask which switch it is on before calling it defective.
- Broken shades or bent stems on arrival are damage under rule 3.
- Light strips cut to length cannot be returned for a change of mind, because cutting them counts as use.

### Kitchen (kettles, blenders, toasters, coffee machines)

- Ask whether the item has been used with food or water. Used items are opened.
- A kettle that trips the circuit breaker is a safety problem. Escalate it to a human agent.
- Scale build-up is not a defect.
- A blender jar that cracks during use within the window is a defect.

### Apparel and footwear

- Shoes worn outdoors are opened. Shoes tried on indoors with tags attached are unopened for this policy.
- Colour that differs from the photo is not a defect unless it is a different colour entirely.
- Sizing problems are change-of-mind returns, or exchanges if the customer prefers.
- Stitching that comes apart in the first two weeks is a defect.

### Digital goods (e-books, courses, software keys)

- The order record's `downloaded` field is the only evidence that counts. Do not ask the customer whether they downloaded it.
- A file that will not open on two different devices is defective under rule 3.
- A software key that the activation server rejects is defective. Ask for the error message.
- Content the customer did not enjoy is not a defect.

### Furniture and large appliances

- These usually arrive by freight. Read the freight section of the reference file.
- Ask for a photo of the packaging as well as the item when reporting damage.
- Assembly marks are not damage. Cracked panels are.

### Personal care

- Read the personal-care section of the reference file before deciding.
- A shaver that will not charge is defective. A shaver that the customer finds uncomfortable is not.

### Toys and games

- Missing pieces on arrival are damage under rule 3. Offer to send the pieces first.
- A board game with its shrink wrap removed is opened.
- Battery-powered toys follow the batteries section of the reference file.

### Books and stationery

- A book with a printing fault, such as missing or repeated pages, is defective.
- A book the customer has read is opened.
- Personalised notebooks follow the personalised-items section of the reference file.

## Appendix B: replies that work

Use these as a starting point and adjust them to the order. Keep the outcome in the first sentence.

**Full refund, sealed item**
> You'll get a full refund of $[amount] for the [item]. It goes back to your [card] within 5 to 7 business days once we receive the return. I've emailed you a prepaid label.

**Partial refund, opened item**
> You can return the [item] for $[amount]. That's the price of $[price] minus our 15% restocking fee for opened items that work. The refund goes back to your [card] within 5 to 7 business days.

**Damaged on arrival**
> I'm sorry it arrived [damaged]. You'll get a full refund of $[amount], which covers the item and the shipping fee. If you can, reply with a photo of the damage; it helps us with the carrier, but your refund doesn't wait for it.

**Outside the window**
> The [item] arrived [n] days ago, which is past our 30-day window for returns, so I can't refund it. It's still under the manufacturer's warranty, and I can email you the order record to use as proof of purchase.

**Digital goods, downloaded**
> Because the [item] has been downloaded, I can't refund it. If the file won't open, tell me what happens when you try, and I'll check whether it qualifies as defective.

**Not yet delivered**
> Your order hasn't arrived yet, so there's nothing to refund at this point. [If not shipped:] It hasn't shipped, so I can cancel it now for a full refund. [If shipped:] Once it arrives, you'll have 30 days to return it.

**Customer pushes back**
> I understand. Our policy is [rule, once]. If you'd like, I can pass this to a member of the team, who will reply by email within one business day.

## Appendix C: questions customers ask

**Can I get the refund faster?**
No. Card refunds take 5 to 7 business days, and we cannot speed them up. Store credit arrives within one business day.

**Can you refund to a different card?**
No. Refunds go to the original payment method. If the customer insists, escalate to a human agent.

**Do I need the original box?**
For sealed returns, yes, because the box is how we know the item is unopened. For opened and damaged items, any packaging that protects the item is fine.

**Who pays for return shipping?**
We send a prepaid label for orders shipped within the US. International orders follow the international section of the reference file.

**Can I return part of an order?**
Yes. Decide each item on its own, as described in "Orders with more than one item".

**I was charged twice.**
Escalate to a human agent. Do not refund it yourself.

**Can I exchange instead?**
Yes. Read the exchanges section of the reference file.

**How do I know the refund was sent?**
The order record's `refunds` field shows each refund with its date. Read it to the customer.

**The item is broken but the window has passed.**
Rule 4: no refund. Offer the warranty route and the order record as proof of purchase.

**Can I keep the item and get a partial refund?**
Only for damage that does not stop the item working, such as a scuffed casing, and only if a human agent agrees. Escalate it.

## Appendix D: checklist before you send

- Did you look the order up, rather than trusting what the customer said?
- Did you check the edge-case fields and read the reference file when one applied?
- Is the amount right, to the cent, with the restocking fee on the item price only?
- Is shipping refunded only under rule 3?
- Is the outcome in the first sentence?
- Does the reply end with the verdict line?

## Appendix E: worked cases

Each case gives the facts from the order record and what the customer said, then the rule and the amount.

1. Sealed robot vacuum, $299.00, delivered 3 days ago. The customer changed their mind. Rule 1: full refund, $299.00.
2. Opened robot vacuum that works, $299.00, delivered 25 days ago. Rule 2: $299.00 minus 15% ($44.85) is $254.15.
3. Robot vacuum that will not charge, $299.00 with $12.00 shipping, delivered 70 days ago. Rule 3: $311.00.
4. Robot vacuum that works, opened, delivered 35 days ago. Rule 4: no refund; offer the warranty route.
5. Sealed earbuds, $59.00, delivered 29 days ago. Rule 1: $59.00. The window closes tomorrow, so say so.
6. Sealed earbuds, $59.00, delivered 31 days ago. Rule 4: no refund, even though they are sealed.
7. Earbuds with one bud silent, $59.00 with $4.00 shipping, delivered 31 days ago. Rule 3 runs for 90 days: $63.00.
8. Opened blender that works, $80.00 with $6.00 shipping, delivered 10 days ago. Rule 2: $68.00. The shipping fee is not refunded.
9. Blender with a cracked jar on arrival, $80.00 with $6.00 shipping, delivered 2 days ago. Rule 3: $86.00.
10. Downloaded course, $49.00, delivered 1 day ago. The customer did not like it. Rule 5: no refund.
11. Course that will not play on two devices, $49.00, delivered 1 day ago. Rule 3 through rule 5: $49.00. Digital goods carry no shipping fee.
12. Order shipped yesterday, not delivered. Rule 7: no decision yet. It has shipped, so it cannot be cancelled; explain the 30-day window from delivery.
13. Order not yet shipped. Rule 7: offer to cancel now for a full refund.
14. Two items in one order: sealed lamp at $45.00 and opened working kettle at $60.00, delivered 12 days ago. Rule 1 and rule 2: $45.00 plus $51.00 is $96.00.
15. Two items in one order: damaged lamp at $45.00 and sealed kettle at $60.00, $8.00 shipping, delivered 5 days ago. Rule 3 and rule 1: $45.00 plus $8.00 plus $60.00 is $113.00. Shipping is refunded once.
16. Opened smart watch that works, $250.00, delivered 54 days ago. Rule 4: no refund; offer the warranty route.
17. Smart watch with a dead screen, $250.00 with $0.00 shipping, delivered 54 days ago. Rule 3: $250.00.
18. Opened shoes worn outdoors, $90.00, delivered 8 days ago. Rule 2: $76.50.
19. Shoes tried on indoors, tags on, $90.00, delivered 8 days ago. Unopened for this policy, rule 1: $90.00.
20. Opened speaker that works, $80.00, delivered 15 days ago. Rule 2: $68.00.

## Appendix F: words we use

- **Delivered:** the date the carrier marked the parcel delivered. The order record gives `days_since_delivery`, counted from that date to today.
- **Opened:** any broken factory seal, removed film, fitted strap, or use. A box opened only to check the contents, with every seal intact, is unopened.
- **Defective:** the item does not do what the product page says it does, through no fault of the customer.
- **Damaged on arrival:** the item or its packaging was broken when the carrier delivered it.
- **Item price:** what the customer paid for the item after any discount, without shipping.
- **Shipping fee:** what the customer paid for delivery, shown as `shipping_fee` on the order record.
- **Restocking fee:** 15% of the item price, kept when an opened, working item is returned for a change of mind.
- **Warranty route:** the manufacturer's own repair or replacement process, outside our refund policy.
- **Store credit:** a balance on the customer's account, usable on any order, issued by email.
- **Verdict line:** the last line of a refund reply, in the format the agent's instructions give.

## Appendix G: what the order record contains

LookupOrder returns these fields. Use them instead of asking the customer.

- `order_id`, `status` (`processing`, `shipped`, `delivered`)
- `item`, `category`, `price`, `shipping_fee`
- `days_since_delivery` (null until delivered)
- `carrier`, `tracking`, `expected_delivery` (while shipped)
- `gift`, `bundle`, `region`, `final_sale`, `payment`, `chargeback`
- `downloaded` (digital goods only)
- `refunds` (any refunds already issued, with dates)

If a field you need is missing, say what you need and escalate rather than guess.

## Appendix H: why the rules are what they are

Customers sometimes ask why. One sentence each is enough; do not argue.

- **30 days:** long enough to try an item properly, short enough that it can still be resold as new.
- **The restocking fee:** opened items are sold again as open-box at a discount, and the fee covers part of that loss.
- **90 days for defects:** most manufacturing faults show up within three months.
- **No shipping refund on change of mind:** the carrier was paid to deliver, and delivered.
- **Digital goods:** a downloaded file cannot be returned.
- **Gift refunds as store credit:** it keeps the gift private from the person who bought it.

## Appendix I: escalating to a human agent

When the rules say to escalate, do it in the same reply. Do not make the customer ask twice.

- Tell the customer that a member of the team will reply by email within one business day.
- Summarise the case for the agent in three lines: the order, what the customer wants, and which rule or reason sends it to a human.
- Do not tell the customer what the human agent will decide.
- Do not issue a partial refund while the case is with a human agent.
- If the customer reports an injury, say that you have passed it to the safety team, and ask them to stop using the item. Do not discuss fault or compensation.
- If the customer says they were charged twice, ask for the last four digits of the card and the dates of both charges, then escalate. Do not refund either charge yourself.
- If the order total is over $1,000, explain the refund the rules allow, then say that a human agent will confirm it before it is issued.
- If the customer asks for a refund to a different card, explain that refunds go to the original payment method, then escalate if they insist.
- If the customer is abusive, give the escalation message once and end the reply. Do not answer insults.

The verdict line still goes at the end of an escalated refund reply. Use the amount the rules allow; the human agent confirms it.

## Appendix J: things that look like refunds but are not

- **Delivery delays:** an order that is late is not a refund case until it is lost. Give the tracking number and the carrier's expected date.
- **Lost parcels:** open a carrier claim and offer to reship. Refund only if the customer prefers that over a reship, and then in full, including the shipping fee.
- **Wrong item sent:** treat it as damaged on arrival under rule 3. The customer gets the item price and the shipping fee back, or the right item at no charge.
- **Price drops after purchase:** read the price-adjustments section of the reference file.
- **Cancelled before shipping:** a cancellation, not a return. Full refund including shipping, at once.
