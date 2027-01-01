# Requirements

From SRS 02, "Patients and customers", 30 December 2026.

Basis: **A** agreed, or shown in the V2 wireframes. **P** written in proposal V1.1. **N** proposed in the SRS and needs approval. **A/N** the feature is agreed but part of it is not.

## Contents

- Permissions
- Patient fields
- Patient list and export
- Add patient
- Patient record
- Edit patient and change history
- Delivery addresses
- Mark inactive
- Link duplicate records
- More rules
- Messages
- Privacy and quality
- Acceptance tests

## Permissions

| Code | Allows | Admin | Pharmacy | Dispatcher | Rider |
| --- | --- | --- | --- | --- | --- |
| `patients.view` | View patients | yes | yes | yes* | no |
| `patients.edit` | Add and edit patients and addresses | yes | yes | yes* | no |
| `patients.change_status` | Mark inactive or active | yes | yes | yes* | no |
| `patients.link` | Link duplicate records | yes | yes | yes* | no |
| `patients.view_nhs_number` | See the full NHS number | yes | yes | no* | never |
| `patients.export` | Export patients | yes | yes | no* | never |
| `patients.import` | Import patients from a file | yes | no | no | never |
| `settings.manage` | Manage GP surgeries and GPs | yes | no | no | no |

\* until the client confirms.

## Patient fields

The fields, and which are required, come from the wireframes. The format checks are proposed.

| Field | Required | Rule | Error message |
| --- | --- | --- | --- |
| NHS number | yes | 10 digits, last digit passes the Modulus 11 check. Remove spaces before saving | Enter a valid 10-digit NHS number. |
| NHS number, already used | | Must not belong to another patient | This NHS number belongs to PT-1001. Open that record. |
| Patient name | yes | up to 120 characters | Enter the patient name. |
| Mobile number | yes | full UK mobile number | Enter a full UK mobile number. |
| Email | no | valid email | Enter a valid email address. |
| Address | yes | house number and street, town | Enter the delivery address. |
| Postcode | yes | valid UK postcode format | Enter a valid UK postcode. |
| GP surgery | yes | chosen from the list | Select the GP surgery. |
| GP name | no | chosen from the GPs of that surgery | |
| GP email (NHSmail) | yes | filled from the surgery, not typed here (proposed) | checked when the surgery is saved |
| Prescription type | yes | One-off, Repeat or eRD | Select the prescription type. |
| Next GP review | no | a date. A past date gives a warning on GP requests | Enter a valid date. |
| RXWeb patient reference | no | up to 30 characters, such as RX-50001 | |
| Delivery note for the rider | no | up to 250 characters. Hint: do not write medicine details (proposed) | |

**Modulus 11 check:** multiply the first 9 digits by 10, 9, 8 and so on to 2, and add the results. Check digit = 11 minus (sum mod 11). If that is 11, use 0. If it is 10, the number is not valid. It must equal the 10th digit.

**Prescription types**
- One-off: no reminder is planned
- Repeat: needs a GP request each time
- eRD (repeat dispensing): no GP request, because the NHS releases each batch

## Patient list and export

| ID | Requirement | Basis |
| --- | --- | --- |
| PAT-01 | Columns: patient ID, name, NHS number, contact number, GP, prescription type, next reminder, status, actions | A |
| PAT-02 | Search by name, phone, email or NHS number | A |
| PAT-03 | Filters: prescription type, GP, status. Search and filters work together | A |
| PAT-04 | Clicking the patient ID opens the record | A |
| PAT-05 | Actions menu: View patient, Edit patient, Enter prescription order, Create GP request, Create delivery request, Mark inactive | A |
| PAT-06 | Red "No address" or "Duplicate" flag beside the name | A |
| PAT-07 | Nothing found: say so, suggest checking the search, offer Add patient | A |
| PAT-08 | 25 patients a page, in patient ID order, with Previous and Next | A/N, the 25 is proposed |
| PAT-09 | Next reminder shows the date, "After delivery" when the count has not started, or a dash when there is none | A |
| PAT-10 | Export to CSV or Excel | P |
| PAT-11 | The export contains only patients matching the current search and filters | N |
| PAT-12 | Each export is recorded with who, when, the filters and how many patients | N |

## Import

Not in the SRS or the wireframes. Asked for on 1 January 2027.

| ID | Requirement | Basis |
| --- | --- | --- |
| PAT-55 | Import adds many patients from a CSV or Excel file that follows the template | N |
| PAT-56 | The file is checked first. Nothing is saved until the user chooses Add | N |
| PAT-57 | Each row follows the rules of Add patient. Rows with errors are listed with their row number and are not added | N |
| PAT-58 | A patient whose NHS number is already used is skipped, never changed | N |
| PAT-59 | The GP surgery and GP are found by name and never created | N |
| PAT-60 | Each import is recorded with who, when and how many. The file is not kept | N |

## Add patient

| ID | Requirement | Basis |
| --- | --- | --- |
| PAT-13 | Nothing is saved until all required fields are valid | A |
| PAT-14 | Each error shows in maroon under its own field. Typed values stay | A |
| PAT-15 | If the NHS number belongs to another patient, saving stops and a link opens that record | A |
| PAT-16 | On save, the system creates the patient ID, such as PT-1010, with status Active | A |
| PAT-17 | A blue message at the top confirms the patient was added and suggests entering the order next | A |
| PAT-18 | Store who added the patient and when | A |
| PAT-19 | Cancel returns to the list. If something was typed, ask before leaving | A/N, the question is proposed |

## Patient record

| ID | Requirement | Basis |
| --- | --- | --- |
| PAT-20 | The top shows name, patient ID, NHS number and RXWeb reference | A |
| PAT-21 | Three cards: Contact & address, GP & prescription, Current delivery | A |
| PAT-22 | Buttons: Enter order, Create delivery request, Create GP request, Edit patient, Mark inactive | A |
| PAT-23 | Without an address, show "No address on record" and disable Create delivery request | A |

Six tabs. The first five are read-only data from other modules.

| Tab | Lists |
| --- | --- |
| Orders | order ID, RXWeb reference, entered on, medicines, days of supply, where the order came from, status. A row opens to show all medicines |
| Deliveries | request ID, order, type (Normal or Same day), delivery date, rider, status, last updated, proof or note |
| GP requests | request ID, date, where the order came from, medicines, how it was sent, status, action |
| Reminders | order, medicines, delivered on, days of supply, medicine ends, reminder date, channel, status |
| Messages | message, what it is about, channel, status, date and time, what it includes |
| Change history | date and time, what changed, old value, new value, changed by, where |

## Edit patient and change history

| ID | Requirement | Basis |
| --- | --- | --- |
| PAT-24 | Staff can edit all patient fields, with the same checks as Add patient | A |
| PAT-25 | The patient ID cannot be changed | A |
| PAT-26 | Every changed field is saved with old value, new value, who, when and where | A |
| PAT-27 | Changes made through the secure link also appear, with "Patient" as the person | A |
| PAT-28 | Nobody can edit or delete the change history | N |
| PAT-29 | If two people edit the same patient, the second to save sees a message to reload first | N |

## Delivery addresses

| ID | Requirement | Basis |
| --- | --- | --- |
| PAT-30 | A patient can have more than one address | A |
| PAT-31 | Address and postcode are required. A label such as Work or Family is optional | A |
| PAT-32 | One address is primary. Choosing a new one replaces the old choice | A |
| PAT-33 | Staff can edit or remove an address. The primary cannot be removed while others exist | N |
| PAT-34 | Changing an address does not change deliveries that already exist | N |

## Mark inactive

| ID | Requirement | Basis |
| --- | --- | --- |
| PAT-35 | Patients are marked inactive, never deleted. The record and its history stay | A |
| PAT-36 | A confirm box explains the effect. If a delivery is still open, it warns with the delivery number | A |
| PAT-37 | Reminders for an inactive patient stop | A |
| PAT-38 | Staff can make the patient active again | A, screen missing |
| PAT-39 | New orders, GP requests and delivery requests are blocked while inactive. An open delivery continues | N |

## Link duplicate records

| ID | Requirement | Basis |
| --- | --- | --- |
| PAT-40 | Staff compare both records by patient ID, name, NHS number and address, then choose Link records | A |
| PAT-41 | Linked records show as one profile. Nothing is deleted | A |
| PAT-42 | The older record becomes the main one. The other record's ID still opens the main profile | N |
| PAT-43 | Flag two records when name and postcode match, or when the mobile number matches | N |
| PAT-44 | Staff can undo a link | N |

## More rules

| ID | Requirement | Basis |
| --- | --- | --- |
| PAT-45 | Without `patients.view_nhs_number`: only the last 4 digits, on every screen and in the change history; no search by NHS number; the field is locked on Edit patient | N |
| PAT-46 | Staff can mark a flag as "Not a duplicate". It does not come back for that pair | N |
| PAT-47 | A linked record is left out of the list and export. New orders, requests and deliveries are saved on the main record | N |
| PAT-48 | A missing GP surgery is added by an Administrator in Settings. Staff cannot type a surgery name on the form | N |
| PAT-49 | An inactive GP surgery cannot be chosen for a new patient. Patients who have it keep it, with a warning on the record | N |
| PAT-50 | Making a patient active again allows new orders and requests. Stopped reminders do not restart; staff plan them again | N |
| PAT-51 | A new prescription type applies to later orders and reminders only | N |
| PAT-52 | The delivery note is copied into each new delivery request. Later edits do not change existing requests | N |
| PAT-53 | Pressing Save twice creates only one patient | N |
| PAT-54 | The Status filter starts on All, so inactive patients show. Their next reminder is a dash | A/N, the dash is proposed |

## Messages

Use these exact words. The first five follow the wireframes, the rest are proposed. Field errors are in "Patient fields".

| When | Message |
| --- | --- |
| Patient added | Patient PT-1010 added / Next: enter the prescription order from RXWeb. |
| Patient updated | Changes saved for [name] / You can see them in Change history. |
| Marked inactive | [name] marked inactive / Use the Status filter to see inactive patients. |
| No results | No patient found for "[search]" / Check the spelling, or search by phone, email or NHS number. If this is a new patient, add them. |
| Open delivery, in the confirm box | Delivery DR-3101 is still out for delivery. |
| Someone else saved first | This patient was changed by someone else. Reload the page to see the latest details. |
| Leaving a form with typed values | You have changes that are not saved. Leave this page? |
| Removing the primary address while others exist | Choose another primary address first. |
| Order or request for an inactive patient | This patient is inactive. Make the patient active first. |
| List cannot load | Patients could not be loaded. Try again. |
| Nothing to export | No patients match these filters. |
| No permission | You do not have access to this page. |

## Privacy and quality

- Riders see only the name, delivery address, delivery note and chosen neighbour's details (agreed 24 December). The contact number is not sent until confirmed.
- Search text never goes in the web address or server logs (proposed).
- Export files are not kept on the server after download (proposed).
- The quality targets in the `auth-module` skill also apply: speed, browsers, accessibility, UTC storage and UK display time.

## Acceptance tests

| Test | Expected | Covers |
| --- | --- | --- |
| Save a new patient with only a name | Error under each missing required field, nothing saved | 13, 14 |
| NHS number with a wrong last digit | Error, not saved | Fields |
| NHS number that belongs to PT-1001 | Error with a link to PT-1001 | 15 |
| Save a valid patient | New patient ID, Active, blue message | 16, 17 |
| Search by part of a phone number | Matching patients show | 02 |
| Search for a name nobody has | Says nothing was found, offers Add patient | 07 |
| Filter by GP and status, then search | Only patients matching all three | 03 |
| Change a mobile number | History shows old value, new value, name and time | 26 |
| Two people edit one patient and both save | Second save refused with the reload message | 29 |
| Two people add the same NHS number at once | One patient created | 15 |
| Press Save twice quickly | One patient created | 53 |
| Make a second address primary | Only the new one is primary | 32 |
| Remove the primary address while another exists | Refused with a message | 33 |
| Change an address used by an open delivery | The delivery keeps the old address | 34 |
| Open a patient with no address | Create delivery request disabled, flag shows | 06, 23 |
| Mark inactive during a delivery | Warning with the delivery number. After confirming, reminders stop and the delivery continues | 36, 37, 39 |
| Create an order for an inactive patient | Refused with a message | 39 |
| Make the patient active again | New orders allowed, old reminders stay stopped | 38, 50 |
| Link two records | One profile shows the orders of both | 41 |
| Undo a link | Both records show separately again | 44 |
| Mark a pair as not a duplicate | The flag goes away and does not return | 46 |
| Dispatcher opens a patient | Only the last 4 digits of the NHS number, also in the history | 45 |
| Dispatcher calls the export API directly | 403 | Permissions |
| Rider app requests a patient's NHS number | Refused | Privacy |
| Export with Status: Active | Active patients only, export recorded | 11, 12 |
