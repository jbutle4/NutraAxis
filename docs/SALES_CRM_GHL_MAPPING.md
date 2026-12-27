# NutraAxis Sales UI — field mapping and prototype notes

CRM prototype available locally and in the Operations portal. Synthetic records only. Simulated GoHighLevel. No writes to GoHighLevel.

## Runtime

- UI: `/sales-crm/`
- Local store: `var/sales-crm/store.json` (gitignored)
- Azure App Service store: `data/sales-crm/store.json` in the directory above the web root
- Portal access requires Contacts List permission. Local prototype mode: localhost or PHP CLI server, and not Azure App Service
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
| Log Interaction | Sales Activity plus optional task or appointment | Activity Type, Notes, Next Action, Next Action Date. |
| New NutraAxis contact tag | `nutraaxis-intake-only` | Never apply this tag to a shared Wells contact. |

## Acceptance cases covered by `scripts/test-sales-crm.php`

1. Email-only lead through follow-up
2. Shared Wells contact blocked
3. Conflicting phone/email matches
4. Stage progression
5. Quick email log
6. Appointment, including tentative offline save and retry
7. Failed save keeps the draft and retry does not duplicate
