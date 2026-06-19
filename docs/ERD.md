# ERD

```mermaid
erDiagram
    users {
        uuid id PK
        string wa_id UK
        string name
        string sheet_id
        timestamp created_at
        timestamp updated_at
    }

    categories {
        uuid id PK
        string name
        string icon
        string type
        boolean is_default
        uuid user_id FK
    }

    merchants {
        uuid id PK
        string name
        uuid default_category_id FK
        uuid user_id FK
    }

    wallets {
        uuid id PK
        uuid user_id FK
        string name
        string currency
        boolean is_default
    }

    transactions {
        uuid id PK
        uuid user_id FK
        uuid category_id FK
        uuid merchant_id FK
        uuid wallet_id FK
        string type
        bigint amount
        text description
        timestamp transaction_date
        string source
    }

    receipt_images {
        uuid id PK
        uuid user_id FK
        uuid transaction_id FK
        text image_url
        string storage_path
        string status
    }

    receipt_items {
        uuid id PK
        uuid receipt_image_id FK
        string name
        decimal quantity
        bigint unit_price
        bigint total_price
    }

    ocr_results {
        uuid id PK
        uuid receipt_image_id FK
        string provider
        text raw_text
        json parsed_json
        decimal confidence
    }

    budgets {
        uuid id PK
        uuid user_id FK
        uuid category_id FK
        string period
        bigint amount
        date starts_at
        date ends_at
    }

    ai_insights {
        uuid id PK
        uuid user_id FK
        string type
        string title
        text content
        json metadata
    }

    users ||--o{ categories : owns
    users ||--o{ merchants : owns
    users ||--o{ wallets : owns
    users ||--o{ transactions : owns
    categories ||--o{ transactions : classifies
    merchants ||--o{ transactions : receives
    wallets ||--o{ transactions : funds
    transactions ||--o{ receipt_images : has
    receipt_images ||--o{ receipt_items : contains
    receipt_images ||--o{ ocr_results : produces
    users ||--o{ budgets : plans
    users ||--o{ ai_insights : receives
```
