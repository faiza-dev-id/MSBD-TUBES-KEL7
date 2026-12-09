param(
    [string]$Database,
    [string]$OutputDirectory = (Join-Path $PSScriptRoot '..\backup'),
    [ValidateRange(1, 1000)]
    [int]$RetainCount = 7,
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

    if (-not $Database) {
        $Database = [string]$config.database
    }
    if (-not $Database -or -not $config.host -or -not $config.username) {
        throw 'Konfigurasi database tidak lengkap.'
    }

    $safeDatabase = [regex]::Replace($Database, '[^A-Za-z0-9_-]', '_')
    if ([System.IO.Path]::IsPathRooted($OutputDirectory)) {
        $backupDirectoryPath = [System.IO.Path]::GetFullPath($OutputDirectory)
    }
    else {
        $backupDirectoryPath = [System.IO.Path]::GetFullPath((Join-Path $projectRoot $OutputDirectory))
    }
    New-Item -ItemType Directory -Path $backupDirectoryPath -Force | Out-Null
    $timestamp = Get-Date -Format 'yyyyMMdd_HHmmss'
    $backupPath = Join-Path $backupDirectoryPath "msbd_${safeDatabase}_${timestamp}.dump"
    $pgDump = Resolve-PgTool 'pg_dump' 'C:\Program Files\PostgreSQL\18\bin\pg_dump.exe'
    $pgRestore = Resolve-PgTool 'pg_restore' 'C:\Program Files\PostgreSQL\18\bin\pg_restore.exe'

    $env:PGPASSWORD = [string]$config.password
    $arguments = @(
        '-Fc',
        '--no-password',
        '--host', [string]$config.host,
        '--port', [string]$config.port,
        '--username', [string]$config.username,
        '--file', $backupPath,
        $Database
    )
    & $pgDump @arguments
    if ($LASTEXITCODE -ne 0) {
        throw "pg_dump gagal dengan exit code $LASTEXITCODE."
    }

    & $pgRestore --list $backupPath | Out-Null
    if ($LASTEXITCODE -ne 0) {
        throw 'pg_restore --list gagal; backup tidak dianggap valid.'
    }

    $backupItem = Get-Item -LiteralPath $backupPath
    $storageBase = if ($env:LARAVEL_STORAGE_PATH) { $env:LARAVEL_STORAGE_PATH } else { Join-Path $projectRoot 'storage' }
    $metadataDir = Join-Path $storageBase 'app\private\backups'
    New-Item -ItemType Directory -Path $metadataDir -Force | Out-Null
    $metadataPath = Join-Path $metadataDir 'latest.json'
    $metadataJson = @{
        status       = 'sukses'
        completed_at = (Get-Date).ToString('o')
        size_bytes   = [int64]$backupItem.Length
        database     = $Database
        file         = $backupItem.Name
    } | ConvertTo-Json -Compress
    [System.IO.File]::WriteAllText($metadataPath, $metadataJson, [System.Text.UTF8Encoding]::new($false))

    $backups = Get-ChildItem -LiteralPath $backupDirectoryPath -File -Filter "msbd_${safeDatabase}_*.dump" |
        Sort-Object LastWriteTime -Descending
    if ($backups.Count -gt $RetainCount) {
        $backups | Select-Object -Skip $RetainCount | ForEach-Object {
            Remove-Item -LiteralPath $_.FullName -Force
        }
    }

    Write-Output "Backup tervalidasi: $backupPath"
    Write-Output "Ukuran: $($backupItem.Length) byte; retensi: $RetainCount file."
    Write-Output "Metadata cadangan diperbarui: $metadataPath"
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
