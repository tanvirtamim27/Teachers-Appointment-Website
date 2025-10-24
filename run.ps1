# run.ps1 - initialize DB and start php dev server (PowerShell)
$php = 'php'
# If PHP isn't on PATH, set $php to full php.exe path e.g. 'C:\\Users\\Tamim\\Downloads\\php-8.3.26-Win32-vs16-x64\\php.exe'
Write-Host "Initializing DB..."
& $php -c .\api\php.ini .\init_db.php
Write-Host "Starting dev server (press Ctrl-C to stop)..."
& $php -c .\api\php.ini -S localhost:8000 -t .
