# Screens

From "Medspoint - Failed deliveries, returns and delivery history wireframes.pdf". Names, numbers and dates are examples. The wireframes are black and grey: use the colours and components of the built pages. The shared layout is in the `patients-module` skill.

The sidebar has "Delivery history" as the last item of the Delivery group. It stays marked on all screens here.

## F13 Flow

Status changes (all delivery screens), Open the history (123), Find a delivery (123), Read the history (125, 126). Other cases: delivered with a photo (125), failed first and then delivered (126), nothing found (124).

## 123 Delivery history

- Heading "Delivery history" with its text. No button, no tabs
- Search "Search by request ID, order ID or patient", then Rider: All, Status: All, Type: All, Date: Last 30 days

| Request ID | Order ID | Patient | Rider | Type | Delivery date | Status | Last updated | Action |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| DR-3103 | ORD-1247 | Priya Shah | Sam Carter | Normal | 22/12/2026 | Delivered | 22/12/2026 09:55 | View |
| DR-3111 | ORD-1244 | Ruth Mason | Sam Carter | Normal | 22/12/2026 | Delivered | 22/12/2026 09:20 | View |
| DR-3104 | ORD-1246 | Daniel Owusu | Sam Carter | Normal | 22/12/2026 | Failed | 22/12/2026 10:20 | View |
| DR-3081 | ORD-1229 | Aisha Khan | Sam Carter | Normal | 18/12/2026 | Returned | 18/12/2026 17:20 | View |
| DR-2984 | ORD-1190 | Amina Rahman | Sam Carter | Normal | 20/11/2026 | Delivered | 20/11/2026 14:10 | View |
| DR-2871 | ORD-1121 | Amina Rahman | Leila Hassan | Same day | 21/10/2026 | Delivered | 21/10/2026 11:35 | View |

Below: "6 of 128". Delivered is a filled badge with a tick, Failed is maroon with a warning sign, Returned is light grey: use `DeliveryStatus.vue`.

## 124 No results

Box: "No deliveries found", "Check the spelling, or clear the filters.", "Clear filters" (outline).

## 125 Delivered

"← Delivery history", heading "DR-3103" with the badge, below "Priya Shah · ORD-1247 · Normal". No buttons.

| Card, left | Lines |
| --- | --- |
| Delivery | Patient: Priya Shah · PT-1003 / Rider: Sam Carter / Delivery date: 22/12/2026 · Time slot: 09:00–13:00 |
| Order and package | Medicine: Loratadine 10 mg / Package: PK-2006 / Comments: none |
| Photo proof | the photo, as a small picture |

Right, "Status history":

| Line | Second line |
| --- | --- |
| Order received | 20/12/2026 10:05 · Ella Brooks |
| Packed | 20/12/2026 11:00 · Ella Brooks |
| Scheduled | 21/12/2026 15:10 · Ella Brooks |
| Rider assigned | 21/12/2026 16:30 · Sam Carter |
| Out for delivery | 22/12/2026 08:50 · Sam Carter |
| Delivered | 22/12/2026 09:55 · Sam Carter · photo saved |

The photo needs a text for screen readers: "Photo of the delivery of DR-3103".

## 126 Failed first

The same page for DR-2871. The card Delivery has "Delivery date: 21/10/2026 · first attempt 20/10/2026". Comments: "Delivered to neighbour at no. 14".

| Line | Second line |
| --- | --- |
| Order received | 20/10/2026 09:10 · Ella Brooks |
| Packed | 20/10/2026 11:30 · Ella Brooks |
| Rider assigned | 20/10/2026 12:00 · Leila Hassan |
| Out for delivery | 20/10/2026 14:40 · Leila Hassan |
| Failed | 20/10/2026 16:05 · Leila Hassan · No one home |
| Rescheduled | 20/10/2026 16:30 · Ella Brooks · for 21/10/2026 |
| Out for delivery | 21/10/2026 10:50 · Leila Hassan |
| Delivered to neighbour | 21/10/2026 11:35 · Leila Hassan · photo saved · no. 14 |

The line Scheduled is missing here (open point B4).

## Not drawn

- A failed, returned or cancelled delivery: the same page, without the photo card
- One that is still open: the lines so far, without steps to come
- Several medicines: one line for each
- No photo, and a photo that does not load (texts in Messages)
- Loading and server errors: as on the built pages
