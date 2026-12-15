# ATLI India CRM (Phase 1): Data model

Phase 1 adds the lead-to-PO CRM to the existing website database. Website tables such as `products`, `categories`, `quote_requests` and `company_settings` are unchanged, apart from new CRM columns on `products` (GST rate, HSN/SAC, floor price, pamphlets).

## Entity relationship diagram

```mermaid
erDiagram
    states ||--o{ pincodes : "has"
    states ||--o{ distributor_states : "assigned to"
    distributors ||--o{ distributor_states : "covers"
    distributors ||--o{ users : "employs"
    distributors ||--o{ leads : "owns (territory)"
    users ||--o{ leads : "assigned_user_id"
    accounts ||--o{ contacts : "has"
    accounts ||--o{ leads : "buyer"
    accounts ||--o| accounts : "merged_into_id"
    contacts ||--o{ leads : "primary contact"
    quote_requests ||--o| leads : "website form"
    leads ||--o{ lead_items : "requested models"
    products ||--o{ lead_items : ""
    leads ||--o{ lead_activities : "timeline"
    leads ||--o{ lead_emails : "email thread"
    leads ||--o{ quotes : "versions"
    quotes ||--o{ quote_items : "lines"
    products ||--o{ quote_items : ""
    quotes ||--o{ lead_emails : "sent with"
    leads ||--o{ purchase_orders : "won with"
    quotes ||--o{ purchase_orders : "accepted version"
    users ||--o{ audit_logs : "actor"

    leads {
        bigint id PK
        string reference UK "RFQ-2627-0001"
        string stage "Pipeline::STAGES"
        string lead_source
        bigint account_id FK
        bigint contact_id FK
        bigint state_id FK
        bigint assigned_user_id FK
        bigint distributor_id FK
        bigint territory_state_id FK
        string sla_kind "quote_response|approval|follow_up|revision"
        datetime sla_started_at
        int sla_paused_minutes
        datetime next_follow_up_at
        string idempotency_key
    }
    accounts {
        bigint id PK
        string name
        string gstin
        bigint state_id FK
        string status
        decimal credit_limit
        bool possible_duplicate
        bigint merged_into_id FK
    }
    contacts {
        bigint id PK
        bigint account_id FK
        string name
        string mobile
        string email
        bool is_primary
    }
    quotes {
        bigint id PK
        bigint lead_id FK
        string quote_number
        int version
        string status "draft|sent|superseded|accepted"
        bool is_active
        string tax_type "intra (CGST+SGST) | inter (IGST)"
        decimal grand_total
        text terms
        bool is_non_standard_terms
        bool is_below_floor_price
        bool has_zero_price
        string approval_status "not_required|pending_approval|approved|rejected"
        bigint approved_by FK
        json snapshot "immutable copy at send time"
        string pdf_path
    }
    quote_items {
        bigint id PK
        bigint quote_id FK
        bigint product_id FK
        int quantity
        decimal unit_price
        decimal floor_price
        decimal gst_rate
        string hsn_sac
    }
    purchase_orders {
        bigint id PK
        bigint lead_id FK
        bigint quote_id FK
        string po_number
        date po_date
        decimal po_value
        decimal variance
        string file_path "private disk"
    }
    lead_emails {
        bigint id PK
        bigint lead_id FK "NULL = Unmatched queue"
        string direction "in|out"
        string kind
        string status "queued|sent|failed|bounced|received"
        string message_id
        string matched_by
        bigint quote_id FK
    }
    lead_activities {
        bigint id PK
        bigint lead_id FK
        bigint user_id FK
        string type "call|whatsapp|meeting|note|system"
        datetime occurred_at
        text body
    }
    audit_logs {
        bigint id PK
        bigint user_id FK
        string action
        string entity_type
        bigint entity_id
        json old_values
        json new_values
        string remarks
        string ip_address
    }
    distributors {
        bigint id PK
        string company_name
        string gstin
        string status
        string billing_mode
    }
    users {
        bigint id PK
        string email UK
        bool is_active
        bigint distributor_id FK
        text two_factor_secret "encrypted"
        timestamp two_factor_confirmed_at
    }
```

## Notes

- **Ownership.** `leads`, `quotes` and `purchase_orders` each carry `assigned_user_id`, `distributor_id`, `created_by` and `territory_state_id` (trait `HasOwnership`). The `visibleTo($user)` scope enforces the SRS §2.2 matrix:
  - A distributor sees only its own records.
  - Finance / Ops sees won deals only.
  - Central Admin sees everything.
- **Quote immutability.** Sending a quote freezes the draft:
  - It stores `snapshot` (buyer, seller, lines, taxes and terms) and a PDF.
  - It marks older versions `superseded`.
  - A revision is a new row with `version + 1`.
- **GST.** If the seller state equals the buyer state, the quote charges CGST + SGST. Otherwise it charges IGST. `states.gst_code` holds the 2-digit GST state code.
- **Audit trail.** `audit_logs` is append-only. Covered events:
  - Stage changes, quote edits and approvals, customer edits and merges, and reassignments.
  - Security events: failed API signatures, forbidden access, 2FA changes.
- **Reference data.**
  - `states` is seeded with all states and union territories.
  - `pincodes` is loaded from the India Post directory with `php artisan crm:import-pincodes file.csv`.
  - `holidays` feeds the business-hours SLA clock.
  - `number_sequences` issues `RFQ-` and `Q-` numbers per financial year.
- **Roles and permissions** use spatie/laravel-permission tables (`roles`, `permissions`, `model_has_roles` …), synced by `App\Support\Crm\Rbac::sync()`.
