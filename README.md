# Drug Explorer on Web

Multi-criteria web tool for analyzing and visualizing Romanian drug statistics
from [data.gov.ro / Agentia Nationala Antidrog](https://data.gov.ro/organization/agentia-nationala-antidrog).
Correlates treatment admissions (TDI), medical emergencies, seizures, criminal
offences, and prevention campaigns over user-selected year ranges.

## Outputs

- Four interactive D3 visualizations (multi-line correlation, TDI trend line,
  emergencies stacked bar, prevention donut)
- Per-chart export as PNG, WebP, and SVG
- Per-dataset CSV exports (RFC 4180)
- Standalone HTML report bundling charts and tables

## Stack

- **Front-end**: vanilla HTML5 / CSS3 / JS (ES2020+ modules); D3 7.9 for SVG
  charts loaded from jsDelivr with subresource integrity. No framework, no CSS
  toolkit, no SDK wrappers.
- **Back-end**: PHP 8.2 on Apache with a single front controller
  (`public/index.php`) dispatching `?action=` queries to MVC controllers.
- **Storage**: SQLite via PDO (`data/dew_database.db`).

## Local setup

```sh
docker compose up -d
# one-time DB bootstrap
docker compose exec app php /var/www/html/core/setup.php
# optional sample data
docker compose exec app php /var/www/html/core/seed_sample.php
```

Then open <http://localhost:8081/public/index.html>.

Default admin credentials are `admin` / `changeme` and require a password +
security-question setup on first login.

## Routes

All HTTP traffic goes through `public/index.php?action=<name>`.

| Action | Method | Auth | Purpose |
| --- | --- | --- | --- |
| `get_filters` | GET | — | Drug list for the filter dropdown |
| `get_stats` | GET | — | Five datasets for the selected year range + drug |
| `register_client` | POST | — | Create a user account |
| `login_client` | POST | — | Authenticate; returns CSRF token |
| `client_logout` | POST | — | Clear client session |
| `whoami` | GET | — | Current session roles |
| `reset_password` | POST | — | Reset via security question |
| `admin_login` | POST | — | Authenticate as admin; returns CSRF token |
| `setup_admin` | POST | first-login | Change initial password and set security question |
| `admin_logout` | POST | — | Clear admin session |
| `admin_import` | POST multipart | admin + CSRF | Import a yearly CSV |
| `delete_year` | POST | admin + CSRF | Delete one year of one dataset |
| `nuke_db` | POST | admin + CSRF | Wipe all statistical data (keeps accounts) |
| `buy_drug` | POST | client + CSRF | Decrement seizure stock (canabis only, ≤5 g) |

## Project layout

```
app/
  Controllers/   StatsController, AdminController, ClientController, StoreController
  Repositories/  Stats, Admin, Client, Store
  Models/        Purchase
config/
  Database.php   PDO singleton for SQLite
core/
  setup.php      Schema bootstrap
  seed_sample.php  Deterministic sample data
data/
  schema.sql     Table definitions
  dew_database.db SQLite file (gitignored)
public/
  index.php      Front controller
  index.html     Stats dashboard
  auth.html      Login form
  register.html  Account registration
  reset.html     Password recovery via security question
  account.html   Logged-in account view (logout, change password, profile)
  store.html     Simulated purchase
  admin.html     Admin panel
  assets/
    css/main.css
    js/
      api.js, dom.js, csv.js, charts.js, export.js, report.js, nav.js
      pages/{stats,auth,register,reset,account,store,admin}.js
```

## Security

- CSRF tokens issued at login and required on all admin/client write endpoints.
- Passwords stored with `password_hash(PASSWORD_DEFAULT)` (bcrypt by default).
- Security questions hashed identically.
- D3 CDN script loaded with `integrity` SRI hash.
- All dynamic HTML in the client uses `textContent` or escaped templates; no
  `innerHTML` with untrusted data.

## Linting

```sh
npm install
npm run lint:css
```

(Optional Stylelint setup — `package.json` and `.stylelintrc.json` are
provided; install Node + dependencies to run.)
