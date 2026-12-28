# NutraAxis Sales UI — field mapping and prototype notes

The Operations portal reads, creates, and updates GoHighLevel records according to the user's Contacts List permissions. The local prototype uses synthetic records and simulated GoHighLevel.

## Runtime

GoHighLevel remains the system of record.

- UI: `/sales-crm/`
- Azure App Service reads live records from the existing NutraAxis opportunities pipeline using the server-side `GHL_CRM_TOKEN` and `GHL_CRM_LOCATION_ID` settings. The CRM does not use the marketing token `GHL_PIT`.
- The portal shows opportunities in that pipeline and their linked contacts, companies, tasks, appointments, and Sales Activity records. Records are read on each page request and are not copied into a CRM database.
- Users with Contacts List create permission can create leads, tasks, and interactions. Users with Contacts List update permission can edit contacts and opportunities and complete tasks. Deleting records, undoing changes, and resetting data are unavailable in the live portal.
- New leads are checked against all GoHighLevel contacts by phone and email. Any existing match stops creation.
- Existing NutraAxis opportunities for shared Wells contacts can be updated, and users can add tasks and interactions to those contacts. Their contact details and opportunity owners cannot be changed through the portal.
- Company names are stored on new contacts. New companies are created and linked when GoHighLevel permits it. Existing companies are not modified.
- A private directory outside the web root stores short-lived save-status records containing request hashes and record IDs. These allow partial saves to resume without duplicating records and are removed after seven days.
- If GoHighLevel cannot be read, the portal shows an error and does not substitute sample records.
- Local prototype store: `var/sales-crm/store.json` (gitignored). Local prototype mode runs on localhost or the PHP CLI server and uses synthetic records.
- The previous Azure prototype store, `data/sales-crm/store.json` above the web root, is no longer read or changed by the live CRM.
- Portal access requires Contacts List read permission.

- Pipeline reused: `BAIyEPHpYLsKFdlnDLXP`

## Mapping

| Sales UI | GoHighLevel | Notes |
|---|---|---|
| Contact name, email, phone | Contact `firstName`, `lastName`, `email`, `phone` | Match phone first, then email. Email-only records are allowed. |
| Company name | Contact `companyName` and Company record | Shared Wells companies stay display-only until isolation is confirmed. |
| Business type | Company `Account Persona` | Clinic specialty. Existing workflows copy persona to contact and opportunity. |
| Company description | Company `Description` | Writes need `businesses.write`. |
| Lead source / event | `NA Lead Source`, `NA Source Event`, Opportunity Source | Keep these available for reporting. |
| Opportunity stage | Existing nine pipeline stages | Do not recreate the pipeline. |
| Opportunity owner | Opportunity `assignedTo` | Keep contact owner and opportunity owner distinct. |
| Plan / to-do | Contact task `title`, `dueDate`, `assignedTo`, `completed` | Public API tasks attach to the contact. Show them on the opportunity Plan list. |
| Appointment | Calendar event | A booking is not a completed visit. Offline bookings stay tentative. |
| Log Interaction | Sales Activity plus optional task or appointment | Activity Type, Notes, Next Action, Next Action Date. The Opportunity field stores the opportunity name and ID. Logging from an opportunity fills it automatically. Logging from a contact asks for an opportunity when the contact has one. The field stays empty when the contact has no opportunity. |
| New NutraAxis contact tag | `nutraaxis-intake-only` | Never apply this tag to a shared Wells contact. |

## Live integration tests

`scripts/test-sales-crm-ghl.php` uses synthetic responses to test field mapping, pipeline isolation, pagination, and errors.
`scripts/test-sales-crm-ghl-write.php` uses synthetic responses to test creation, updates, duplicates, shared contacts, and retries.

## Acceptance cases covered by `scripts/test-sales-crm.php`

1. Email-only lead through follow-up
2. Shared Wells contact blocked
3. Conflicting phone/email matches
4. Stage progression
5. Quick email log
6. Appointment, including tentative offline save and retry
7. Failed save keeps the draft and retry does not duplicate
