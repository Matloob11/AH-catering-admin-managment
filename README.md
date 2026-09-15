# AH Catering Admin

Internal PHP admin for a catering desk: login, dashboard, events, quotations (with PDF), inventory, billing, and reports.

`index.php` sends you to `dashboard.php` when a session exists, otherwise `login.php`. Login uses CSRF + `password_verify` against the `admin` table.

## Features

- Dashboard
- Events and an event generator
- Quotations: create, edit, view, PDF download/viewer (TCPDF)
- Inventory items and event–inventory links
- Billing
- Reports

Schema (see `database/schema.sql`) includes `admin`, `inventory_items`, `events`, `event_inventory`, `quotations`, plus views and triggers.

## Stack

- PHP + PDO
- MySQL
- Bootstrap 5
- TCPDF in `TCPDF-main/`

## Database

`config/database.php` defaults to:

| Setting | Default in repo |
| --- | --- |
| Database | `ah_cateringkiro` |
| User | `root` |
| Password | empty |
| Ports tried | 3306, then 3307 |

Create that database (or change the name) and import `database/schema.sql`, or run `create_tables.php` if you use that path. Change user/password before any network-facing install. There is no `.env`.

## Setup

1. Clone into a PHP web root (XAMPP `htdocs`, WAMP `www`, or nginx).
2. Import the schema.
3. Edit `config/database.php`.
4. Browse the folder URL, for example:

```text
http://localhost/AH-catering-admin-managment/
```

The older “AH-CATERING/AH-CATERING” path only applies if you nested the folder that way.

## Layout

```text
index.php  login.php  dashboard.php
events.php  event_generator.php
quotations.php  quotation_edit.php  …
inventory.php  billing.php  reports.php
config/database.php
database/schema.sql
includes/
assets/
TCPDF-main/
```

## License

Internal / see repository.
