# Screens

From "Medspoint - Users, roles, settings and activity logs wireframes.pdf". Names, numbers and dates are examples. The wireframes are black and grey: use the colours and components of the built pages. The shared layout is in the `patients-module` skill.

The sidebar has "Activity logs" at the end of the group "Admin". It stays marked on all screens here.

## F21 Flow

Someone makes a change (all modules), Medspoint saves it (automatic), Open the logs (178), Check one entry (180). Other cases: find an entry (178), nothing found (179).

## 178 Activity logs

- Heading "Activity logs" with its text. No button at the right
- Search "Search by user or record", then User: All, Module: All, Action: All, Date: Last 7 days

| Date and time | User | Role | Module | Action taken | Record | Action |
| --- | --- | --- | --- | --- | --- | --- |
| 22/12/2026 15:25 | Ella Brooks | Pharmacy staff | Returns | Confirmed return | PK-2004 | View (outline) |
| 22/12/2026 12:45 | Ella Brooks | Pharmacy staff | Schedule | Assigned rider | DR-3110 | View |
| 22/12/2026 12:40 | Sam Carter | Delivery rider | Deliveries | Cancelled before pickup | DR-3110 | View |
| 22/12/2026 12:30 | Ella Brooks | Pharmacy staff | Failed deliveries | Rescheduled | DR-3104 | View |
| 22/12/2026 11:40 | Grace Cole | Administrator | Users and roles | Changed role | Tom Reeves | View |
| 22/12/2026 08:30 | Ella Brooks | Pharmacy staff | Account | Logged in | — | View |

Below: "6 of 214". The built pages have page buttons here.

The filter "Action" and the last column "Action" have the same word for different things. Keep it as drawn, and give the buttons a name for screen readers, such as "View Changed role, Tom Reeves".

## 179 No results

Box: "No activity found", "Check the spelling, or clear the filters.", "Clear filters" (outline). Clearing goes back to the last 7 days.

## 180 One entry

"← Activity logs", heading with the action, such as "Changed role", below "Users and roles · Tom Reeves".

| Card | Lines |
| --- | --- |
| Who and when | User: Grace Cole / Role: Administrator / Date and time: 22/12/2026 at 11:40 |
| Record | Module: Users and roles / Record: Tom Reeves / Action: Changed role |

Below a table: Field, Before, After. Example: Role, Pharmacy staff, Dispatcher.

No buttons: nothing can be changed.

## Not drawn

- An entry without changed fields, such as Logged in: only the two cards
- An entry without a record: no second part below the heading, and "Record: —"
- A value that is not stored: "Changed" across both columns, and a link to the patient's history for people who may open it
- A new record: Before is "(empty)"
- Something Medspoint did: User "Medspoint", Role a dash
- A failed login with an unknown address: "Unknown user"
- Going back to the list keeps the filters and the page
- Loading and server errors: as on the built pages
