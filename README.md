# 🏷️ RentEase — P2P Rental Marketplace

A peer-to-peer rental marketplace built with **native PHP 8 + MySQL (PDO)** — list anything, rent anything, with admin-moderated trust, payment tracking, and dispute handling built in.

![PHP](https://img.shields.io/badge/PHP-8%2B-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-PDO-4479A1?logo=mysql&logoColor=white)
![License](https://img.shields.io/badge/license-MIT-green)
![Status](https://img.shields.io/badge/status-active-brightgreen)

---

## 📋 Table of Contents

- [Overview](#-overview)
- [Features](#-features)
- [How It Works](#-how-it-works)
- [Tech Stack](#-tech-stack)
- [Getting Started](#-getting-started)
- [Project Structure](#-project-structure)
- [Security](#-security)
- [Roadmap](#-roadmap)
- [License](#-license)

---

## 🔎 Overview

RentEase lets everyday users list items they own (cameras, tools, electronics, anything) for other users to rent by the day. An admin oversees the whole marketplace — verifying listings, confirming handovers, resolving disputes, and taking a small commission on each completed rental.

```
   Owner lists an item  ──▶  Renter browses & requests  ──▶  Owner accepts
          │                                                        │
          ▼                                                        ▼
   Admin verifies listing                              Renter pays online
   (gold ⭐ trust badge)                                       │
                                                                ▼
                                                    Admin confirms handover
                                                    + records commission
                                                                │
                                                                ▼
                                              Item returned ──▶ Marked complete
                                                      │
                                                      └──▶ Not returned ──▶ Owner reports
                                                                                  │
                                                                                  ▼
                                                                     Admin reviews dispute
                                                                     (resolve / ban renter)
```

---

## ✨ Features

### 🧑‍🤝‍🧑 For everyone
- Browse a searchable, filterable, sortable marketplace of available items
- Discounted pricing shown automatically
- Gold ⭐ **Verified** badge on admin-approved listings

### 🏠 For owners
- List items with a **photo gallery (up to 5 images)**
- Edit listings after the fact (price, description, photos)
- Accept / reject incoming rental requests
- Report an item as **not returned** past the due date

### 🙋 For renters
- Request to rent with custom start/end dates
- Pay online once the owner accepts
- Leave a ⭐ rating + review — but **only after a completed rental**, so reviews stay genuine

### 🛡️ For admins
- Verify or remove listings
- Ban / unban users
- **Confirm handover + payment** before an item is marked as rented, recording the platform's commission
- Review and resolve **disputes** over unreturned items

---

## 🔄 How It Works

### The rental lifecycle

```mermaid
flowchart TD
    A[Renter submits request] --> B{Owner decision}
    B -- Rejects --> Z[Request closed]
    B -- Accepts --> C[Renter pays online]
    C --> D[Admin confirms handover<br/>+ payment received]
    D --> E[Commission recorded<br/>Item marked 'rented']
    E --> F{Returned on time?}
    F -- Yes --> G[Owner marks Returned<br/>Item available again]
    F -- No / overdue --> H[Owner reports<br/>'Not Returned']
    H --> I[Admin reviews dispute]
    I --> J[Resolve]
    I --> K[Resolve + Ban Renter]
```

### Roles at a glance

```mermaid
flowchart LR
    subgraph Visitor
        V1[Browse marketplace]
    end
    subgraph Owner
        O1[List items]
        O2[Accept/reject requests]
        O3[Report non-returns]
    end
    subgraph Renter
        R1[Request rentals]
        R2[Pay online]
        R3[Leave reviews]
    end
    subgraph Admin
        A1[Verify listings]
        A2[Confirm handovers]
        A3[Resolve disputes]
        A4[Ban users]
    end

    Visitor --> Owner
    Visitor --> Renter
    Owner <--> Renter
    Admin -.oversees.-> Owner
    Admin -.oversees.-> Renter
```

> 💡 **Note:** Payment in this build is a simulated/dummy checkout for demo purposes — it tracks amounts and the platform's commission in the database but doesn't move real money. Swapping in a real payment gateway later only touches `checkout.php`.

---

## 🛠️ Tech Stack

| Layer | Technology |
|---|---|
| Language | PHP 8+ (native, no framework) |
| Database | MySQL via PDO (prepared statements throughout) |
| Frontend | HTML5, CSS3 (single global stylesheet), vanilla JS |
| Auth | `password_hash()` / `password_verify()`, CSRF tokens on every form |

---

## 🚀 Getting Started

### Local setup (XAMPP / WAMP / MAMP)

1. Clone this repo into your local server's web root:
   ```bash
   git clone https://github.com/your-username/rental-system.git
   ```
   e.g. `C:\xampp\htdocs\rental-system` on XAMPP.

2. Start Apache + MySQL from your control panel.

3. Open `http://localhost/phpmyadmin`, create a new database, and import:
   - `database.sql` — full schema
   - `migration_payments.sql` — payment/commission/dispute tracking (already included in `database.sql` for fresh installs, but run this too if importing an older dump)

4. Edit `includes/db.php` with your local credentials:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'your_database_name');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   ```

5. Visit `http://localhost/rental-system/index.php`.

### Shared / free hosting (e.g. InfinityFree)

Shared hosts create your database for you and don't allow `CREATE DATABASE` from your account — use `database.shared-hosting.sql` instead (same schema, without the `CREATE DATABASE` / `USE` statements). Full walkthrough in [Security](#-security) below and inline comments at the top of that file.

### First admin account

Register a normal account through the app, then promote it via SQL:
```sql
UPDATE users SET role = 'admin' WHERE email = 'you@example.com';
```

---

## 📁 Project Structure

```
rental-system/
├── database.sql                    -- full schema (fresh installs)
├── database.shared-hosting.sql     -- same schema, for shared hosts
├── migration_payments.sql          -- payment/commission/dispute columns (existing DBs)
├── includes/
│   ├── db.php                       -- config, session, PDO, all shared helpers
│   ├── header.php                    -- shared <head> + navbar
│   └── footer.php                    -- shared footer
├── assets/
│   ├── style.css                      -- global stylesheet
│   └── placeholder.png                -- fallback image
├── uploads/                           -- uploaded photos (.htaccess locked down)
├── index.php                          -- marketplace grid (search/filter/sort/pagination)
├── item.php                           -- item detail, gallery, request + review form
├── request.php                        -- rental request handler
├── checkout.php                       -- simulated payment checkout
├── review.php                         -- review submission (completed renters only)
├── register.php / login.php / logout.php
├── profile.php                        -- edit contact info + change password
├── owner/
│   ├── my_items.php                    -- listings + status controls + pagination
│   ├── add_item.php                    -- add product (multi-image upload)
│   ├── edit_item.php                    -- edit fields + manage gallery
│   ├── update_status.php               -- status change handler
│   └── requests.php                    -- incoming/sent requests, pay/dispute actions
└── admin/
    ├── dashboard.php                    -- stats + commission totals
    ├── review_items.php                 -- verify / remove listings
    ├── manage_users.php                 -- ban / unban
    ├── handovers.php                    -- confirm handover + payment
    └── disputes.php                     -- review & resolve non-return reports
```

---

## 🔐 Security

- All queries use **PDO prepared statements** — no raw SQL concatenation
- Passwords hashed with `password_hash()` (bcrypt)
- **CSRF tokens** required on every state-changing form
- Uploaded images validated by real **MIME type** (not file extension), renamed to random filenames, resized/compressed server-side, capped at 5 MB — and `uploads/.htaccess` blocks script execution in that folder entirely
- Ownership checks are baked directly into `UPDATE ... WHERE owner_id = ?` clauses — a user can never modify another user's data by tampering with a form field
- Items and requests are **soft-deleted**, never hard-deleted, preserving history

---

## 🗺️ Roadmap

- [ ] Real payment gateway integration (Stripe Connect) once hosted somewhere with reliable outbound API access
- [ ] Double-booking prevention for overlapping accepted rentals
- [ ] Email notifications (request received, accepted, payment confirmed)
- [ ] In-app messaging between owner and renter
- [ ] "Forgot password" recovery flow

---

## 📄 License

MIT — do whatever you'd like with it.