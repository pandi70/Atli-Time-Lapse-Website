# ATLI India CRM: Central Admin manual (Phase 1)

This guide covers the CRM in the admin panel at `https://<your-domain>/admin`. Website management (products, pages, enquiries) works as before. The CRM lives under the **CRM** section of the sidebar.

---

## 1. Signing in and staying secure

- **Sign in** at `/admin/login`.
  - After 5 wrong attempts in a minute, sign-in is blocked for a minute.
- **Idle timeout.** After 30 minutes without activity you are signed out and must sign in again.
  - The time is set by `CRM_IDLE_TIMEOUT_MINUTES` on the server.
- **Two-factor sign-in (recommended for Central Admin).**
  - Turn it on in **My Profile → Two-factor authentication → Set up two-factor**.
  - Add the key to Google Authenticator, Microsoft Authenticator or a similar app.
  - Enter the 6-digit code to confirm. From then on, sign-in asks for a code after your password.
  - **Save the 8 recovery codes** shown when you turn it on. Each works once if you lose your phone.
  - You can create new recovery codes, or turn 2FA off, from the same card. Both need your password.
- **Users.** Manage accounts in **Users**:
  - Each user has one role: Central Admin, Internal Sales, Finance / Ops or State Distributor.
  - A distributor user must also be linked to their distributor.
  - Untick **Active** to block someone immediately. Their leads and history stay in place.

| Role | Can see | Can do |
|---|---|---|
| Central Admin | Everything | Everything, including approvals, settings, audit log, reassignment, reopening closed leads |
| Internal Sales | Central (non-distributor) leads | Create/update leads, build and send quotes, upload POs, handle unmatched email |
| Finance / Ops | Won deals only (read-only) | Upload POs |
| State Distributor | Only their own territory's leads | Create leads in their assigned states only; update leads, quotes, POs for their leads; reassign their leads among their own team |

## 2. Daily work: the lead pipeline

**CRM Dashboard** shows open leads by stage, SLA breaches and warnings, follow-ups due today, and pipeline value.

**Leads** lists every enquiry.
- Filter by stage, source, state, owner, SLA status and flags such as non-standard terms.
- Leads arrive automatically from the website quote form and quick-enquiry form.
- Use **New lead** for phone, WhatsApp, email, referral or walk-in enquiries. The same pincode, state and GSTIN checks apply.

On a lead's page you can:
1. **Move the stage.** Stages are: New RFQ → Under Review → (Pending Approval) → Quote Sent → Negotiation → Verbal Confirmation → Order Won. Leads can also go On Hold, Closed Lost or Junk.
   - Closed Lost needs a loss reason and remarks. On Hold needs a re-engagement date. Verbal Confirmation needs a PO follow-up date.
   - Only Central Admin can reopen a closed lead.
2. **Log activity.** Record calls, WhatsApp chats, meetings and notes, and set the next follow-up date.
3. **Email the customer.** Mail is sent from the CRM mailbox with the lead reference in the subject, so replies thread back to the lead automatically.
4. **Reassign.** Change the owner or distributor. A reason is required and is written to the audit log.

**SLA clock.** Each stage has a target in business hours (CRM Settings).
- The clock pauses outside working hours and on holidays.
- Leads turn amber at the warning percentage and red when breached.
- A daily 09:00 digest emails breached leads to the internal alert addresses.

## 3. Quotes

1. On the lead, click **Create quote**.
   - The draft is filled from the lead: buyer, models, quantities and the product price list.
2. **Edit** lines, discount, buyer and shipping details, terms and attachments (product pamphlets).
   - GST is calculated automatically: CGST + SGST within the seller's state, IGST across states.
3. The quote is flagged if it has:
   - **Prices below floor**
   - A **₹0 line**
   - **Changed terms** (compared with the standard T&Cs)
4. **Send.** Review the email and PDF, then send.
   - Sending locks that version, stores an immutable copy and PDF, and moves the lead to Quote Sent.
5. **Revise.** Creates version 2, 3 … and moves the lead to Negotiation / Revision (the 24h revision SLA starts). Sending the revision marks the old version *Superseded*.

**Approval.**
- When Internal Sales or a distributor has a flagged quote, they must **Submit for Central Admin approval**. The lead moves to Pending Approval and the quote is locked.
- Central Admin opens the quote and clicks **Approve**, or **Reject** with remarks.
- After approval the sender can send it. After rejection the lead returns to Under Review.
- Central Admin's own flagged quotes need only a confirmation note when sending.

## 4. Purchase orders

When the customer confirms, open the lead and choose **Upload PO**:
- Attach the PO file (PDF/JPG/PNG).
- Enter the PO number, date and value, and choose the quote version it accepts.
- The variance against the quote total is shown.
- The lead moves to Order Won.

All POs are listed under **Purchase Orders**. Files are private and open only for signed-in users with access.

## 5. Customers

**Customers** holds companies (with GSTIN and state) and their contacts.
- Duplicates are flagged automatically by GSTIN, phone or email.
- Use **Merge** on the duplicate to fold it into the main record. Leads and quotes move across, and the merge is audited.
- Every field change is recorded in the audit log.

## 6. Unmatched email

Customer replies that cannot be tied to a lead land in **Unmatched Email**:
- Link one to an existing lead.
- Create a new lead from it.
- Dismiss it, for example spam.

## 7. CRM Settings (Central Admin)

- **Seller identity.** Legal name, GSTIN, address and state, bank details, signatory. These are printed on every quote.
- **Standard terms.** The default T&Cs. Any change on a quote marks it non-standard.
- **Quote validity** (days) and the quotes / BCC / internal alert email addresses.
- **SLA targets.**
  - Hours for first quote, approval, follow-up and revision.
  - Warning and breach percentages.
  - Working days and hours; SLA mode.
- **Holidays.** These pause the SLA clock.
- **Brochures.** Pamphlet PDFs (max 5 MB each) that can be attached to quotes. Large sets are sent as expiring download links.
- **Pincode master.** Upload the India Post pincode CSV for exact pincode → state checks.

**Distributors.**
- Add each state distributor with their GSTIN and the states they cover.
- New leads from those states are routed to the distributor automatically. Each state can have only one active distributor.

**Audit Log.**
- A read-only history of stage changes, quote edits and approvals, reassignments, customer edits and merges, user changes and security events.
- Security events include failed sign-in codes, blocked access and invalid API signatures.

## 8. Backups

The server takes an **encrypted database backup every night at 02:30 IST** and keeps 14 days of them.
- Backups are useless without the backup key.
- Keep a copy of `CRM_BACKUP_KEY` (or `APP_KEY`, if no backup key is set) somewhere safe **off the server**.
- See `docs/HANDOVER.md` → *Backups and restore*.
