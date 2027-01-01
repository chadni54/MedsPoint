# Data and API

This was the design. It was built on 1 January 2027 without photos, and the exact fields are in `docs/modules/DeliveryHistory.md`. Different from the design: comments are in the lines of the history, and there is no `comment` or `has_photo` until the rider app exists.

## Where each fact comes from

This module adds no table.

| On the page | From |
| --- | --- |
| Status, type, delivery date, last updated | `delivery_requests`: `status`, `delivery_type`, `delivery_date`, `status_changed_at` |
| Rider | the newest assignment, `DeliveryRequest::newestAssignment()` |
| Order received, Packed | `order_events` |
| All other lines | `delivery_request_events`, with `delivery_assignments`, `delivery_failures` and `delivery_returns` |
| First attempt | the oldest `delivery_failures` row of the request |
| Medicines | `order.items`, `OrderItem::label()` |
| Package | `DeliveryRequest::package()` |
| Comment, photo | the rider app, later |

`details` of an event has only IDs. Use `assignment_id` to find the rider of that moment. Failed deliveries puts `failure_id` into the event `failed`, and Returns `return_id` into its events: without them, two attempts of one request cannot be told apart.

`last updated` is `status_changed_at`, not `updated_at`: a changed note is not a status (N).

An index `(delivery_date, status_changed_at)` on `delivery_requests` helps the list. Add it in a new migration when there are many rows. **Never run `migrate:fresh`:** the local MySQL server is shared with other projects.

## Endpoints

All under `/api/v1`, with `auth:sanctum`, `staff`, `throttle:api`, `can:deliveries.view`. Limit the ID with `whereUuid`.

| Method | Path | Purpose |
| --- | --- | --- |
| POST | `/delivery-history/search` | List: `search`, `rider_id`, `status`, `type`, `days`, `page` |
| GET | `/delivery-history/{delivery}` | One delivery with its status history |
| GET | `/delivery-history/{delivery}/photo` | The image. Only when the rider app saves photos |

- `status` accepts the values of `DeliveryStatus`. `delivered` finds `delivered_to_neighbour` too.
- `days` works as in `SearchOrdersRequest`: left out means 30, null means every date. With a number, the delivery date is between that many days ago and today, in UK time.
- `rider_id` is a `uuid`. An unknown one gives an empty list, not an error: the answer must not tell which user IDs exist.
- Do not extend `GET /deliveries/{id}`. That answer has the address, contact number and NHS number, which this page must not have.

One delivery:

```json
{
  "id": "uuid", "request_code": "DR-2871", "status": "delivered_to_neighbour",
  "patient": { "id": "uuid", "patient_code": "PT-1001", "full_name": "Amina Rahman" },
  "order": { "id": "uuid", "order_code": "ORD-1121" },
  "delivery_type": "same_day", "delivery_date": "2026-10-21", "slot": null,
  "first_attempt_on": "2026-10-20",
  "rider": { "id": "uuid", "rider_code": "RD-1002", "full_name": "Leila Hassan", "rider_type": "freelance" },
  "package": { "id": "uuid", "package_code": "PK-1871" },
  "medicines": ["Metformin 500 mg"],
  "comment": null, "has_photo": true,
  "history": [
    { "kind": "failed", "at": "2026-10-20T15:05:00+00:00", "person": "Leila Hassan", "reason": "no_one_home", "recorded_by": null },
    { "kind": "rescheduled", "at": "2026-10-20T15:30:00+00:00", "person": "Ella Brooks", "for_date": "2026-10-21" }
  ]
}
```

The server sends codes and facts. The texts are in `labels.js`, as in the other modules. `medicines` is left out without `orders.view`.

## The status history

One class, `DeliveryTimeline` in `DeliveryHistory/Support/`, makes the lines from a request with its relations loaded. Its `match` on `DeliveryEventType` has no `default`. A test goes through every case.

`progressOf()` in `frontend/src/modules/deliveries/labels.js` is another thing: the steps of one request, with those still to come. Do not replace it.

## Photo proof

The rider app owns the upload and the table. These rules bind it, because this module shows the result.

**Upload**
- Only the rider who has the delivery, in the step that sets Delivered. Otherwise 404.
- `image`, `mimes:jpg,jpeg,png,webp`, `extensions`, a maximum size, and maximum dimensions. Never SVG.
- Read and save the image again on the server as JPEG. That removes the location and other data that phones put into photos, and anything hidden in the file.
- `store()` makes the name. Nothing from the request goes into the path, and no patient name or DR number either.
- A limiter for uploads, and one photo for each delivery. It cannot be replaced afterwards.

**Saving**
- A disk of its own, outside `public/`, with `serve` false. The disk `local` has `serve` true, which gives files an address with a signature. Do not use it, and never use `public`.
- In the database: the ID of the delivery, the path, the size, the time and the rider.
- The disk is encrypted and is in the backup. Ask how long photos are kept (open point C1).

**Showing**
- Stream it through the endpoint above: fixed `Content-Type: image/jpeg`, `nosniff`, `Cache-Control: private, no-store`.
- In the website, load it with `services/api.js` as a blob and show it with `URL.createObjectURL()`. Release the URL when the page closes.

## Code to reuse

Checked on 1 January 2027.

| For | Use |
| --- | --- |
| The list | `DeliveryRequest::ROW`, the search in `DeliveryRepository`. Its phone number search is not part of 123 |
| Filters kept in memory, not in the web address | `stores/deliveryList.js` |
| Search text | `LikeSearch`, `PatientNameSearch` |
| UK date | `UkDate` |
| Medicine only with permission | `DeliveryFormResource` |
| Rider's name | `RiderSummaryResource` |
| Main record of a linked patient | `DeliveryRequest::currentPatient()` |
| Lines on the page | `ProgressSteps.vue`. Its heading is fixed to "Progress": give it a title. Its `:key` is the title, and here a title can come twice |
| Pages | `PageMeta`, `ApiResponse`, `PageButtons.vue` |

Add "Delivery history" to `navigation.js`, below Returns.
