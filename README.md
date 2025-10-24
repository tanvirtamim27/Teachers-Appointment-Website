# Teacher Appointment Website

Run these commands from the project root (PowerShell, Windows):

Initialize the database (run once):

```powershell
php -c .\api\php.ini .\init_db.php
```

Start the dev server (foreground so you see errors):

```powershell
php -c .\api\php.ini -S localhost:8000 -t .
```

Open http://localhost:8000 in your browser.

If `php` is not on PATH, replace `php` with the full path to your php.exe.

For convenience there's a `run.ps1` helper that will initialize the DB and start the server.

## API: delete user

Endpoint: `api/delete_user.php` (POST)

Requires: authenticated session (cookie) + valid `X-CSRF-Token` header

Payload: form field `id` set to your user id

Behavior: deletes the user account and cascades appointments (SQLite foreign keys). For safety, the endpoint only allows deleting the currently logged-in user's account — you cannot delete other users.

Example (PowerShell):

```powershell
# assume $sess is a WebSession that contains the login cookie and $csrf is the CSRF token
$body = @{ id = $yourUserId }
Invoke-WebRequest -Uri 'http://localhost/Web%20Programming/api/delete_user.php' -Method Post -Body $body -Headers @{ 'X-CSRF-Token' = $csrf } -WebSession $sess
```
