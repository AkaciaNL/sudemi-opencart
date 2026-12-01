# Changelog

## 1.4.14

- **The "orders waiting for your answer" banner shows its count again.** The banner at the top of
  sudemi pages and the "Waiting for your answer" card on the orders page shared one text, so the
  banner lost the number of waiting orders. They now have their own texts, in all 12 languages.

## 1.4.13

- **The extension shows when products are temporarily unavailable on sudemi.** When a catalogue
  sync leaves out many of your listed products at once, sudemi now takes those products off sale
  right away ("temporarily unavailable": buyers cannot find or buy them) until you decide in the
  sudemi seller portal (Selling > Shops & connections > Held catalogue updates): "Remove these
  products" if they are really gone from your shop, or "Keep my products" if they were left out
  by mistake. Every sudemi page in the OpenCart admin now says so at the top: how many of your
  products are unavailable, up to 10 of their names, and a button to the seller portal. The sudemi
  entry in the admin menu shows a warning mark meanwhile. Both go away by themselves once you
  have decided.
- **The held message is right again.** The extension's log and admin text no longer say that
  nothing was changed: they say the left-out products are temporarily unavailable on sudemi until
  you remove or keep them in the seller portal, with the link. In all twelve languages.
- **An admin page no longer waits a minute when sudemi asks the shop to slow down.** The small
  catalogue step that runs after an admin page waited out sudemi's "too many requests" answer (60
  seconds); on hosts where PHP cannot send the page first, the page took that long to load. It now
  stops at once and the cron entry (or the next page) continues; nothing is lost.

## 1.4.12

- **A held catalogue sync says where to release it.** When sudemi holds back a catalogue sync
  because it would remove many of your listed products at once, the extension's log no longer
  tells you to contact sudemi support. It now says where to confirm it yourself: on sudemi.com,
  seller portal > Selling > Shops & connections > Held catalogue updates. There you remove those
  products from sudemi, or keep them if they were removed from your shop by mistake. The same
  text in the extension's admin texts, in all twelve languages.

## 1.4.11

- **sudemi shows your own product name for its sizes and colours.** With every product the
  extension now also sends the product's own name, without the options picked. A product sold
  in sizes, colours or other required options (one listing on sudemi per combination, such as
  "T-shirt (Size: S, Colour: White)") shows as "T-shirt" with a choice of sizes and colours.
  For an OpenCart 4 variant it is the name of its master product. Older sudemi versions simply
  ignore it.
- **An OpenCart 4 variant without a description of its own** is sent with its master product's
  description, so buyers do not see it empty.
- **A description that was escaped twice keeps its paragraphs.** Some imports store the
  description's HTML escaped twice; it is now turned back into HTML before it is sent, so buyers
  see paragraphs instead of tags as text. Descriptions saved in the OpenCart admin, and texts
  with only line breaks, already kept their paragraphs since 1.4.10.
- After the update the extension sends the whole catalogue once more with the next heartbeat.
  Nothing to do.

## 1.4.10

- **Product descriptions keep their paragraphs, lists and headings.** The extension sends the
  product's description as the editor's HTML instead of as text with every tag removed, so
  buyers see its paragraphs, bullet lists and headings. sudemi keeps only simple formatting
  (paragraphs, line breaks, lists, bold, italic and two heading sizes) and removes everything
  else itself: scripts, styles, embedded frames, images, links (their text stays) and every
  attribute. AI assistants still read the description as plain text.
- After the update the extension sends the whole catalogue once more with the next heartbeat, so
  every product's description arrives as HTML. Nothing to do.
- **Orders in another currency than the shop default are booked, not declined.** An order placed
  in a currency that is no longer the shop's default (for example after changing the default
  currency) is booked in that currency when the shop has it switched on. An order in a currency
  the shop does not have waits and is reported to sudemi (sync issue order_currency_unavailable)
  with how to fix it, instead of being declined.

## 1.4.9

- **Options that lower the price are offered on sudemi.** An option value with a "-" price (for
  example "No gift box -1.50", or a "Club member" checkbox at -3.00), and a negative "Price for
  sudemi buyers" on a typed option, are now sent to sudemi as a discount on every unit, exactly
  as your OpenCart cart takes it off every unit (with your tax, as your prices are shown). sudemi
  never takes a unit price below 0. Before, such an option was left out and reported as
  `addon_negative_price`, and a product that required one was not listed.
- OpenCart has no option price charged once per order line (every option price is per item), so
  the extension sends no once-per-line fees. An order line is written as before: the option on
  the product line, the price paid per unit.

## 1.4.8

- **The sudemi Orders page shows why a payout is on hold.** When sudemi holds an order's payout
  (`payout.on_hold`), the order list shows the reason under the payout: an open card dispute
  (chargeback), an open cancellation request or an open return request. The order page shows it
  in its own row "Payout on hold" in the payout card. The payout follows once it is resolved. A
  reason this version does not know yet shows as "On hold". The texts are in all twelve
  languages.

## 1.4.7

- **Parcels are charged by your own OpenCart shipping rules.** Several items from your shop to one
  country travel in one parcel, and sudemi now charges that parcel the way your own checkout
  would. After every full catalogue sync, and when you change a shipping method, the store
  settings, a geo zone, a tax or a weight class, the extension sends sudemi one rule per country
  (by the next cron run; never during your admin page):
  - Flat rate: the flat cost once per parcel.
  - Per item: the cost for every item in the parcel.
  - Weight based: your weight bands (converted to grams from your store's weight class); nothing
    is offered above the last band, as in OpenCart. Several geo zones, or a flat rate next to
    them: the lowest price at each weight, as a buyer could choose in your checkout.
  - Free Shipping with a minimum total: free from that total. OpenCart compares the total without
    tax, sudemi the goods with tax, so the minimum is raised by the highest product tax rate: a
    parcel never ships free when your shop would charge for it.
  - Prices include the shipping method's tax, as before.
- What cannot be copied exactly (per item next to a flat or weight rate, broken weight entries, a
  weight class that cannot be converted, a minimum total with a fixed-amount tax) is reported to
  sudemi and listed on the extension page; the price used is never lower than your shop's. Store
  pickup, carrier modules with live rates and other shipping extensions are reported when they are
  the only way to a country; set a price on your sudemi Shipping page for those countries. The
  texts are in all twelve languages.

## 1.4.6

- **Product photos: option value pictures for listings per option.** A listing for one choice of
  the required options (for example Colour: Red) now starts with the picture you gave that option
  value in Catalog > Options (a photo of the red one), followed by the product's own photos, each
  once. A value without a picture keeps the product's photos, as before.
- Photos on a CDN or another website are accepted by sudemi now, not only photos on your own
  domain.

## 1.4.5

- **New orders are no longer confirmed automatically unless you turn it on** (owner decision
  2026-11-20). "Confirm new orders automatically" is now off for a shop that never saved it, so
  each new order waits for your answer and nothing is accepted before you have checked it. A shop
  that turned it on keeps it on.
- **The admin shows the orders from sudemi waiting for your answer**: a count next to sudemi in the
  menu, and on the extension page each order with what was ordered, the total and the date to
  answer by. An order not answered by then is released: the buyer is charged nothing and the order
  is cancelled. sudemi also e-mails you about each new order. The texts are in all twelve
  languages.

## 1.4.4

- **What the extension leaves out is reported, to sudemi and to you.** A product with a required
  file option or a required option without values (not listed), and a product with more option
  combinations than sudemi lists: each catalogue push now tells sudemi (issues), and the extension
  page lists them with what sudemi refused, in plain words, in all twelve languages.
- **Fix (money): a product or option combination without a price is never sent** (never sold
  free); it is reported as not listed.
- What a saved product leaves out no longer costs a request of its own while you save: it goes
  with the next push or the next heartbeat, in one request, and is retried when sudemi cannot be
  reached. The list on the extension page is kept within the setting's size, and is never emptied
  by a text it cannot store.
- **New per-product setting "Accept returns of personalised items"** (product form, Data tab, under
  the right of withdrawal; off by default). An item made with a text the buyer typed is not
  returnable by default on sudemi, as EU law allows (Directive 2011/83/EU, art. 16(c)), and buyers
  are told before paying; switch it on to accept returns of such items on that product. Every
  listing of the product (each combination, a variant through its master product) sends
  personalisationReturnable, so switching it off reaches sudemi too. The label and help text are in
  all twelve languages.

## 1.4.3

- **Sizes and colours shown as one product.** The variants of an OpenCart 4 product (its master
  product and every variant of it) are sent as one group, so AI assistants show the product once
  with its sizes and colours to choose from, instead of one result per size.
- **Products with options are offered on sudemi.** Before, a product with a required option (a
  size or colour to pick, the way most OpenCart shops sell variants) was left out. Now every
  combination of its required choices (select, radio, checkbox, image) is a listing of its own,
  in one group: its price with the options' price (+/-) and tax, any special on top as the cart
  computes it; its stock the lowest of the chosen values that keep stock; its weight with the
  options' weight; the chosen values first in its details. At most 100 combinations per product;
  the extension page and the log name a product that has more. An OpenCart 4 variant carries the
  values it fixes.
- **Text the buyer types.** Text, textarea, date, time and date-time options (required or not)
  are sent as personalisation: the buyer's assistant asks for them (dates and times with their
  format, a text with its maximum length from the option's validation). OpenCart has no price for
  such an option, so the product form gets a "Price for sudemi buyers" field under each one (kept
  when the product is saved again); without it, a price kept as a value row of the option (as some
  option-price extensions do) is used. A product with a required file option is not offered (an AI
  assistant cannot upload a file); the extension page says which product and why, in all twelve
  languages.
- **Choices the buyer picks.** An optional option with a list (gift wrap: paper +3.00, box +5.00)
  and a checkbox (several may be ticked, required or not) are sent as personalisation choices, each
  value with its own price; the order carries the chosen values as options and their stock comes
  off. A value without stock is not offered.
- **Prices, quantities and stock as the shop has them.** A special with dates is sent as a sale
  with its start and end, so sudemi starts and ends it on time (before, a special that ended kept
  its price on sudemi until the next full sync); discounts for 2 or more are quantity prices; the
  minimum quantity, and the size in millimetres. Out of stock: the shop's stock status text ("2-3
  Days"), sold as a backorder or pre-order when the shop sells without stock ("Stock Checkout"; such
  an order is no longer declined), or when it does not count the product's stock; a product
  available from a later date is a pre-order.
- **Orders carry the options.** An order for a combination is written as a storefront order is:
  the options and the typed text on the order line, the stock taken off the product, the variant's
  master product and every chosen value that keeps stock (and put back when the order ends unpaid).
  An order for a combination that no longer exists, or without a required text, is declined.
- **Option changes reach sudemi.** Saving a product sends all its combinations; a combination that
  went (a value removed) is taken off sudemi by the full sync that follows. Renaming an option or a
  value in Catalog > Options changes the catalogue revision, so sudemi asks for a full sync.
- **Fix: the first catalogue sync after connecting again.** A full sync interrupted before the shop
  was connected again was continued under the new connection, which sudemi refused; the catalogue
  then waited for the next heartbeat. It is now started afresh.

## 1.4.2

- **Fix: a long buyer name is no longer cut on the order.** OpenCart keeps the first and last name
  in fields of 32 characters each and cut a longer first name without a word (the name was split
  at the last space, so "Zoë O'Brien-Łukasz & Co. 2, Åsa van der Wiśniewska-Kowalczykówna" lost
  the end of its first part). The split now moves to a space where both parts fit, so every name
  sudemi allows (up to 64 characters) reaches the order whole.

## 1.4.1

The checkout mode on every sudemi page (docs/seller-modes.md, owner 2026-11-13). Needs sudemi core
2026-11-13 (GET /shop with `checkout_mode`); with an older core no banner is shown and nothing else
changes.

- **Stripe not connected (the shop's own checkout):** a red banner under the sudemi tabs says
  "Stripe is not connected. Your products are listed on sudemi, Connect Stripe", that buyers pay on
  the shop's own website until then, and has a **Connect Stripe** button (opens the seller portal's
  payout page in a new tab). When Stripe asked for more information, one line says so.
- **Stripe connected (sudemi checkout):** a slim green "Connect Stripe is done".
- **Paused:** while sudemi reviews a payment provider restriction, a red banner says the shop is
  paused, with a link to the Support page.
- The mode is read with the Shop profile call (GET /shop) and kept for one minute, so the banner
  costs at most one call a minute; a failed call shows no banner and never breaks the page.
- All texts in the twelve languages.

## 1.4.0

Everything sudemi holds about the shop, inside the OpenCart admin, and a cleaner look (owner
2026-11-13). Needs sudemi core 2026-11-13 (PROTOCOL.md section 4e) for the statistics and the
products list; with an older core those two pages say so and everything else works as before.

- **A sudemi menu of its own** (left menu > sudemi) and the same tabs on every sudemi page:
  Dashboard, Products on sudemi, Orders, Shipping, Payouts, Shop profile, Support, Settings. Every
  page starts with the sudemi header: the shop's name and whether sudemi shows its products.
- **Dashboard (statistics)** for the last 7, 30 or 90 days: how often AI assistants showed your
  products in their search results, how often they opened one, how often a buyer put one in the
  cart, orders, sales, what is left after commission and refunds, and the conversion. A day-by-day
  chart (drawn in the page, no outside scripts), the top products, orders by status and by country.
- **Products on sudemi**: every product as sudemi holds it, with its photo, price, stock, whether
  buyers can find it and why not (switched off, out of stock, no delivery price, taken down, payout
  account not active, shop not reporting), and how often it was shown, viewed and ordered in the
  last 30 days. A switch per product hides it on sudemi only; a sync never switches it back on.
- **Shop profile**: the text about the shop, the support e-mail for buyers and the days to return,
  saved on sudemi and kept here (the hourly shop update sends the same values, so an edit is not
  undone). The name buyers see is changed by sudemi support: a button opens a filled-in ticket.
- **Payouts** and **Support** have their own pages; return requests moved to the Orders page.
- **Orders**: an empty list now says where orders come from (a buyer buying through an AI
  assistant) and that they also appear under Sales > Orders.
- **Settings** reorganised into cards (listing status, connection, catalogue, delivery times); the
  activity log has a translated heading and shows the latest 12 entries first. The missing
  "sodium" warning text is now present in every language.
- All new texts in the twelve languages; a new test checks that every English text exists in every
  language with the same placeholders.

## 1.3.2

- **Translations reviewed.** Every text in the 11 other languages was checked against the English:
  money words (payout versus the buyer's payment), one form of address per language, plain wording.
- **Clearer money texts.** The conversion fee of about 2 percent is taken by the payment provider
  Stripe (it said "bank card company"), and an own shipping price is charged once per parcel, not
  per product.

## 1.3.1

- **A sudemi order can no longer become two OpenCart orders.** Before, two accepts at the same moment
  (a double click on Accept, a bulk accept, or the heartbeat answering while an order was accepted
  by hand) could each build the order and take the stock twice. Now the sudemi order is claimed in
  the database (table `sudemi_order_claim`, made by the extension on its own) before the OpenCart
  order is built, and only the one that claims it builds it.

## 1.3.0

Orders and shipping managed from the OpenCart admin (owner, 2026-11-09). The sudemi portal stays the
source of truth: every page reads from sudemi, every action is sent to sudemi, and the local order
follows what sudemi answers. Needs sudemi core 2026-11-09 (PROTOCOL.md section 4d); with an older
core the extension works as 1.2 did.

- **sudemi orders page** (menu sudemi > sudemi orders): the portal's order table with its filters
  (status, dates, order number or product, sort), paging, the CSV export (the portal's columns, in
  the admin's language, decimal point or comma), and bulk actions: accept, decline with a reason,
  shipped (a carrier, a tracking code per order) and delivered, at most 100 orders at a time.
- **Order page**: lines (linked to the product), money (goods, shipping, commission, what you
  receive, refunded), tracking, the history (placed, accepted, paid, shipped, delivered, refunds,
  buyer requests), the payout (state, what you receive, paid out, due date), an open return or
  cancellation request with accept and reject, and the actions sudemi allows now: accept, decline,
  ship with carrier and tracking code, delivered, **part refunds**, and cancel with a full refund.
  Refunds and cancellations carry an idempotency key, so a retry never pays the buyer back twice.
  A link goes to the order in this shop.
- **Accepting by hand**: "Confirm new orders automatically" can be switched off. New orders then
  wait under "Waiting for your answer" until you accept (the order is booked here and the buyer
  charged) or decline them with a reason. On (the default) works as before.
- **Orders changed anywhere reach this shop** (the heartbeat's change feed): shipped, delivered,
  refunded, cancelled, tracking codes and buyer requests set on the portal, by the seller API, by
  sudemi support or by a deadline are applied to the local order (status and a note in its
  history), once, by revision. An order accepted on the portal is booked here. A daily check of the
  orders since yesterday catches anything missed.
- **Tracking code on the order**: OpenCart's order page has a sudemi panel with a carrier and
  tracking code field. Setting the order to Shipped sends them (before, only the shipping method's
  name was sent as the carrier).
- **Tracking after shipping** (core 2026-11-09): a tracking code added or corrected in the panel
  after the order was set to Shipped is sent to sudemi at once (`tracking` while sudemi has the
  order as shipped, `shipped` with the tracking while it is still paid there), and sudemi tells the
  buyer. Nothing is sent when sudemi already has that code, and tracking that came from sudemi is
  never sent back. Not answered: tried again on the next heartbeat; delivered, cancelled or
  refunded orders keep their tracking. The sudemi order page has **Change tracking** when sudemi
  allows it.
- **Who cancelled**: the order note and the log line for an order cancelled on sudemi before
  shipping say who did it (the buyer, the shop or sudemi; `cancelled_by`, core 2026-11-09), in the
  admin's language. Before, every such note said the buyer cancelled; with an older core the note
  is neutral.
- **Who declined**: a local order whose sudemi order was declined (the buyer never charged) gets a
  note saying who: your shop declined it on sudemi, sudemi declined it automatically (for example
  not answered in time), or the buyer cancelled before it was confirmed. Once per order, from
  `settled_orders` or the change feed; with an older core no note, as before.
- **No change lost**: a change-feed entry that cannot be applied (for example an order accepted on
  the portal whose order page could not be read to book it) is no longer marked as handled. It goes
  on a retry list and is read from its order page on the next heartbeats (at most 10 per beat); the
  feed itself moves on. After 100 attempts or 7 days the extension gives up with an error in its
  log, never silently.
- **sudemi shipping page**: ship to the shop's own prices, or choose countries and a price per
  country on sudemi; "Fill in from my shop" takes the countries and prices from your geo zones and
  shipping methods; the page shows what buyers pay now per country.
- **Payouts panel** on the orders page: the payout account's state and, per currency, paid out,
  still to come, waiting for shipment, scheduled (with the next date), on its way and held.
- A Refunded or Canceled set by hand on an order already refunded or cancelled on sudemi no longer
  asks sudemi for the money again.
- All new texts in the 12 admin languages. The extension still sends no e-mail.

## 1.2.13

- **Shipping VAT is booked separately.** The shipping on a sudemi order is now booked net, with its
  VAT in the order's tax row at the shipping method's tax class, as OpenCart's own checkout does.
  Before, the shipping kept its VAT inside and the order had no tax row for it.

## 1.2.12

- **Orders are booked in the currency the buyer paid in.** A sudemi order carries the shop's
  currency (the buyer's card is charged in it). The order is now written with that currency
  (its OpenCart currency id and rate) instead of currency id 0. An order in a currency that is
  not this shop's default currency, or that is switched off in the shop, is declined with the
  reason ("this shop sells in PLN, not in EUR") and an error line in the extension log, instead of
  being booked in the wrong currency. Nothing is charged for a declined order.
- **Amounts use each currency's own decimals.** Prices, shipping costs and order amounts were
  converted with a fixed x 100; they now follow ISO 4217 (two decimals for EUR, PLN, HUF, TRY;
  none for JPY; three for KWD).
- **Refunds name their currency.** A refund sent to sudemi carries the order's currency. A refund
  in another currency than the one the buyer paid in is refused here, logged, and not sent.
- **The settings page shows the shop currency sudemi sees**, that buyers pay in it, and for a
  currency other than EUR that Stripe's conversion fee (about 2%) is taken from the payout (which
  is in EUR). A warning shows when sudemi cannot take payments in the shop's default currency
  (supported: EUR and every ECB currency except ISK) or still has an older one.
- The order list on the settings page shows what the buyer paid next to what you receive, both in
  the currency charged and with that currency's decimals. The delivery cost preview too.

## 1.2.11

- **A confirmed connection is collected by cron.** While a connection is started and not yet
  collected, every run of the extension's cron URL (and, for shops without cron, opening the
  extension page, after the page was sent) asks sudemi once whether the shop owner has confirmed
  it: at most once a minute for the first half hour, then every twenty minutes (within the 100
  polls a pairing allows), and never sooner than a 429 Retry-After says. When it has, the extension
  stores the connection exactly as the "Check again" button does, and the same cron run sends the
  first heartbeat and the catalogue. Before, the shop only connected when someone pressed "Check
  again".
- A connection attempt older than 24 hours (the pairing lifetime) is given up, with one line in
  the extension log; start it again.
- **The cron URL stays the same after Disconnect and a new Connect.** Before, Disconnect deleted the
  cron token and the extension page made a new one, so a crontab line set up earlier got "no"
  (403) and the shop went quiet. The token is only the secret that lets the crontab trigger a run
  (which does nothing while the shop is not connected), so it is kept. "Connect" also makes sure it
  exists, so the cron URL works for a freshly started connection.
- "Check again" says the shop is connected when cron collected the connection a moment earlier.
- **Names and descriptions are sent as text.** OpenCart stores what is typed in its admin
  HTML-escaped, and the extension sent it like that: the seller portal and buyers saw "Laptops
  &amp;amp; Notebooks", and a description kept its tags because they were stored as "&amp;lt;p&amp;gt;".
  Product titles, descriptions, brands, attributes, category names and descriptions, the shop's
  name and description (sync and the draft offered when connecting) are now decoded first, then
  tags removed from descriptions. What is already on sudemi is corrected by the next full sync.

## 1.2.10

- **A sudemi order is booked at what the buyer paid.** Each order line gets the price the buyer
  paid on sudemi (not the shop's current price, which may have changed since the last sync), and
  the order gets OpenCart's totals rows: sub-total, the shipping the buyer paid ("sudemi shipping"),
  the VAT per tax rate and the total. Before, the lines had no price and the order had no totals
  rows, so the order page and the shop's books showed no shipping. The total is exactly what the
  buyer paid; the payment method is sudemi.
- The VAT is taken out of the paid prices at the shop's own percentage rates for the destination
  country (the same rule the sync uses to put it into the price), never added on top. The shipping
  is booked as paid.
- The totals rows are written in the store's language (12 languages).
- With a sudemi core that does not send the paid amounts yet, orders are written as before.
- PROTOCOL.md: current copy (shipping_minor and unit_price_minor on pending orders).

## 1.2.9

- **No full catalogue sync inside any page request.** In 1.2.8 the extension page's "Send the
  catalogue now" button still ran the whole sync inside that request. It now only asks for it
  ("The catalogue sync has started and runs in the background", in all 12 languages); the cron URL
  sends it, or without cron the small steps after the extension page is opened. Saving the
  delivery times now also asks for a sync (every product carries the times). Storefront pages
  never ran or start a full sync.
- PROTOCOL.md: current copy (a full sync never runs inside a page request).

## 1.2.8

- **A full catalogue sync never runs inside an admin page load any more.** Before, the heartbeat
  sent when the extension page was opened (the fallback for shops without a cron entry) ran the
  whole sync inline when sudemi asked for one, which on a large catalogue held the admin's screen
  for minutes. Now the heartbeat only asks for the sync. The extension's cron URL runs it to the
  end; opening the extension page sends at most a small step (25 products, about two seconds) after
  the page was produced (after it was sent, on PHP-FPM), and later page loads continue where it
  stopped. A database lock keeps two requests from sending the sync at once; a sync stopped
  halfway resumes where it stopped; one older than 5.5 hours starts again. "Send the catalogue
  now" still sends it at once.
- Editing a master product with variants, or one of its variants, sends the whole family (the
  master and every variant, each its own listing) in one push, with the shop's catalogue revision
  computed after the save (after OpenCart updated the variants), so such an edit no longer costs a
  full sync.
- The revision is sent only when no price change is queued, the category tree sudemi holds is
  current, every request of the push was accepted whole, and no listing removed in the shop (a
  product or variant deleted, disabled or given a required option) is still waiting for a full sync
  to take it off sudemi. Before, editing another product after such a removal could make sudemi
  agree with the shop while the removed listing stayed listed.
- Product changes are pushed once per product family at the end of the request, instead of once
  per event.

## 1.2.7 - 2026-11-08
- The full sync's commit carries the catalogue revision the shop had when the sync started. sudemi adopts it, so a product changed or disabled while the sync ran is caught by the next heartbeat and synced. The heartbeat right after the commit is still sent.
- Saving a product (and a stock change from an order) sends the product's whole listing (title, description, price, stock, categories, images, shipping) instead of price and stock only, with the shop's catalogue revision computed after the save when nothing else is waiting to be sent. sudemi adopts it when every item applied, so a product edit no longer costs a full catalogue sync. A master product with variants and a push while queued price changes wait go without the revision; a disabled product or one with required options is still sent as a price update without it (a full sync follows, as before). When the category tree changed since it was last sent, it is sent first; if that fails, the push goes without the revision.
- A newer push for a product drops its older queued price, which could otherwise be sent after it and put the old price back.

## 1.2.6 - 2026-11-07
- After a full catalogue sync the extension tells sudemi at once which catalogue state the sync described (a heartbeat with the revision taken when the sync started). Before, sudemi adopted whatever the next heartbeat reported, so a product disabled in the minutes after a sync could stay listed on sudemi.
- Order safety: an order is only voided when sudemi gives a definitive answer. Before, any answer to the confirmation other than "ok" (sudemi briefly unavailable, 429, 409 site_mismatch, or "already answered" after a lost reply) put the stock back and left the order unconfirmed, although the buyer could already have been charged, so a paid order was never shipped. Now: "already answered, PAID" confirms the order and fetches the address; "already answered, DECLINED" (or CANCELLED) releases it and puts the stock back once; anything else leaves the order and its stock as they are and asks again on the next heartbeat.
- Every heartbeat re-asks sudemi about local orders still unconfirmed that the beat did not mention (up to 25, orders up to 14 days old), so an order whose answer was lost is confirmed or released instead of waiting forever with its stock reserved. After three days it asks with a rejection, which returns the final state (also for a suspended shop).
- A voided order, or one the merchant set to Canceled or Refunded, is answered with a rejection when sudemi asks about it again. Before, it was accepted again: the buyer was charged while the stock had already been put back (overselling).
- Setting Canceled on a sudemi order that is not paid yet (accepted and waiting for the other shops in the same payment) now rejects it on sudemi, so the buyer is not charged later; a paid order is still cancelled with a full refund. sudemi decides which applies.
- Shipped and delivered reports that do not get through (sudemi unreachable, 5xx, 429, 409, or the order not paid yet) are no longer logged as reported: they are queued and sent again on every heartbeat for up to 14 days.
- The carrier sent with Shipped is the shipping method's name, not OpenCart 4's JSON (`{"name": ..., "code": ...}`). The sudemi order id is read correctly from a released order's comment.
- Queued price updates: a newer price saved while an older one was being sent stays queued (it was dropped), and a batch sudemi refuses outright (400, 403, 413, 422) is dropped instead of being resent forever; a full sync then sends the prices again.
- A full sync that sudemi holds (it would remove many listed products) is reported as on hold, with what to do, instead of as synced (12 languages).
- Product texts with invalid UTF-8 no longer make a whole call fail; the bad bytes are replaced.

## 1.2.5 - 2026-11-07
- Return requests: after delivery a buyer can ask on sudemi to return an order, and the shop answers within 7 days. The open requests arrive with every heartbeat (the full list each time, so the stored copy is replaced and cleared when there are none) and are listed on the extension page: the local order (linked to its OpenCart order page), the buyer's reason, the answer-by date (marked when overdue), and **Accept return** / **Reject return** with a required reason the buyer is shown. Answers are signed calls to sudemi, need the modify permission and the admin token, and add a note to the order history. After accepting, refund the order once the item is back by setting its status to Refunded (the existing refund path); that refund closes the request. The order history on the page marks orders with an open return request. All 12 languages, escaped like the rest of the page.
- A buyer who cancels a paid order on sudemi before it ships (sudemi refunds the buyer in full) now cancels the local order too: on the next heartbeat it moves to Canceled, its stock is restored, and the history says "Cancelled by the buyer on sudemi before shipping; the buyer has been refunded in full". Before, only an order still on hold was touched, so a paid order stayed Pending/Processing and could still be shipped. The extension does not send sudemi a cancel or refund for this change, also not when Canceled or Refunded is set on such an order later. Orders already shipped, complete, cancelled or refunded are left alone.

## 1.2.4 - 2026-11-07
- Every signed call now says which site it comes from: the `Sudemi-Site` header, the storefront's base URL (the shop address pairing announced in the admin, `HTTP_CATALOG`/`HTTP_SERVER` elsewhere). It is not part of the signature. A staging copy or a restored backup of the shop holds the same install id and key, and sudemi now refuses its calls (409 `site_mismatch`), so a copy can no longer push its catalogue or answer orders as the live shop.
- When sudemi refuses this site because the shop is connected under another address, the extension page shows it as not connected and says what to do: if this site is a staging copy or a restored backup, disconnect sudemi there; if the shop moved, connect it again. The support section says the same instead of a generic error. All 12 languages, escaped like the rest of the page.

## 1.2.3 - 2026-11-07
- Security: the extension page is HTML-escaped explicitly (OpenCart 4 turns Twig's autoescaping off). Before, a support message or ticket subject containing HTML was rendered as HTML in the shop's back office.

## 1.2.2

- New **Support** section on the extension page: the shop owner opens a ticket with sudemi support
  (topic, subject, message, optional sudemi order ID), sees this shop's tickets with their status,
  reads each conversation and replies. Calls are signed `/integration/v1/support/tickets` requests
  with the shop's key, like every other call; opening and replying need the modify permission and
  the admin token. The admin's language is sent so sudemi answers in it (12 languages).
- sudemi e-mails the shop owner's sudemi account when support answers or closes a ticket; this
  extension sends no e-mail itself. Too many tickets, a wrong order ID or an unknown ticket show a
  short message in the admin's language. Only available while the shop is connected.

## 1.2.1

- New per-product setting on the product form (Data tab): **Right of withdrawal**. For products
  that legally fall under an exception of the EU right of withdrawal (Directive 2011/83/EU,
  art. 16): sealed for hygiene reasons, made to the buyer's specifications or personalised,
  perishable, sealed audio/video/software, newspapers and magazines, inseparably mixed after
  delivery, or alcohol with a market-dependent price delivered after 30+ days. sudemi shows the
  exception to the buyer before payment. Default: none (the normal right of withdrawal applies).
  Variants follow their master product. A change re-sends the catalogue on the next heartbeat.
- Stored in a new table `oc_sudemi_product`. Shops that replace the extension files without
  reinstalling are upgraded automatically (table and product-form event) on the next settings
  page visit, product save or cron beat.
- The version sent to sudemi (`pluginVersion`) is now the extension's real version.

## 1.2.0

- Refunded / Canceled set in the admin reach sudemi; specials and single-item discounts are sent
  as the price; products with a required option are not offered; order history on the extension
  page.
