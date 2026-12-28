<?php

require_once __DIR__ . '/../portal-manual.php';

/** Sales User Guide content. */
function sales_manual_definition(): array
{
    $modules = array_merge(app_sales_hub_submodules(), [
        [
            'slug' => 'sales',
            'title' => 'Sales hub',
            'href' => '/sales/',
            'desc' => 'All Sales functions.',
        ],
        [
            'slug' => 'sales-crm-leads',
            'title' => 'Leads',
            'href' => '/sales-crm/leads.php',
            'desc' => 'Find or capture a lead.',
        ],
        [
            'slug' => 'sales-crm-contact',
            'title' => 'Contact details',
            'href' => '/sales-crm/leads.php',
            'desc' => 'Contact and account details.',
        ],
        [
            'slug' => 'sales-crm-opportunities',
            'title' => 'My Opportunities',
            'href' => '/sales-crm/opportunities.php',
            'desc' => 'Sales pipeline.',
        ],
        [
            'slug' => 'sales-crm-opportunity',
            'title' => 'Opportunity details',
            'href' => '/sales-crm/opportunities.php',
            'desc' => 'Deal and follow-up plan.',
        ],
        [
            'slug' => 'sales-crm-interact',
            'title' => 'Log interaction',
            'href' => '/sales-crm/interact.php',
            'desc' => 'Record interactions.',
        ],
        [
            'slug' => 'sales-crm-mapping',
            'title' => 'GoHighLevel field mapping',
            'href' => '/sales-crm/mapping.php',
            'desc' => 'CRM to GoHighLevel fields.',
        ],
        [
            'slug' => 'sales-reporting',
            'title' => 'Sales & Order Reporting',
            'href' => '/sales-reporting/',
            'desc' => 'Reporting landing page.',
        ],
        [
            'slug' => 'sales-order-detail',
            'title' => 'Order details',
            'href' => '/sales-reporting/accs-order-report/',
            'desc' => 'Individual order details.',
        ],
        [
            'slug' => 'sales-territory-new',
            'title' => 'New territory assignment',
            'href' => '/sales-rep-territory-assignment/',
            'desc' => 'Create a territory assignment.',
        ],
        [
            'slug' => 'sales-territory-edit',
            'title' => 'Edit territory assignment',
            'href' => '/sales-rep-territory-assignment/',
            'desc' => 'Edit a territory assignment.',
        ],
        [
            'slug' => 'sales-territory-delete',
            'title' => 'Delete territory assignment',
            'href' => '/sales-rep-territory-assignment/',
            'desc' => 'Delete a territory assignment.',
        ],
    ]);
    $available = portal_manual_modules_to_index($modules);
    $available['sales-crm']['title'] = 'NutraAxis Sales — My Day';

    // Jazz order reports are registered but have no page yet.
    foreach (['jazz-order-report', 'jazz-order-report-uat'] as $slug) {
        if (isset($available[$slug])) {
            $available[$slug]['placeholder'] = true;
            $available[$slug]['href'] = '/sales/';
        }
    }

    $pageIndex = [];
    foreach ([
        'sales',
        'sales-crm',
        'sales-crm-leads',
        'sales-crm-contact',
        'sales-crm-opportunities',
        'sales-crm-opportunity',
        'sales-crm-interact',
        'sales-crm-mapping',
        'sales-reporting',
        'accs-order-report',
        'sales-order-detail',
        'sales-daily-summary',
        'sales-monthly-summary',
        'sales-rep-reporting',
        'accs-order-report-uat',
        'sales-rep-reporting-uat',
        'jazz-order-report',
        'jazz-order-report-uat',
        'sales-rep-territory-assignment',
        'sales-territory-new',
        'sales-territory-edit',
        'sales-territory-delete',
    ] as $slug) {
        if (isset($available[$slug])) {
            $pageIndex[$slug] = $available[$slug];
        }
    }

    $manual = [
        'active_slug' => 'sales-manual',
        'category' => 'Sales',
        'title' => 'Sales User Guide',
        'lead' => 'Step-by-step instructions for the Sales CRM, order and sales reports, and sales rep territories.',
        'intro' => 'The **Sales** hub brings together customer relationship management (CRM), order and sales reporting, and sales rep territories. **NutraAxis Sales is a prototype.** It uses sample records and simulated GoHighLevel, and it does not write to live GoHighLevel. The reporting and territory pages use portal and Adobe Commerce data.',
        'golden_rules' => [
            '**Search before capturing a lead.** Open an existing contact instead of creating a duplicate.',
            '**Use sample information in the CRM prototype.** Do not enter real customer information there.',
            '**Check the environment.** Reports marked **(UAT)** show test data. Use production reports for business decisions.',
            '**CRM and daily sales dates use Central time.**',
        ],
        'access_html' => 'The Sales hub and its cards appear according to your role. If a page or action is missing, ask a site administrator to review your permissions.',
        'roles' => [
            [
                'role' => 'Sales rep',
                'access' => 'Contacts List',
                'does' => 'Uses NutraAxis Sales to capture leads, manage opportunities, and log interactions.',
            ],
            [
                'role' => 'Sales / ops analyst',
                'access' => 'Sales Reporting (Read)',
                'does' => 'Views production and UAT reports, exports Sales Rep Reporting data, and views territory assignments.',
            ],
            [
                'role' => 'Sales operations',
                'access' => 'Sales Reporting (Create, Update, Delete as assigned)',
                'does' => 'Refreshes Sales Rep Reporting data and creates, edits, or deletes territory assignments.',
            ],
        ],
        'rhythm_intro' => 'Use this routine to keep follow-ups, reports, and territories current.',
        'rhythm' => [
            [
                'when' => 'Daily',
                'who' => 'Sales rep',
                'what' => 'Review appointments, overdue tasks, and new leads.',
                'link' => ['sales-crm', '', null],
            ],
            [
                'when' => 'After each conversation',
                'who' => 'Sales rep',
                'what' => 'Log the interaction and any next action.',
                'link' => ['sales-crm-interact', '', null],
            ],
            [
                'when' => 'Daily',
                'who' => 'Analyst',
                'what' => 'Review quantities sold by SKU.',
                'link' => ['sales-daily-summary', '', null],
            ],
            [
                'when' => 'When territories change',
                'who' => 'Sales ops',
                'what' => 'Update territory assignments.',
                'link' => ['sales-rep-territory-assignment', '', null],
            ],
            [
                'when' => 'Month-end',
                'who' => 'Ops / finance',
                'what' => 'Review monthly sales and export representative data if needed.',
                'link' => ['sales-monthly-summary', '', null],
            ],
        ],
        'workflows' => [
            'lead' => [
                'title' => 'Capture a lead and follow up',
                'summary' => 'Practice the full CRM process with sample data.',
                'cadence' => 'Daily',
                'steps' => [
                    [
                        'who' => 'Sales rep',
                        'when' => 'Start',
                        'what' => 'Search for the contact before creating a new lead.',
                        'link' => ['sales-crm-leads', '', null],
                    ],
                    [
                        'who' => 'Sales rep',
                        'when' => 'After saving',
                        'what' => 'Review the new contact and open its opportunity.',
                        'link' => ['sales-crm-contact', '', null],
                    ],
                    [
                        'who' => 'Sales rep',
                        'when' => 'After contact',
                        'what' => 'Log the interaction and set a follow-up task or appointment.',
                        'link' => ['sales-crm-interact', '', null],
                    ],
                    [
                        'who' => 'Sales rep',
                        'when' => 'As the deal progresses',
                        'what' => 'Update the opportunity stage, value, and plan.',
                        'link' => ['sales-crm-opportunity', '', null],
                    ],
                ],
            ],
            'reports' => [
                'title' => 'Review orders and sales',
                'summary' => 'Look up individual orders, review quantities, and export sales representative data.',
                'cadence' => 'As needed; month-end',
                'steps' => [
                    [
                        'who' => 'Analyst',
                        'when' => 'When researching an order',
                        'what' => 'Find the order by number and review its line items.',
                        'link' => ['accs-order-report', '', null],
                    ],
                    [
                        'who' => 'Analyst',
                        'when' => 'Daily / monthly',
                        'what' => 'Filter daily and monthly summaries by period and SKU.',
                        'link' => ['sales-daily-summary', '', null],
                    ],
                    [
                        'who' => 'Sales ops',
                        'when' => 'As needed',
                        'what' => 'Filter orders by representative and export a CSV.',
                        'link' => ['sales-rep-reporting', '', null],
                    ],
                ],
            ],
            'territory' => [
                'title' => 'Change a sales territory',
                'summary' => 'Maintain the assignments used to match orders to representatives.',
                'cadence' => 'When territories change',
                'steps' => [
                    [
                        'who' => 'Sales ops',
                        'when' => 'Before changing',
                        'what' => 'Check existing assignments for the state and zip code.',
                        'link' => ['sales-rep-territory-assignment', '', null],
                    ],
                    [
                        'who' => 'Sales ops',
                        'when' => 'On change',
                        'what' => 'Create a new assignment or edit the existing one.',
                        'link' => ['sales-territory-new', '', null],
                    ],
                    [
                        'who' => 'Sales ops',
                        'when' => 'After saving',
                        'what' => 'Verify the representative shown for an order in that territory.',
                        'link' => ['sales-rep-reporting', '', null],
                    ],
                ],
            ],
        ],
        'statuses' => [
            'CRM opportunity' => [
                'New Lead',
                'Assigned',
                'Contacted',
                'Qualified Opportunity',
                'Meeting / Demonstration',
                'Proposal / Implementation',
                'Account Activated',
                'First Order',
                'Active Account / Growth',
            ],
            'CRM appointment' => ['Tentative', 'Confirmed'],
        ],
        'other_instructions' => [
            'Existing bookmarks' => 'Existing report and territory addresses continue to work. The previous Sales & Order Reporting address, /sales-reporting/, still lists the reports.',
            'Exports' => '**Sales Rep Reporting** and its UAT version export CSV files. The ACCS Order Report and the daily and monthly summaries do not have export buttons.',
            'Printing this guide' => 'Select **Print / save as PDF** in the contents to print or save this guide.',
        ],
        'troubleshooting' => [
            [
                'A Sales card is missing',
                'Your role may not have Read permission for that page. The CRM cards require Contacts List Read permission. Ask a site administrator about permissions.',
            ],
            [
                'CRM reports an existing contact or conflicting matches',
                'Open the matching contacts listed on the Leads page. Correct the phone or email if you entered it incorrectly.',
            ],
            ['CRM scan text is not supported', 'Paste LM badge text or vCard text, or choose Manual entry.'],
            [
                'CRM save failed',
                'Review the message and try again. Lead form entries are retained after a failed save.',
            ],
            ['An appointment is marked Tentative', 'Open My Day and select Retry under Pending saves.'],
            [
                'An order cannot be found',
                'Check the full order number, including leading zeros, and make sure you are using the correct environment.',
            ],
            [
                'A daily or monthly summary is empty or out of date',
                'Clear the filters and check the update time. If expected data is still missing, ask IT to check the scheduled summary jobs.',
            ],
            ['Refresh data is not visible', 'Refreshing requires Update permission for Sales Reporting.'],
            [
                'An order has no sales rep',
                'Check that the order has a Company ID. Then check Sales Rep Territory Assignment for the billing state and zip code, or a statewide All assignment.',
            ],
            ['Anything else', 'Contact a site administrator or open a Support request.'],
        ],
    ];
    $manual['page_index'] = $pageIndex;
    $manual['page_guide'] = [
        'sales' => [
            'purpose' => 'Find every Sales function in one place.',
            'who' => 'Sales reps, sales operations, and analysts',
            'screens' => [
                '**CRM — GoHighLevel**: My Day, Leads, Opportunities, Log Interaction, and GoHighLevel Mapping.',
                '**Sales & Order Reporting**: ACCS Order Report, Daily Sales Summary, Monthly Sales Summary, and Sales Rep Reporting.',
                '**UAT / Test Systems**: test versions of the order and sales rep reports.',
                '**Sales Territories**: Sales Rep Territory Assignment.',
                '**User Guide**: this guide.',
            ],
            'analyze' => [
                '1. Open the Operations home page and expand **Sales**, or select **Sales** in the left menu.',
                '2. Choose a card to open that page directly. The Sales section shows only the pages your role can access.',
                '3. Use **Back to Sales** on a list page to return to the expanded Sales section on the home page. Detail pages return to their list.',
            ],
        ],
        'sales-crm' => [
            'purpose' => 'Plan your day using appointments, follow-up tasks, and new leads. This CRM is a prototype with sample records and a simulated GoHighLevel connection.',
            'who' => 'Sales reps',
            'screens' => [
                '**Today’s appointments**: appointments for the current day in Central time. A **Tentative** label means the appointment still needs confirmation.',
                '**Overdue tasks** and **Upcoming tasks**: incomplete tasks. Tasks due today appear under Upcoming tasks.',
                '**Leads needing attention**: opportunities in the **New Lead** stage.',
                '**Pending saves**: tentative appointments waiting to be confirmed.',
                '**Recent activity**: up to eight of the most recent logged interactions.',
            ],
            'analyze' => [
                '1. Expand **Sales** on the Operations home page and select **My Day** under **CRM — GoHighLevel**.',
                '2. Review today’s appointments and select a contact name to see the account before the meeting.',
                '3. Work through overdue tasks. Select **Mark done** next to a task when it is finished, or open the related opportunity and select **Update opportunity**.',
                '4. Open each lead under **Leads needing attention** and record the next step.',
                '5. If **Pending saves** lists an item, select **Retry** once you are ready to confirm it. Retrying confirms the tentative appointment without creating another one.',
                '6. Open **Leads** to find a contact, or select **Create lead** to add one.',
            ],
            'actions' => [
                'Use the CRM tabs to move between **My Day**, **Leads**, **Opportunities**, **Interactions**, and **GoHighLevel Mapping**. Blue marks viewing, green marks creating, and amber marks updating.',
                'After a successful save, select **Undo** in the confirmation message to reverse the most recent saved change.',
            ],
        ],
        'sales-crm-leads' => [
            'purpose' => 'Find an existing contact or capture a new lead.',
            'who' => 'Sales reps',
            'screens' => [
                'Search box and matching contacts, including a label for shared Wells contacts.',
                'Capture modes: **Badge scan**, **Business card**, and **Manual entry**.',
            ],
            'analyze' => [
                '1. Enter a name, company, email, or phone number in **Search contacts** and select **Search**. Clear the search and submit again to list all contacts.',
                '2. If the person already exists, select their name to open the contact.',
                '3. To add someone new, select **Create lead**. Use **Manual entry**, or choose another capture mode. For **Badge scan**, paste LM badge text in the format LM://badge|event|first|last|company. For **Business card**, paste vCard text. Select **Apply scanned details**. These modes read pasted text; they do not use the camera.',
                '4. For practice, select **Try sample badge** or **Try sample card**, then **Apply scanned details**. Badge data does not include an email or phone, so add one before saving.',
                '5. For **Manual entry**, which opens by default, type the details directly. **First name** and **Last name** are required, plus at least an **Email** or **Phone**.',
                '6. Optionally enter the clinic or company, business type, and company description. Choose the **Lead source**, check the **Event**, and set **Next follow-up** if you want a follow-up task.',
                '7. Review every field and select **Create lead**. The portal checks the phone number first, then the email, for an existing contact.',
                '8. A new lead opens its contact page. The portal also creates an opportunity in **New Lead**, a company if you entered one, and a follow-up task if you chose a date.',
            ],
            'actions' => [
                'If a duplicate or conflict is reported, open the matching contact shown on the page. Correct the entered phone or email if it was wrong. Conflicting contacts are never merged automatically.',
                '**Simulate a failed save**, under **Testing options**, is for testing. The lead form keeps your entries so you can clear the checkbox and save again.',
            ],
        ],
        'sales-crm-contact' => [
            'purpose' => 'Review one contact, their company, opportunities, open tasks, and interaction history.',
            'who' => 'Sales reps',
            'screens' => [
                '**Contact and account**: email, phone, contact owner, business type, company description, source, and followers.',
                '**Opportunities**: each opportunity’s stage and owner.',
                '**Next actions**: incomplete tasks and due dates.',
                '**Interaction history**: logged interactions, newest first.',
            ],
            'analyze' => [
                '1. Open **Leads**, search for the person, and select their name. You can also select a contact from **My Day**.',
                '2. Review the account and previous interactions before contacting the person.',
                '3. Select **View** to read an opportunity, or **Edit** to update its stage or tasks.',
                '4. Select **Log interaction** to record a call, email, or meeting for this contact. Select **+ Task** next to an opportunity to create a follow-up task.',
            ],
            'actions' => [
                'The contact page is read-only.',
                'A **Shared Wells contact** can be viewed. Its owner, followers, tags, and source remain unchanged, and the prototype blocks creating an opportunity for that contact.',
            ],
        ],
        'sales-crm-opportunities' => [
            'purpose' => 'Review the NutraAxis sales pipeline as a list or a board.',
            'who' => 'Sales reps and sales managers',
            'screens' => [
                'Filters for **Stage**, **Source**, and **Display**.',
                '**List**: opportunity, stage, source, owner, next action, and separate **View** and **Edit** buttons.',
                '**Board**: one column per pipeline stage.',
            ],
            'analyze' => [
                '1. Open **Opportunities** in the CRM.',
                '2. Choose a **Stage**, a **Source**, or both. Choose **All stages** and **All sources** to see the full pipeline.',
                '3. Choose **List** or **Board** under **Display**, then select **Apply filters**.',
                '4. Select **View** or the opportunity name to read it. Select **Edit** to change it.',
            ],
        ],
        'sales-crm-opportunity' => [
            'purpose' => 'Update a deal and manage its follow-up plan.',
            'who' => 'Sales reps',
            'screens' => [
                '**View details**: read-only stage, value, expected close, opportunity type, owners, follow-up plan, and interaction history.',
                '**Update opportunity**: edit the deal and mark tasks done. **Create task**: add a follow-up task.',
            ],
            'analyze' => [
                '1. Open the opportunity from **Opportunities**, **My Day**, or the contact page, then select **Update opportunity**.',
                '2. Choose the current **Stage**. Enter the **Value** as a whole number, choose **Expected close**, and select an **Opportunity type**: Provider, Platform, Distribution, International, or White label.',
                '3. Select **Save changes** to save and return to the read-only details, or select **Cancel** to discard the changes.',
                '4. To add a task, select **Create task**, enter a description in **To-do**, choose a **Due date**, and select **Create task**.',
                '5. When a task is finished, open **Update opportunity** and select **Mark done**. The task remains in the plan marked Done.',
                '6. Select **Log interaction** to record an interaction linked to this opportunity.',
            ],
            'actions' => ['The contact owner and the opportunity owner are separate and are displayed for reference.'],
        ],
        'sales-crm-interact' => [
            'purpose' => 'Record a conversation and optionally create a follow-up task or appointment.',
            'who' => 'Sales reps',
            'screens' => ['Contact, channel, outcome, notes, follow-up task, and appointment fields.'],
            'analyze' => [
                '1. Select **Log interaction** on a contact or opportunity, or open the **Interactions** tab and choose a **Contact**. Start from the opportunity if the follow-up should appear in that opportunity’s Plan.',
                '2. Choose a **Channel**: In person, Online meeting, Phone, or Email.',
                '3. Choose an **Outcome**: Interested, Follow up, No answer, or Not a fit.',
                '4. Add **Notes** if needed.',
                '5. To create a follow-up, expand **Add a follow-up task or appointment** and fill in both **Follow-up task** and **Follow-up due**. The task is created only when both fields are present.',
                '6. To book an appointment, expand **Add a follow-up task or appointment** and enter the date and time in **Appointment** using Central time. Select **Save appointment as tentative / offline** to practice confirming it later from My Day.',
                '7. Select **Save interaction**. The portal records the rep and time automatically and opens the contact page.',
            ],
            'actions' => [
                'Logging an interaction does not change the opportunity stage. Update the stage on the opportunity itself.',
                'An appointment is a booking and does not mean the visit took place.',
                '**Simulate a failed save**, under **Testing options**, tests a failed save. If an interaction fails, the form keeps your entries so you can save again.',
            ],
        ],
        'sales-crm-mapping' => [
            'purpose' => 'See which GoHighLevel fields correspond to the Sales CRM fields in the planned integration.',
            'who' => 'Sales operations, administrators, and reviewers',
            'screens' => [
                'A table with **Sales UI**, **GoHighLevel**, and **Notes** columns.',
                '**Reset synthetic records** button.',
            ],
            'analyze' => [
                '1. Open the **GoHighLevel Mapping** tab in the CRM.',
                '2. Find the CRM field in the **Sales UI** column and read the corresponding GoHighLevel field and notes.',
                '3. Use the notes to check special rules, such as matching contacts by phone before email and keeping shared Wells contacts unchanged.',
                '4. To restart practice with the original sample data, select **Reset synthetic records**. This immediately deletes all changes made in the prototype store.',
            ],
            'actions' => ['This page is a reference. It does not edit mappings or send data to GoHighLevel.'],
        ],
        'sales-reporting' => [
            'purpose' => 'Open only the Sales and order reports. This is the existing reporting address, which still works for bookmarks.',
            'who' => 'Sales operations and analysts',
            'screens' => ['Production reports and, separately, UAT / Test Systems reports.'],
            'analyze' => [
                '1. Open **Sales** and go to **Sales & Order Reporting**, or use a bookmark to /sales-reporting/.',
                '2. Choose **ACCS Order Report** to look up an individual order, **Daily Sales Summary** or **Monthly Sales Summary** to review quantities sold, or **Sales Rep Reporting** to see which rep matches each order.',
                '3. Select **Back to Sales** to return to the Sales section on the Operations home page.',
            ],
        ],
        'accs-order-report' => [
            'purpose' => 'Browse recent Adobe Commerce (ACCS) production orders or find a specific order.',
            'who' => 'Sales operations and analysts',
            'screens' => [
                '**Order number** search.',
                'Connection status, total number of orders, and the environment.',
                'Recent orders with order number, date, status, customer, total, and item quantity.',
            ],
            'analyze' => [
                '1. Open **Sales → ACCS Order Report**.',
                '2. To find a known order, enter the full order number, including leading zeros (for example, 000000062), and select **View Order Detail**.',
                '3. To browse, review the recent orders. They are listed newest first. Select a column heading to sort; select it again to reverse the order.',
                '4. Select **View** on a row to open the order detail.',
                '5. Reload the page in your browser to retrieve the latest recent orders from Adobe Commerce.',
            ],
            'actions' => [
                'This report is read-only and does not have a CSV export. Use **Sales Rep Reporting** to export orders.',
            ],
        ],
        'sales-order-detail' => [
            'purpose' => 'Review the customer, shipping, payment, totals, and products for one ACCS order.',
            'who' => 'Sales operations and analysts',
            'screens' => [
                'Order number, date, status, store, and environment.',
                '**Customer**: name, email, shipping method, and payment method.',
                '**Ship to**: shipping address.',
                '**Totals**: subtotal, shipping, tax, discount if any, and grand total.',
                'Line items: SKU, product, type, quantity ordered, quantity shipped, unit price, and row total.',
            ],
            'analyze' => [
                '1. Open an order from **ACCS Order Report** or **Sales Rep Reporting**.',
                '2. Check the environment shown under the order number to confirm whether the order is production or UAT.',
                '3. Compare **Qty ordered** with **Qty shipped** to see which items remain unshipped. Select a line-item column heading to sort the items.',
                '4. Use the back link at the top to return to the report you opened the order from.',
            ],
            'actions' => [
                'Opening an order from Sales Rep Reporting shows the same order detail and returns to Sales Rep Reporting.',
            ],
        ],
        'sales-daily-summary' => [
            'purpose' => 'Review the quantity of each SKU sold per day.',
            'who' => 'Sales operations, planning, and analysts',
            'screens' => [
                'Filters for **Summary date** and **SKU contains**.',
                'Up to 500 rows with date, SKU, SKU name, description, quantity sold, and the time the summary was captured.',
            ],
            'analyze' => [
                '1. Open **Sales → Daily Sales Summary**.',
                '2. Choose a **Summary date**, or leave **All dates**.',
                '3. Enter all or part of a SKU in **SKU contains** to narrow the results.',
                '4. Select **Apply Filters**. Select **Clear** to remove the filters.',
                '5. Select a column heading to sort, for example by quantity sold to find the best-selling products.',
                '6. Check the capture time if the data looks old. The summary is populated nightly from ACCS orders using the US Central sales date.',
            ],
            'actions' => [
                'This report shows quantities, not revenue. If 500 rows are shown, narrow the filters to see other rows.',
                'This page has no export button. **Sales Rep Reporting** provides CSV export at the order level.',
            ],
        ],
        'sales-monthly-summary' => [
            'purpose' => 'Review monthly quantities sold by SKU for trend analysis and forecasting.',
            'who' => 'Sales operations, planning, and finance',
            'screens' => [
                'Filters for **Month** and **SKU contains**.',
                'Up to 500 rows with month, SKU, total quantity, and last updated time.',
            ],
            'analyze' => [
                '1. Open **Sales → Monthly Sales Summary**.',
                '2. Choose a **Month**, or leave **All months** to compare months.',
                '3. Enter all or part of a SKU and select **Apply Filters**. Select **Clear** to reset.',
                '4. Sort by a column heading to compare quantities or follow one SKU across months.',
                '5. Check the last updated time. Monthly totals are built from daily sales by a weekly background job, so recent daily sales may not yet appear here.',
            ],
            'actions' => ['This page has no export button.'],
        ],
        'sales-rep-reporting' => [
            'purpose' => 'See which sales representative is associated with each synced ACCS order.',
            'who' => 'Sales operations, sales managers, and analysts',
            'screens' => [
                '**Last data refresh**, source environment, and automatic schedule.',
                'Filters for search, sales rep, status, date range, and rows per page.',
                'Order ID, date, amount, item subtotal, status, sales rep, company details, purchaser, and shipping state and zip.',
            ],
            'analyze' => [
                '1. Open **Sales → Sales Rep Reporting** and check **Last data refresh**. Production syncs hourly.',
                '2. Enter an order number, purchaser, company, or email in **Search**. Optionally choose a **Sales rep** and **Status**, and set **Date from** and **Date to**.',
                '3. Choose **Rows per page** (25, 50, 100, 250, or 500; default 50) and select **Apply Filters**. Select **Clear** to reset.',
                '4. Select a column heading to sort the displayed orders.',
                '5. Select an **Order ID** to open the order detail. Use **Back to Sales Rep Reporting** to return.',
                '6. If an order has no sales rep, check whether it has a Company ID and whether its billing state and zip match a territory assignment.',
            ],
            'actions' => [
                '**Refresh:** select **Refresh data** and confirm. The sync can take several minutes. Wait for the success message, then reapply any filters you need. Refreshing requires Update permission for Sales Reporting.',
                '**Export:** apply the filters and sorting you want, then select **Export CSV**. The download uses the applied filters and contains up to 5,000 orders. Narrow the date range if you need a smaller file.',
            ],
        ],
        'accs-order-report-uat' => [
            'purpose' => 'Look up Adobe Commerce stage orders for user acceptance testing (UAT).',
            'who' => 'Testers, sales operations, and analysts',
            'screens' => [
                'The same search and order list as the production ACCS Order Report, with **(UAT)** in the page title.',
            ],
            'analyze' => [
                '1. Open **Sales** and select **ACCS Order Report (UAT)** under **UAT / Test Systems**.',
                '2. Enter a test order number and select **View Order Detail**, or select **View** on a recent test order.',
                '3. Confirm the order detail shows **Sales · UAT**.',
                '4. Use the back link to return to the UAT report.',
            ],
            'actions' => ['Use production reports for actual customer orders and business reporting.'],
        ],
        'sales-rep-reporting-uat' => [
            'purpose' => 'Test sales representative matching with Adobe Commerce stage orders.',
            'who' => 'Testers and sales operations',
            'screens' => [
                'The same filters, columns, refresh, and export controls as production Sales Rep Reporting.',
                'Source **stage** and automatic schedule off.',
            ],
            'analyze' => [
                '1. Open **Sales → Sales Rep Reporting (UAT)** under **UAT / Test Systems**.',
                '2. If the data is missing or old, select **Refresh data** and confirm. UAT data updates only when someone refreshes it manually.',
                '3. Apply filters, open an order, or select **Export CSV** as you would in production.',
                '4. Check the territory assignment if a test order shows an unexpected representative.',
            ],
            'actions' => [
                'Territory assignments are read from the same territory table used by production Sales Rep Reporting. Changing an assignment affects both reports.',
            ],
        ],
        'jazz-order-report' => [
            'purpose' => 'Planned report for Jazz OMS production orders and line items.',
            'who' => 'Sales operations and analysts',
            'screens' => ['This report is not available yet and is hidden from the Sales hub and menus.'],
            'analyze' => ['Use **ACCS Order Report** to look up customer orders and their line items.'],
        ],
        'jazz-order-report-uat' => [
            'purpose' => 'Planned report for Jazz OMS test orders and line items.',
            'who' => 'Testers and sales operations',
            'screens' => ['This report is not available yet and is hidden from the Sales hub and menus.'],
            'analyze' => ['Use **ACCS Order Report (UAT)** to look up test orders.'],
        ],
        'sales-rep-territory-assignment' => [
            'purpose' => 'Assign sales representatives to states and zip codes for Sales Rep Reporting.',
            'who' => 'Sales operations',
            'screens' => [
                'Filters for state, representative, and free-text search.',
                'State, zip code, county, representative, previous representative, and date modified.',
            ],
            'analyze' => [
                '1. Open **Sales → Sales Rep Territory Assignment**.',
                '2. Choose a **State** or **Rep**, or enter text in **Search**, then select **Apply Filters**. Select **Clear** to show all assignments.',
                '3. Select a column heading to sort the list.',
                '**Matching:** an order with a Company ID is matched using its billing state and zip code. An exact zip code takes priority. If there is no exact match, the statewide assignment with zip code **All** is used. County is stored for reference and does not change this matching. If several assignments match the same state and zip, the first one in county order is used.',
            ],
            'actions' => [
                '**New assignment**, **Edit**, and **Delete** appear only when your role has the corresponding Create, Update, or Delete permission.',
            ],
        ],
        'sales-territory-new' => [
            'purpose' => 'Create a territory assignment.',
            'who' => 'Sales operations with Create permission',
            'screens' => ['Required fields: **State**, **Zip Code**, **County**, and **Rep**.'],
            'analyze' => [
                '1. Search the territory list to check whether the area already has an assignment.',
                '2. Select **New assignment**.',
                '3. Choose the **State**.',
                '4. Enter a zip code, such as 75035, or enter **All** for statewide coverage.',
                '5. Enter the **County**, such as Collin, or enter **All** for a statewide assignment.',
                '6. Enter the sales representative’s name in **Rep**, using the same spelling as existing assignments.',
                '7. Select **Create assignment**. Select **Cancel** to return without saving.',
                '8. Open **Sales Rep Reporting** and check an order in that area to verify the representative.',
            ],
        ],
        'sales-territory-edit' => [
            'purpose' => 'Change an existing territory or reassign it to another representative.',
            'who' => 'Sales operations with Update permission',
            'screens' => [
                'The current state, zip code, county, and representative.',
                'The previous representative and modification date, if the representative has changed before.',
            ],
            'analyze' => [
                '1. Find the assignment in **Sales Rep Territory Assignment** and select **Edit**.',
                '2. Change the fields you need. To reassign the territory, replace the name in **Rep**.',
                '3. Select **Save changes**. If you changed the representative, the portal stores the former representative as **Previous rep**.',
                '4. If the portal reports that an assignment already exists for the same state, zip, and county, cancel and edit that existing assignment.',
            ],
        ],
        'sales-territory-delete' => [
            'purpose' => 'Remove a territory assignment that is no longer needed.',
            'who' => 'Sales operations with Delete permission',
            'screens' => ['**Delete** action on each row of the territory list.'],
            'analyze' => [
                '1. Find the assignment and check its state, zip code, county, and representative.',
                '2. Select **Delete**.',
                '3. Confirm **Delete this territory assignment?** to remove it, or cancel to keep it.',
                '4. Confirm the message **Territory assignment deleted.** appears and check the list.',
                '5. Review affected orders in **Sales Rep Reporting**. Those orders will use the statewide assignment if one exists; otherwise they may have no representative.',
            ],
            'actions' => [
                'To hand a territory to another representative and keep a record of the previous one, edit the assignment instead of deleting it.',
            ],
        ],
    ];

    require_once dirname(__DIR__) . '/sales-crm-ghl.php';
    if (sales_crm_is_live()) {
        $manual['intro'] = 'The **Sales** hub brings together customer relationship management (CRM), order and sales reporting, and sales rep territories. The CRM displays records from the **NutraAxis – Opportunities** pipeline in GoHighLevel. GoHighLevel remains the system of record. The portal CRM is currently read-only; create and update records in GoHighLevel. The reporting and territory pages use portal and Adobe Commerce data.';
        $manual['golden_rules'][0] = '**Make CRM changes in GoHighLevel.** Reload the portal page to see the latest records.';
        $manual['golden_rules'][1] = '**Keep customer information confidential.** The CRM shows contacts associated with the NutraAxis opportunities pipeline.';
        $manual['roles'][0]['does'] = 'Uses NutraAxis Sales to review leads, opportunities, tasks, appointments, and interactions.';
        $manual['rhythm'][1]['what'] = 'Log the interaction and any next action in GoHighLevel.';
        $manual['workflows']['lead'] = [
            'title' => 'Review a lead and its follow-up',
            'summary' => 'Find a contact and review the related GoHighLevel records.',
            'cadence' => 'Daily',
            'steps' => [
                ['who' => 'Sales rep', 'when' => 'Start', 'what' => 'Search for the contact.', 'link' => ['sales-crm-leads', '', null]],
                ['who' => 'Sales rep', 'when' => 'After finding the contact', 'what' => 'Open the contact and review its opportunities.', 'link' => ['sales-crm-contact', '', null]],
                ['who' => 'Sales rep', 'when' => 'Before contacting the person', 'what' => 'Review previous interactions.', 'link' => ['sales-crm-interact', '', null]],
                ['who' => 'Sales rep', 'when' => 'As the deal progresses', 'what' => 'Review the opportunity stage and follow-up plan.', 'link' => ['sales-crm-opportunity', '', null]],
            ],
        ];
        $replace = [
            'CRM reports an existing contact or conflicting matches' => ['A contact is missing', 'The CRM lists contacts that have an opportunity in the NutraAxis – Opportunities pipeline. Check the contact and its opportunity in GoHighLevel.'],
            'CRM scan text is not supported' => ['CRM cannot load GoHighLevel records', 'Wait a moment and reload the page. If the error continues, contact an administrator to check the GoHighLevel CRM connection.'],
            'CRM save failed' => ['Create or Edit buttons are missing', 'The portal CRM is read-only. Create and update leads, opportunities, tasks, and interactions in GoHighLevel.'],
            'An appointment is marked Tentative' => ['An appointment is marked Tentative', 'Check the appointment in GoHighLevel. A booking does not mean the visit took place.'],
        ];
        foreach ($manual['troubleshooting'] as $i => $row) {
            if (isset($replace[$row[0]])) {
                $manual['troubleshooting'][$i] = $replace[$row[0]];
            }
        }

        $g = &$manual['page_guide'];
        $g['sales-crm']['purpose'] = 'Plan your day using appointments, follow-up tasks, and new leads from GoHighLevel.';
        $g['sales-crm']['screens'] = array_values(array_filter($g['sales-crm']['screens'], static fn(string $v): bool => !str_starts_with($v, '**Pending saves**')));
        $g['sales-crm']['analyze'] = [
            '1. Expand **Sales** on the Operations home page and select **My Day** under **CRM — GoHighLevel**.',
            '2. Review today’s appointments and select a contact name to see the account before the meeting.',
            '3. Select an overdue or upcoming task to open its opportunity. Complete tasks in GoHighLevel.',
            '4. Open each lead under **Leads needing attention** to review it.',
            '5. Open **Leads** to find a contact.',
        ];
        $g['sales-crm']['actions'] = ['Use the CRM tabs to move between **My Day**, **Leads**, **Opportunities**, **Interactions**, and **GoHighLevel Mapping**. All CRM records in the portal are view only.'];

        $g['sales-crm-leads'] = [
            'purpose' => 'Find contacts associated with NutraAxis opportunities in GoHighLevel.',
            'who' => 'Sales reps',
            'screens' => ['Search box and matching contacts, including a label for shared Wells contacts.'],
            'analyze' => [
                '1. Enter a name, company, email, or phone number in **Search contacts** and select **Search**. Clear the search and submit again to list all contacts.',
                '2. Select the contact name or **View** to open the contact.',
                '3. To add a new lead, create it in GoHighLevel.',
            ],
        ];
        $g['sales-crm-contact']['analyze'] = [
            '1. Open **Leads**, search for the person, and select their name. You can also select a contact from **My Day**.',
            '2. Review the account and previous interactions before contacting the person.',
            '3. Select **View** to read an opportunity.',
        ];
        $g['sales-crm-contact']['actions'] = [
            'The contact page is read-only.',
            'A **Shared Wells contact** is labeled when its GoHighLevel tags identify it as a Wells contact.',
        ];
        $g['sales-crm-opportunities']['screens'][1] = '**List**: opportunity, stage, source, owner, next action, and **View**.';
        $g['sales-crm-opportunities']['analyze'][3] = '4. Select **View** or the opportunity name to read it.';
        $g['sales-crm-opportunity'] = [
            'purpose' => 'Review a deal and its follow-up plan.',
            'who' => 'Sales reps',
            'screens' => ['**View details**: stage, status, value, expected close, opportunity type, source, event, owners, follow-up plan, and interaction history.'],
            'analyze' => [
                '1. Open the opportunity from **Opportunities**, **My Day**, or the contact page.',
                '2. Review the opportunity details, including the separate contact owner and opportunity owner.',
                '3. Review the follow-up plan and interaction history. GoHighLevel stores these on the contact, so opportunities for the same contact show the same tasks and interactions.',
                '4. To change the deal, update it in GoHighLevel and reload the portal page.',
            ],
        ];
        $g['sales-crm-interact'] = [
            'purpose' => 'Review Sales Activity records from GoHighLevel.',
            'who' => 'Sales reps',
            'screens' => ['Interaction history with date, contact, activity type, topic, and notes.'],
            'analyze' => [
                '1. Open **Interactions** to see recent activity for NutraAxis contacts.',
                '2. Open a contact or opportunity to see the interactions associated with that contact.',
                '3. To record a new interaction, add it in GoHighLevel.',
            ],
            'actions' => ['An appointment is a booking and does not mean the visit took place.'],
        ];
        $g['sales-crm-mapping'] = [
            'purpose' => 'See which GoHighLevel fields supply the Sales CRM screens.',
            'who' => 'Sales operations, administrators, and reviewers',
            'screens' => ['A table with **Sales UI**, **GoHighLevel**, and **Notes** columns.'],
            'analyze' => [
                '1. Open the **GoHighLevel Mapping** tab in the CRM.',
                '2. Find the CRM field in the **Sales UI** column and read the corresponding GoHighLevel field and notes.',
            ],
            'actions' => ['This page is a reference. It does not edit mappings or send data to GoHighLevel.'],
        ];
        unset($g);
    }

    return $manual;
}
