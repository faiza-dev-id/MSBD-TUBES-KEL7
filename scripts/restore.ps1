param(
    [Parameter(Mandatory = $true)]
    [string]$BackupFile,
    [Parameter(Mandatory = $true)]
    [ValidatePattern('^msbd_scratch_[A-Za-z0-9_]+$')]
    [string]$TargetDatabase,
    [ValidatePattern('^pgsql_[a-z_]+$')]
    [string]$Connection = 'pgsql_maintenance'
)

$ErrorActionPreference = 'Stop'
$projectRoot = Resolve-Path (Join-Path $PSScriptRoot '..')
$originalLocation = Get-Location
$originalPassword = $env:PGPASSWORD
$originalConnection = $env:P9_PG_CONNECTION

function Resolve-PgTool([string]$Name, [string]$Fallback) {
    $command = Get-Command $Name -ErrorAction SilentlyContinue
    if ($command) {
        return $command.Source
    }

    if (Test-Path $Fallback) {
        return $Fallback
    }

    throw "$Name tidak ditemukan di PATH maupun di $Fallback."
}

try {
    Set-Location $projectRoot
    $resolvedBackup = (Resolve-Path -LiteralPath $BackupFile).Path
    $env:P9_PG_CONNECTION = $Connection
    $configCode = @'
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$name = getenv('P9_PG_CONNECTION');
echo base64_encode(json_encode(config('database.connections.'.$name)));
'@
    $encodedConfig = & php -r $configCode
    if ($LASTEXITCODE -ne 0 -or -not $encodedConfig) {
        throw 'Konfigurasi koneksi Laravel tidak dapat dibaca.'
    }
    $config = [Text.Encoding]::UTF8.GetString([Convert]::FromBase64String([string]$encodedConfig.Trim())) | ConvertFrom-Json
    if (-not $config.host -or -not $config.username) {
        throw 'Konfigurasi koneksi maintenance tidak lengkap.'
    }

    $pgRestore = Resolve-PgTool 'pg_restore' 'C:\Program Files\PostgreSQL\18\bin\pg_restore.exe'
    $createdb = Resolve-PgTool 'createdb' 'C:\Program Files\PostgreSQL\18\bin\createdb.exe'
    $psql = Resolve-PgTool 'psql' 'C:\Program Files\PostgreSQL\18\bin\psql.exe'
    $env:PGPASSWORD = [string]$config.password

    & $pgRestore --list $resolvedBackup | Out-Null
    if ($LASTEXITCODE -ne 0) {
        throw 'pg_restore --list gagal; file bukan backup custom yang valid.'
    }

    $exists = & $psql -X -A -t --no-password --host $config.host --port $config.port --username $config.username --dbname postgres -c "SELECT 1 FROM pg_database WHERE datname = '$TargetDatabase'"
    if ($LASTEXITCODE -ne 0) {
        throw "Tidak dapat memeriksa database target '$TargetDatabase'."
    }
    if ([string]$exists -match '1') {
        throw "Database target '$TargetDatabase' sudah ada; restore menolak menimpa atau menghapusnya."
    }

    & $createdb --no-password --host $config.host --port $config.port --username $config.username --owner app_owner $TargetDatabase
    if ($LASTEXITCODE -ne 0) {
        throw "createdb gagal dengan exit code $LASTEXITCODE."
    }

    & $pgRestore --exit-on-error --role app_owner --host $config.host --port $config.port --username $config.username --dbname $TargetDatabase $resolvedBackup
    if ($LASTEXITCODE -ne 0) {
        throw "pg_restore gagal dengan exit code $LASTEXITCODE. Database scratch dipertahankan untuk diagnosis."
    }

    $tableCount = & $psql -X -A -t --no-password --host $config.host --port $config.port --username $config.username --dbname $TargetDatabase -c "SELECT count(*) FROM information_schema.tables WHERE table_schema = 'public' AND table_type = 'BASE TABLE'"
    if ($LASTEXITCODE -ne 0) {
        throw 'Restore selesai tetapi verifikasi jumlah tabel gagal.'
    }

    Write-Output "Restore tervalidasi pada database scratch: $TargetDatabase"
    Write-Output "Tabel dasar public: $([string]$tableCount)."
}
finally {
    if ($null -eq $originalPassword) {
        Remove-Item Env:\PGPASSWORD -ErrorAction SilentlyContinue
    }
    else {
        $env:PGPASSWORD = $originalPassword
    }
    if ($null -eq $originalConnection) {
        Remove-Item Env:\P9_PG_CONNECTION -ErrorAction SilentlyContinue
    }
    else {
        $env:P9_PG_CONNECTION = $originalConnection
    }
    Set-Location $originalLocation
}
