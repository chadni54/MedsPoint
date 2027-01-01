# Architecture

MedsPoint follows the same layout as AMS: a Laravel API and a separate Vue app in one repository.

## Backend (`backend/`)

- `app/Domains/<Name>/` holds one business module: Controllers, Requests, Services, Repositories, Models, Resources, Routes and so on.
- `app/Shared/` holds code used by every module, such as `ApiResponse`, `BaseRepository` and the API exception handler.
- A request flows Controller -> Service -> Repository -> Model. Controllers contain no business logic.

To add a module:

1. Create `app/Domains/<Name>/` with a `Routes/api.php`.
2. Add `<Name>` to `$domains` in `app/Providers/DomainServiceProvider.php`. Its routes are served under `/api/v1`.
3. Add tests in `tests/Feature/<Name>/`.
4. Document the endpoints in `docs/modules/<Name>.md` and list the module in [API.md](API.md). A test fails if an endpoint is missing.
5. Record each action in the activity log, as below. `RouteCoverageTest` fails if a route that changes something is missing.

Every response has the same shape:

```json
{ "success": true, "message": "", "data": {} }
{ "success": false, "message": "Validation Failed", "errors": {} }
```

## Frontend (`frontend/src/`)

- `modules/<name>/` holds one feature: components, pages, services and stores.
- `components/`, `composables/`, `layouts/` and `services/` are shared.
- `services/api.js` is the only Axios instance. Feature services import it.
- Routes are in `router/index.js`; a module with several pages keeps them in its own `routes.js`. Set `meta.requiresAuth` on pages that need a signed-in user, and `meta.permission` on pages that need a permission.
- Add a module's sidebar item in `components/layout/navigation.js`.
- Success messages go through `stores/flash.js`: `show()` on this page, `showOnNextPage()` before a redirect.

## Building on the Patients module

- Before saving an order, GP request or delivery, call `PatientService::forNewWork($id)`. It returns the main record of a linked patient and refuses an inactive one.
- Take numbers for codes such as PT-1001 from `NumberSequence::next()`, inside the transaction that saves the record.
- Change a GP surgery or GP only through `GpSurgeryService`, which records who did it. `FieldChanges::of()` gives the old and new values of a model for such a history.
- Send an NHS number only through `NhsNumber::for($request, …)`, which masks it for people without the permission. Never put one in a web address or a log.

## Building on the GP requests module

- Start a request with `GpRequestService::create()`, which refuses eRD and inactive patients.
- `SupplyEndDates::of()` reads the end dates from the orders. `GpDecisionService::save()` refuses a corrected decision once an order exists.
- Send patient details to a GP only through `GpMailer`. It accepts nothing but the encrypted nhs.net account on a live system.

## Building on the Orders module

- Orders and GP requests use each other. To avoid a circle, GP requests uses only `OrderLookup`, and Orders only `ApprovedRequests`.
- A transaction that locks medicines after an order uses `OrderAccess::TRIES`, because MySQL can stop one of two that wait for each other.
- Only the Packages module sets `packed`, through `PackingService`. The modules for riders set `out_for_delivery`, `delivered` and `failed`. Add a service method for each step that locks the order, checks the status before it and records an event. Never accept a status from a request.
- Saving or editing an order calls `ReminderPlanner::orderSaved()` or `orderEdited()` in the same transaction.

## Building on the Packages module

- A package has no status column. Move the order, and the package follows.
- Packages uses Orders. Orders must not use Packages.
- Packages and Deliveries need each other. To avoid a circle, Deliveries uses only `PackageLookup`, and Packages only `DeliveryLookup`. Neither lookup may use another service.
- The unique index on `barcode` decides whether a barcode is used. The check before saving is only for the message.
- A rider app that finds a package by its barcode must check that it belongs to a delivery of that rider, and must return no medicines.

## Building on the Inventory module

- Stock is the sum of the batches of a medicine. Read it with `Medicine::usableStock()`, which leaves out expired batches, and load `batches` first.
- Change stock only through `StockService` of Inventory. Each change saves the batch and a movement together. For an order: `lock()`, then check the number, then `dispense()`, in one transaction.
- Read stock that you are about to change with a lock. In a MySQL transaction, a normal read can return what it was when the transaction began.
- `StockDemand` is the only place with the sums of the demand, and `OrderRepository::dueSupplies()` with the question who is due. The lists, the details and the alert all use them.
- The demand depends on today's date, so it is never saved. The safety buffer is in `inventory_settings`, and the other limits in `config/inventory.php`.
- `StockService` must not use the Orders module, which uses it. `InventoryService` reads orders through `OrderLookup`.
- SQLite ignores row locks, so test changes to stock with MySQL too, on a separate database.

## Building on the Reminders module

- `ReminderPlan` is the only place that works out end dates, groups and send dates. Use it, or the preview endpoint, and never repeat the sums elsewhere.
- Anything that means "the patient has ordered" calls `ReminderStops::endOrdered()` in its own transaction. Lock the reminder before its messages, as the send job does, so that no message goes after a reply.
- Send to patients only through `ReminderMailer`. The queued job holds only a message ID, because `jobs` and `failed_jobs` can be read.
- The module that records a delivery as delivered must switch on `CountFrom::Delivery` in `CountFrom::available()` and set the dates of reminders that wait for a delivery.

## Building on the Deliveries module

- Deliveries uses Orders, through `OrderLookup`. Orders must not use Deliveries.
- An order needs a package before it gets a delivery request.
- Only `DeliveryService` changes `delivery_requests`. The modules for the rider app, failed deliveries and returns add a method to it for each step: lock the order first, then the request, check the status before it, move both, and record both events in one transaction.
- The open statuses are in `DeliveryStatus::isOpen()` and in the generated column `open_order_id`. Change both.
- Deliver to the `address` and `postcode` of the request, never to `patient_address_id`. That is empty when staff typed an address.

## Building on the Riders, Delivery lists and Schedule modules

- **Lock order everywhere:** rider, then order, then delivery list, then delivery requests by ID, then the failed attempt and its return. In `RiderRepository::lock()` nothing may be read before the lock.
- A rider is a user with a row in `rider_profiles`. Start every query from `RiderRepository::riders()`: people who manage riders may not reach staff accounts.
- A temporary PIN is only in the answer that makes it. Never log it, save it, or add it to `RiderResource`.
- Schedule and Riders need each other. To avoid a circle, Riders uses only `AssignmentLookup`, and Schedule only `RiderLookup`. Neither lookup may use another service.
- `DeliveryRequest::assignment()` is the current rider, and `cancelledAssignment()` the one who cancelled. "Rider cancelled" is not a status.
- Load `DeliveryRequest::ROW` before `DeliveryListResource`, or each row needs its own queries.
- The status, riders and time slots of a delivery list are worked out from its requests. `DeliveryListStatus::of()` and `DeliveryListRepository::withStatus()` have the same rule.
- **For the rider app:** `ScheduleService::cancelByRider()` exists and is tested, but has no endpoint yet. Sign in must refuse a locked PIN, count wrong ones in `failed_login_count`, and ask for a new PIN while `must_change_pin` is true.

## Building on the Failed deliveries, Returns and Delivery history modules

- A failed delivery keeps its request and DR number. Each attempt is a row in `delivery_failures`, with copies of what rescheduling changes.
- "Needs review", "Returning" and "Rescheduled" are not saved. `FailureStatus::of()` and `FailureStatus::SQL` have the same rule.
- The assignment stays current after a failure: the rider still has the package. Only rescheduling ends it.
- Failed deliveries uses `ReturnService`. Returns reads the attempt through the model `DeliveryFailure`, never through a service.
- Orders: `DeliveryProgressService` sets `failed`, and `packed` again. Add the steps of the rider app there, and in `DeliveryService`. While a request is out, `status_changed_at` is the time of pickup.
- A new `DeliveryEventType` needs a line in `DeliveryTimeline`, and labels in `deliveries/labels.js` and `delivery-history/labels.js`.
- **For the rider app:** `FailedDeliveryService::recordByRider()` and `ReturnService::broughtBack()` exist and are tested, but have no endpoint yet.

## Building on the Activity logs, Users and Settings modules

- Call `ActivityRecorder::record()` once for each action of a person, inside the transaction that saves the change ([decision 0002](decisions/0002-one-table-for-activity-logs.md)). Add the action to `ActivityAction`.
- Pass the changed fields with old and new values. `ActivityFields` keeps a value only when the field is listed there. Never list a detail of a patient, a medicine that somebody takes, or a note.
- The label of a record is a code such as PT-1001, never the name of a patient.
- `ActivityRecorder` uses no other module, so that every module can use it.
- A new permission code needs a box in `PermissionGrid`, or a line in its list of codes without one. A test fails otherwise.
- Before sending a message to a patient, ask `PatientMessageService` in the job. Add a case to `PatientMessage` only when something sends that message.

## Authentication

Staff use a Sanctum session cookie ([decision 0001](decisions/0001-cookie-sessions-for-staff.md)). Limits and times are in `backend/config/authentication.php`.

Protect an admin panel route like this. `staff` checks the account and the session's time limits, and `can:` checks a permission code from the database:

```php
Route::middleware(['auth:sanctum', 'staff', 'throttle:api', 'can:patients.export'])
```

In the website, `authStore.can('patients.export')` hides what the user cannot open. The server check is the real one.

Create the first Administrator with `php artisan medspoint:create-admin`.

### Going live

- Serve both sites over HTTPS under one parent domain. Set `SESSION_DOMAIN`, `FRONTEND_URL` and `CORS_ALLOWED_ORIGINS`.
- Set `APP_ENV=production` and `APP_DEBUG=false`. The session cookie is then sent only over HTTPS.
- Behind a load balancer or proxy, configure Laravel's trusted proxies. Otherwise everyone appears to share one address, and 20 failed sign ins refuse everybody.
- Keep a queue worker running (`php artisan queue:work`). Reset emails, emails to GPs and reminders wait for it.
- Set `GP_REQUESTS_MAILER=nhsmail` and the `NHSMAIL_` settings for emails to GPs. Without them Medspoint refuses to send, and staff use the GP online portal.
- Run the scheduler every minute with cron: `* * * * * cd /path/to/backend && php artisan schedule:run`. Without it, no reminder is sent.
- Set `REMINDERS_MAILER=reminders` and the `REMINDERS_MAIL_` settings for reminders to patients. Without them the messages wait, and the Reminders page says so. Use an address that staff read, because patients answer to it.
- Set real mail settings. The `log` mailer writes reset links to the log file, so use it only for development.

Endpoints are documented in [API.md](API.md).
