# SmartGym Operations User's Manual

## 1. Purpose

SmartGym Operations is a web-based system for managing gym members, memberships, attendance, payments, operating schedules, notifications, concerns, and RFID check-ins.

The system has three user roles:

- **Admin** - manages gym operations, system settings, team accounts, and records.
- **Staff** - assists with members, attendance, memberships, payments, and concerns.
- **Member** - views personal records and submits requests or concerns.

Access to features depends on the signed-in role and account status.

## 2. Before Using the System

- Use a supported, updated browser such as Chrome, Edge, or Firefox.
- Enter the system URL provided by the gym.
- Sign in with an active account.
- Keep login credentials private.
- Members must have an active account and active membership when using member check-in.
- Staff should confirm a member's identity before making account changes.

## 3. Signing In and Signing Out

### Sign in

1. Open the system URL.
2. Select **Login**.
3. Enter the registered email and password.
4. Select **Sign in**.

The system opens the dashboard assigned to the account role.

### Sign out

1. Open the account or sidebar menu.
2. Select **Log out**.
3. Confirm sign-out if requested.

## 4. Password and Profile

### Update profile

1. Open **Profile**.
2. Select **Edit**.
3. Update permitted account details.
4. Save the changes.

### Change password

1. Open **Profile**.
2. Open the password option.
3. Enter the current password and a new password.
4. Confirm and save.

### Email verification when signing up

Before submitting an online application:

1. Complete the member application form with your name, contact details, email, and password.
2. Continue to email verification and enter the six-digit code sent to that email. The code expires after 10 minutes.
3. Verifying your email submits the application for Staff or Admin review.
4. The account is created after the application is approved.

### Password recovery

If you cannot sign in, open **Forgot your password?** on the login page and request a reset link. Open the link sent to your email and choose a new password before the link expires. Staff do not issue password reset codes.

## 5. Dashboards

### Admin dashboard

The Admin dashboard may show:

- Today's check-ins
- Active memberships
- Total members
- Revenue or payment totals
- Attendance trends
- Gym occupancy
- Pending requests or alerts
- Recent activity

Use the dashboard links or sidebar to open management pages.

### Staff dashboard

The Staff dashboard provides access to daily operations, including attendance, memberships, payments, members, concerns, schedules, and notifications.

### Member dashboard

The Member dashboard provides access to personal:

- Membership details
- Payment records
- Attendance history
- Notifications
- Concerns
- Operating schedules

## 6. Admin and Staff Procedures

## 6.1 Members

### View and search members

1. Open **Members**.
2. Search or filter the member directory.
3. Select a member to view details.

### Create a member

1. Open **Members**.
2. Select **Create member** or **Add member**.
3. Enter required personal and account details.
4. Save.

### Review online applications

1. Open **Members → Online applications**.
2. Select an application.
3. Review the submitted information.
4. Approve or reject the application according to gym policy.

Approval creates the applicable member account/profile. A member should verify the account and sign-in process after approval.

### Update or deactivate a member

1. Open the member record.
2. Select edit or status/change-status.
3. Enter or confirm the change.
4. Save.

Admin may also delete records when permitted by the system and gym policy. Deletion should only be used after confirmation and, where required, database backup.

## 6.2 Membership Plans

### Create or update a plan

1. Open **Membership plans**.
2. Select **Create** or select an existing plan.
3. Enter the plan name, duration, price, description, and status.
4. Save.

Changing a plan normally does not rewrite the historical plan snapshot on existing memberships.

### Activate or assign a membership

1. Open **Memberships**.
2. Select **Assign membership**.
3. Select the member and plan.
4. Enter the start date or renewal information required by the form.
5. Confirm and save.

If assignment requires payment, record the associated payment according to the gym's procedure.

### Review membership requests

1. Open **Membership requests**.
2. Select a pending purchase or renewal request.
3. Review the member and requested plan.
4. Approve or reject the request.

## 6.3 Payments

### Record a payment

1. Open **Payments**.
2. Select **Record payment** or **Create**.
3. Select the member/membership.
4. Enter amount, method, date, reference if applicable, and notes.
5. Save.

Confirm payment details before saving. System payment records represent operator-confirmed payment entries and are not proof that an external online processor completed a transaction.

### View, search, or export payments

1. Open **Payments**.
2. Search or filter by member, method, and date.
3. Select a payment to view its details or receipt.
4. Use **Download PDF** when an exported payment report is needed.

## 6.4 Attendance

### Staff check-in

1. Open **Attendance**.
2. Select **Check in**.
3. Find and select the member.
4. Confirm the check-in.

The member must have an active account and active membership covering the current date.

### Staff check-out

1. Open **Attendance**.
2. Find the member's open attendance record.
3. Select **Check out**.
4. Confirm.

### Correct attendance

1. Open the attendance record.
2. Select **Edit**.
3. Enter corrected timestamps and the required reason.
4. Save.

The original record should remain available for audit purposes.

### Occupancy

- Open attendance sessions determine current occupancy.
- Capacity warnings appear when configured occupancy is reached or exceeded.
- A warning does not automatically block check-in.

## 6.5 RFID

RFID can be used for entry/exit attendance and access-control workflows:

1. Confirm the RFID device is powered, connected to Wi-Fi, and able to reach the server.
2. Open the applicable member record.
3. Start or use RFID card enrollment.
4. Present the card/tag to the assigned reader.
5. Confirm and save the card UID association.
6. Test entry and exit scans.

Rules:

- Keep RFID device credentials private.
- Do not use one card for another member unless deliberately reassigning it through authorized procedures.
- If a card is lost or replaced, update/remove the old RFID association.
- If a scan fails, check Wi-Fi, server access, device token, reader power/connection, and the device logs.

## 6.6 Concerns

### Review and respond

1. Open **Concerns**.
2. Select a concern.
3. Review the category and description.
4. Add a response and update the status.
5. Save.

Members are notified of updates.

## 6.7 Operating schedules and closures

### Admin schedule management

1. Open **Operating schedules**.
2. Configure open intervals for each weekday.
3. Save and confirm no overlapping intervals are entered.

### Publish a gym closure

1. Open **Gym closures**.
2. Select **Create**.
3. Enter closure dates/times and announcement details.
4. Save/publish.

Review active closures and update or remove outdated announcements.

## 6.8 Notifications

1. Open **Notifications**.
2. Select a notification to view related information.
3. Mark it read or delete it when appropriate.

Notifications are role/account-specific.

## 6.9 Admin settings

Admin may manage:

- Gym information
- Maximum gym capacity
- RFID device setup
- Team accounts and roles
- Operating schedules
- Gym closures
- Activity logs

Only authorized users should change team access or system settings.

## 7. Member Procedures

### Create an account application

1. Open **Create account**.
2. Enter the requested personal/account information.
3. Submit.
4. Ask the front desk to review the application.

Pending applications may expire according to system rules.

### Request membership purchase or renewal

1. Sign in as Member.
2. Open **Plans**.
3. Select a plan.
4. Submit a purchase or renewal request.
5. Track the request under **Membership requests**.

### Member check-in/check-out

1. Open **Attendance**.
2. Select **Check in**.
3. Check out later using **Check out** on the open attendance record.

This requires an active account and active membership. Staff/RFID check-in may also be used according to gym policy.

### Submit a concern

1. Open **Concerns**.
2. Select **Create concern**.
3. Choose the category.
4. Enter the issue details.
5. Submit.

Use **View** or the concern record to read staff responses and add replies as permitted.

When resolved, a member may rate the concern once and add optional feedback.

### View payments and receipts

1. Open **Payments**.
2. Select a payment.
3. Use the receipt/print option when needed.

## 8. Notifications and Scheduled Processing

The system may generate:

- Membership reminders
- Concern/status updates
- Membership request updates
- Gym closures and other operational notices

For scheduled reminders and closing open sessions at closing time, the Laravel scheduler must be running on the server.

## 9. Troubleshooting

### Cannot sign in

- Confirm the email/password and account status.
- Reset the password through the authorized process.
- Ask Admin/Staff to verify that the account is active.

### Member check-in is rejected

- Confirm the account is active.
- Confirm the membership is active and covers today.
- Verify operating/closure conditions and gym policy.

### Payment or membership record is missing

- Check filters and search terms.
- Ask authorized staff to review the record.
- Do not create duplicate records until an existing entry is verified.

### RFID card does not work

- Confirm the card is enrolled and assigned to the correct member.
- Check device power and Wi-Fi.
- Check server reachability and device token.
- Check reader connections and ESP32 logs.
- Re-enroll or replace the card only after verifying the old card/member association.

### Page or asset appears outdated

- Refresh/reload the page.
- Hard refresh the browser.
- Clear site cache or use a private window.
- If only production is affected, verify the latest assets were deployed and the browser is loading the current compiled CSS/JavaScript.

## 10. Security and Data Handling

- Use strong passwords and do not share accounts.
- Sign out from shared devices.
- Give Admin/Staff access only to authorized personnel.
- Protect RFID device tokens and Wi-Fi credentials.
- Do not commit secrets or production credentials to source control.
- Back up the database before major changes or deletions.
- Follow gym privacy and record-retention policies.

