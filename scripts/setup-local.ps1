$ErrorActionPreference = 'Stop'

Write-Host 'DPCRIS local setup'

if (-not (Test-Path '.env')) {
    Copy-Item '.env.example' '.env'
}

if (-not (Test-Path 'database\database.sqlite')) {
    New-Item -ItemType File -Path 'database\database.sqlite' | Out-Null
}

php artisan key:generate --force
php artisan migrate --force
php artisan db:seed --force

if (Test-Path 'package.json') {
    npm install
    npm run build
}

php artisan view:cache
php artisan route:clear

Write-Host 'Local setup complete.'
Write-Host 'Start: php artisan serve --host=127.0.0.1 --port=8000'
