# Screens

From "Medspoint - Users, roles, settings and activity logs wireframes.pdf". Names, numbers and dates are examples. The wireframes are black and grey: use the colours and components of the built pages. The shared layout is in the `patients-module` skill.

The sidebar has a group "Admin" at the bottom with Users & roles, Settings and Activity logs. "Users & roles" stays marked on all screens here. The wireframe gives it the bicycle icon of Riders by mistake: use one for users.

## F15 Flow

Add user (133), User gets an email (04), User logs in (01, 06a), Change the user (135, 136), Set permissions (139, 140). Other cases: details are missing (134), user leaves (137, 138), permissions saved (141), nothing found (132).

## 131 Users

- Heading "Users and roles" with its text. Right: "+ Add user" (filled)
- Tabs: Users (5), Roles and permissions
- Search "Search by name or email address", then Role: All, Status: All

| Staff name | Email address | Role | Status | Action |
| --- | --- | --- | --- | --- |
| Grace Cole | grace.cole@example.com | Administrator | Active | View (outline) |
| Ella Brooks | ella.brooks@example.com | Pharmacy staff | Active | View |
| Tom Reeves | tom.reeves@example.com | Pharmacy staff | Active | View |
| Hannah Price | hannah.price@example.com | Dispatcher | Active | View |
| Mark Dale | mark.dale@example.com | Dispatcher | Inactive | View |

Below: "5 of 5". The badges are light grey.

## 132 No results

Box: "No users found", "Check the spelling, or clear the filters.", "Clear filters" (outline). The tab still says 5.

## 133 Add user

"← Users and roles", heading "Add user" with its text. One card, two columns: Staff name *, Email address *, Role *, Account status (grey, "Active"). The help text, then "Cancel" (outline) and "Save user" (filled).

## 134 Missing details

Maroon box above the card. Staff name, Email address and Role have a maroon border and a message below. Placeholders: "First and last name", "Choose a role". The typed "tom.reeves@" stays.

## 135 User added, and 135a User details

135 is 135a with a blue box at the top.

"← Users and roles", heading with the name and the status badge, below "Pharmacy staff · added on 22/12/2026 by Grace Cole". Right: "Mark inactive" (outline), "Edit user" (filled).

| Card | Lines |
| --- | --- |
| Details | Email address: … / Role: Pharmacy staff / Account status: Active |
| What this role can use | Patients, reminders, GP requests, orders, medicines / Inventory, packages and deliveries / Reports and notifications |

## 136 Edit user

"← Tom Reeves", heading "Edit user", below "Tom Reeves · Pharmacy staff" with the saved values. The card of 133 with Account status as a list. "Cancel", "Save changes".

## 137 Mark inactive

Dialog with "Cancel" (outline) and "Mark inactive" (filled).

## 138 User inactive

As 135a with the badge "Inactive" and only "Make active" (filled). Account status: "Inactive since 01/12/2026".

## 139 Roles and permissions

No "+ Add user" on this tab.

| Role | Users | Can use | Action |
| --- | --- | --- | --- |
| Administrator | 1 | All modules, users, settings and activity logs | Edit (outline) |
| Pharmacy staff | 2 | All pharmacy and delivery modules | Edit |
| Dispatcher | 2 | Delivery modules, riders and reports | Edit |
| Delivery rider | 5 | Rider app only. Riders do not see the NHS number. | |

Inactive users are counted: one of the two dispatchers is Mark Dale.

## 140 Edit role

"← Roles and permissions", heading with the role, its text. Right: "Cancel" (outline), "Save permissions" (filled). A table with Module, View, Add, Edit, Export:

- All four: Patients & customers
- View, Add, Edit: Reminders; GP requests; Orders; Medicines; Inventory; Delivery requests, packages and lists; Schedule and riders; Failed deliveries and returns
- Only View: Delivery history, Reports, Notifications

A dash where the action does not exist. Each box needs a name for screen readers, such as "Orders: Edit".

## 141 Permissions saved

140 with a blue box at the top. The page stays open.

## Not drawn

- **Choose the first password** from the invite link: the page of screen 04 with other words. "Link expired" must say to ask an Administrator, because Forgot password does nothing for an invited user
- An invited user: the badge, and "Send the link again"
- A user whose sign in is blocked: a line in Details, and "Remove the block"
- Make active: say before saving that an email with a link goes out
- The grid of the Administrator: the four fixed codes as text
- Leaving the grid with changes that are not saved: `useUnsavedChanges`
- The own account: an Administrator who takes their own role away loses the page at once. Ask first
- Somebody else changed it meanwhile, loading and server errors: as on the built pages
