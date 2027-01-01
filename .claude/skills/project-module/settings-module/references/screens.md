# Screens

From "Medspoint - Users, roles, settings and activity logs wireframes.pdf". Names, numbers and dates are examples. The wireframes are black and grey: use the colours and components of the built pages. The shared layout is in the `patients-module` skill.

The sidebar has "Settings" in the group "Admin", between Users & roles and Activity logs. It stays marked on all screens here.

## F20 Flow

Open settings (06a, 172), GP surgeries (173), SMS and email (176), Saved (175, 177). Other cases: details are missing (174), reminder settings (55, in Reminders), forecast settings (161, in Inventory).

## 172 GP surgeries

- Heading "Settings" with its text. Right: "+ Add GP surgery" (filled)
- Tabs: GP surgeries (3), SMS and email

| Surgery | GP name | GP email address | Status | Action |
| --- | --- | --- | --- | --- |
| Sample Road Surgery | Dr. Sarah Ahmed | sample.road@example.com | Active | Edit (outline) |
| Sample Lane Surgery | Dr. James Patel | sample.lane@example.com | Active | Edit |
| Sample Park Surgery | Dr. Helen Moss | sample.park@example.com | Active | Edit |

No search and no pages.

## 173 Add or edit

"← Settings", heading "GP surgery" with its text, the same for add and edit. One card, two columns: Surgery name *, GP name *, GP email address (without an asterisk), Status. "Cancel" (outline), "Save GP surgery" (filled).

## 174 Missing details

Maroon box above the card. Surgery name and GP name have a maroon border and a message below. Placeholders: "Name of the surgery", "For example Dr. Helen Moss". The email address stays.

## 175 Saved

172 with a blue box at the top.

## 176 SMS and email

Right: "Save settings" (filled), in place of "+ Add GP surgery". A table with Message to the patient, When it is sent, SMS, Email. All boxes are ticked, and the reminder has a dash for SMS. The rows are in requirements.md. The text about SMS first is below the table.

Each box needs a name for screen readers, such as "Delivered by SMS".

## 177 Settings saved

176 with a blue box at the top. The page stays open.

## Not drawn

- A surgery with several GPs: show all names in the list, as the built page does, and "+ Add GP" on the edit page
- A surgery without a GP. Some exist, because the GP was optional until now: "No GP" in the list
- An inactive surgery: the badge "Inactive"
- SMS or email that is not set up on the server: a line above the table
- Both boxes empty: a question before saving
- Leaving with changes that are not saved: `useUnsavedChanges`
- Links to the reminder and forecast settings (SET-29)
- No surgeries at all, loading and server errors: as on the built page
