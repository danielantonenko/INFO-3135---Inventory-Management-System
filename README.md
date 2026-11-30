# INFO 3135 IT Inventory frontend

## Run locally

Use PHP 8.1 or newer. From this folder run:

    php -S localhost:8000

Open http://localhost:8000. In XAMPP, put the folder in `htdocs`, start Apache,
and open http://localhost/info3135-inventory/.

## Try the workflows

- Use **Admin sign-in** to enter the admin demo. Open Equipment, choose **Assign**,
  and save a checkout. The available quantity falls by one. Use **Mark returned**
  to restore it and check the Audit Log for both actions.
- Sign out using the account menu. Enter the regular-user demo as Avery Chen
  to see the assignments for that account and browse inventory.
- Search from the top bar to check equipment and software together.

The preview uses session data. There are no passwords, databases, or external
services in this demo. Sign-in selects a demo role, and closing or clearing the
browser session can reset changes. Keep this preview on a local development server.

## Backend integration

`index.php` routes views and handles sample form actions. `demo-data.php` contains
seed records. `views/` contains the PHP templates. `assets/` contains the shared
CSS and JavaScript for filters, mobile navigation, and dialogs.

Replace the demo account routes and session data with the team's authentication
and database layer. Keep role checks server-side. The available equipment count
changes with each checkout or return. A database-backed checkout or return should
update the equipment, assignment, and audit records in one transaction.

The workflow uses separate expected and actual return dates. Software inventory
tracks license counts. Assignment history stores item and user names so those
entries remain readable after records are removed.
