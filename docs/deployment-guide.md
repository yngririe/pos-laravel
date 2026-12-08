# Twist & Roll POS
## Live Deployment Guide

**Website:** https://twistandroll.site  
**Hosting:** GoManilaHost – cPanel  
**Framework:** Laravel 12  
**Server PHP:** PHP 8.3  
**Database:** MySQL

---

# 1. Deployment Information

### Local Development

| Item | Location |
|---|---|
| Project folder | `D:\Projects\pos-laravel` |
| Deployment ZIP | `D:\Projects\pos-laravel-update.zip` |

### Live Hosting

| Item | Server Location |
|---|---|
| Laravel project | `/home/twistand/twistroll/pos-laravel` |
| Public document root | `/home/twistand/public_html` |
| Production database | `twistand_twistroll_pos` |
| PHP version | 8.3 |

**Important:** The production POS contains real business records. Always preserve the existing database, `.env`, `vendor`, and storage files.

# 2. Before Deployment

Before uploading any updates:

1. Make sure the latest changes work on your local computer.
2. Check that the application has no unresolved errors.
3. Confirm that the application is compatible with PHP 8.3.
4. Check whether new database migrations were added.
5. Schedule deployment when the POS is not actively being used.

### Database Backup

1. Log in to cPanel.
2. Open **phpMyAdmin**.
3. Select the production database `twistand_twistroll_pos`.
4. Click **Export**.
5. Choose **Quick**.
6. Select **SQL**.
7. Click **Export** to download the backup.

Keep the downloaded SQL file somewhere safe.

**Never deploy database changes without a recent backup.**

# 3. Prepare the Deployment ZIP

On your Windows computer, open PowerShell.

Navigate to the project:

```powershell
cd D:\Projects\pos-laravel
```

Create the deployment ZIP using:

```powershell
tar.exe -a -c -f D:\Projects\pos-laravel-update.zip --exclude=.env --exclude=vendor --exclude=node_modules --exclude=.git --exclude=storage --exclude=bootstrap/cache/* .
```

This creates:

`D:\Projects\pos-laravel-update.zip`

### Files excluded from the ZIP

Do not include these files and folders:

- `.env`
- `vendor/`
- `node_modules/`
- `.git/`
- `storage/`
- Existing generated files inside `bootstrap/cache/`

These contain production-specific configuration, dependencies, user-generated data, or temporary files.

# 4. Upload the ZIP to cPanel

1. Log in to cPanel.
2. Open **File Manager**.
3. Navigate to:

```text
/home/twistand/twistroll/pos-laravel
```

4. Upload `pos-laravel-update.zip`.
5. Wait until the upload finishes.
6. Select the ZIP file.
7. Click **Extract**.
8. Extract it into the existing Laravel project folder.

When asked about overwriting files, make sure you do not replace:

- `.env`
- `vendor/`
- `storage/`
- `.git/`
- Existing production-specific configuration.

The updated application files should replace their corresponding old versions.

# 5. Update the Public Files

The Laravel project's public assets must also be copied to the website's public document root.

### Source folder

```text
/home/twistand/twistroll/pos-laravel/public
```

### Destination folder

```text
/home/twistand/public_html
```

Copy or update these items:

- `assets/`
- `modules/`
- `service-worker.js`
- `manifest.json`
- `offline.html`
- `favicon.ico`

**Do not blindly replace the existing `index.php` or `.htaccess`.** These may contain hosting-specific configuration required to connect the website to the Laravel application.

# 6. Run Database Migrations

Whenever an update introduces new migration files, those migrations must be applied to the production database.

### Step 1: Confirm the migration files

Open:

```text
/home/twistand/twistroll/pos-laravel/database/migrations
```

Check which new migrations were included in the update.

### Step 2: Confirm a database backup

Make sure the SQL backup from Section 2 is available before proceeding.

### Step 3: Open Cron Jobs

In cPanel:

1. Open **Advanced → Cron Jobs**.
2. Find **Add New Cron Job**.
3. Set the five schedule fields to `*`:
   - Minute
   - Hour
   - Day
   - Month
   - Weekday

### Step 4: Enter the migration command

Use a unique marker filename for each deployment so the migration command cannot run repeatedly.

Example:

```bash
if [ ! -f /home/twistand/.pos-migrate-UNIQUE-ID-started ]; then
touch /home/twistand/.pos-migrate-UNIQUE-ID-started
cd /home/twistand/twistroll/pos-laravel || { echo "PROJECT DIRECTORY NOT FOUND" > /home/twistand/migration-run.txt; exit 1; }
/usr/local/bin/ea-php83 artisan migrate --force > /home/twistand/migration-run.txt 2>&1
echo "EXIT_CODE:$?" >> /home/twistand/migration-run.txt
fi
```

Replace `UNIQUE-ID` with a new deployment identifier, such as `20261206`.

**Do not reuse an existing marker filename.**

### Step 5: Check the result

Wait approximately two minutes.

1. Open File Manager.
2. Navigate to `/home/twistand/`.
3. Find `migration-run.txt`.
4. Open the file.
5. Check the migration results.

A successful result should look similar to:

```text
INFO Running migrations.

2026_xx_xx_migration_name ........ DONE

EXIT_CODE:0
```

Every expected migration should show `DONE`, and the exit code should be `0`.

### Step 6: Remove the Cron Job

Once the migration has run:

1. Return to **Cron Jobs**.
2. Delete the temporary migration Cron Job.
3. Keep the marker file to prevent accidental reuse.
4. Keep the migration log until deployment verification is complete.

**Important safety rules:**

- Never use `migrate:fresh`.
- Never use `migrate:refresh`.
- Never use `db:wipe`.
- Never manually mark migrations as completed.
- Never manually add columns just to bypass a migration error.
- Never delete existing orders, sales, or other business records.

# 7. Verify the Live POS

Open:

https://twistandroll.site

Perform the following checks.

### Login and Homepage

- [ ] Login works.
- [ ] Homepage loads correctly.
- [ ] Menu items appear.
- [ ] Menu images load.
- [ ] Prices display correctly.
- [ ] No SQL or Laravel errors appear.

### Orders

- [ ] Create a test order if safe to do so.
- [ ] Check dine-in.
- [ ] Check take-out.
- [ ] Check pick-up.
- [ ] Check delivery.
- [ ] Verify order editing.
- [ ] Verify order totals and discounts.

### Payments

- [ ] Cash payment works.
- [ ] GCash payment works.
- [ ] Split Cash and GCash payment works.
- [ ] Receipt displays the correct payment information.

### Menu

- [ ] Pick & Pair items appear.
- [ ] Updated sushi prices appear.
- [ ] Discount options work.
- [ ] Menu availability works.

### Other POS Features

- [ ] Served page works.
- [ ] Voided orders remain accessible.
- [ ] Statistics load correctly.
- [ ] Sales records are preserved.
- [ ] Expenses and petty cash remain accessible.
- [ ] Receipt printing works.
- [ ] Bluetooth printer connection works.
- [ ] Tablet layout works.

Do not use real business transactions as test orders unless you can safely void or remove them through the normal POS workflow.

# 8. Troubleshooting

### Website shows HTTP 500

1. Open the Laravel project.
2. Navigate to:

```text
storage/logs/laravel.log
```

3. Open the latest log entries.
4. Look for the actual error message.
5. Check whether the error is related to missing database columns, PHP compatibility, permissions, or application code.

Do not randomly change the production database.

### Missing database column

Example:

```text
SQLSTATE[42S22]: Column not found
```

This usually means the deployed application expects a database column that has not yet been created.

Check the migration files and production migration status before proceeding.

### CSS or JavaScript does not update

1. Confirm that the latest `public/assets/` files were copied.
2. Hard-refresh the browser.
3. Clear the browser cache if necessary.
4. Check the service worker if an older version continues appearing.

### Migration command does not run

Check:

- Whether the Cron Job was created.
- Whether the PHP 8.3 executable path is correct.
- Whether the project directory exists.
- Whether the migration log was generated.
- Whether the hosting provider allows Cron Job execution.

Do not repeatedly create migration jobs without checking the previous result.

# 9. Rollback and Recovery

If deployment causes an unexpected problem:

1. Stop further deployments.
2. Do not run additional migrations.
3. Preserve the current production database.
4. Check the Laravel error log.
5. Restore the previous application files from a verified backup if necessary.
6. Restore the database only when necessary and after carefully assessing transactions created since the backup.

**Never restore an old database backup blindly**, because it may erase newer orders, sales, and other business transactions.

# 10. Deployment Completion Checklist

- [ ] Database backup completed.
- [ ] Local application tested.
- [ ] Deployment ZIP created.
- [ ] ZIP uploaded to cPanel.
- [ ] Laravel files extracted.
- [ ] Production `.env` preserved.
- [ ] `vendor/` and `storage/` preserved.
- [ ] Public assets updated.
- [ ] Required migrations completed.
- [ ] Cron Job removed.
- [ ] Homepage verified.
- [ ] Orders and payments verified.
- [ ] Statistics and sales verified.
- [ ] Receipt and printer verified.
- [ ] Tablet layout verified.

---

**Deployment principle:** Always back up first, preserve production data, deploy application files carefully, apply only pending migrations, and verify the live POS before considering the update complete.