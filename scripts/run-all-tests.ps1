param(
    [ValidatePattern('^msbd_scratch_[A-Za-z0-9_]+$')]
    [string]$ScratchDatabase = 'msbd_scratch_p9run',
    [string]$StorageClone,
    [switch]$DropDatabase
)

# Menjalankan seluruh suite (SQLite + integrasi PostgreSQL) pada SATU database
# scratch yang dibangun ulang dari schema checkpoint, migration lanjutan, DCL,
# lalu seeder demo. Tidak pernah menyentuh database utama.

$ErrorActionPreference = 'Stop'
$projectRoot = Resolve-Path (Join-Path $PSScriptRoot '..')
$originalLocation = Get-Location

$managedEnv = @(
    'RUN_LIVE_PGSQL_WORKFLOW_TEST',
    'RUN_LIVE_PGSQL_REPORT_TEST',
    'RUN_LIVE_PGSQL_ASSESSMENT_TEST',
    'RUN_LIVE_PGSQL_P6_TEST',
    'RUN_LIVE_PGSQL_P7_TEST',
    'RUN_LIVE_PGSQL_P8_TEST',
    'RUN_LIVE_PGSQL_DEMO_GRADES_TEST',
    'RUN_LIVE_PGSQL_YEARFLOW_TEST',
    'RUN_LIVE_PGSQL_HARDENING_TEST',
    'RUN_LIVE_PGSQL_BATCH_TCL_TEST',
    'LIVE_PGSQL_DATABASE',
    'CACHE_STORE',
    'DB_CONNECTION',
    'DB_DATABASE',
    'DB_URL',
    'DB_DATABASE_OWNER',
    'DB_DATABASE_MAINTENANCE',
    'DB_DATABASE_ADMIN',
    'DB_DATABASE_PKS_KURIKULUM',
    'DB_DATABASE_PKS_KESISWAAN',
    'DB_DATABASE_PKS_SARPRAS',
    'DB_DATABASE_GURU_MAPEL',
    'DB_DATABASE_SISWA',
    'DB_DATABASE_TU',
    'DB_DATABASE_KEPSEK',
    'DB_DATABASE_WALI_KELAS',
    'PGPASSWORD',
    'P9_PG_CONNECTION'
)
$originalEnv = @{}
foreach ($name in $managedEnv) {
    $originalEnv[$name] = [Environment]::GetEnvironmentVariable($name, 'Process')
}

function Restore-ManagedEnvironment {
    foreach ($name in $managedEnv) {
        $value = $originalEnv[$name]
        if ($null -eq $value) {
            Remove-Item "Env:\$name" -ErrorAction SilentlyContinue
        }
        else {
            Set-Item "Env:\$name" $value
        }
    }
}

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

function Get-LaravelConnection([string]$ConnectionName) {
    $env:P9_PG_CONNECTION = $ConnectionName
    $configCode = @'
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$name = getenv('P9_PG_CONNECTION');
echo base64_encode(json_encode(config('database.connections.'.$name)));
'@
    $encodedConfig = & php -r $configCode
    if ($LASTEXITCODE -ne 0 -or -not $encodedConfig) {
        throw "Konfigurasi koneksi Laravel '$ConnectionName' tidak dapat dibaca."
    }

    $config = [Text.Encoding]::UTF8.GetString(
        [Convert]::FromBase64String([string]$encodedConfig.Trim())
    ) | ConvertFrom-Json

    if (-not $config.host -or -not $config.username) {
        throw "Konfigurasi koneksi '$ConnectionName' tidak lengkap."
    }

    return $config
}

function Assert-PestResult($Output, [string]$Label, [switch]$RequireTests) {
    $text = ($Output | Out-String)
    Write-Output $text

    $jsonLine = $Output |
        Where-Object { $_ -match '^\s*\{"tool":"pest"' } |
        Select-Object -Last 1
    if (-not $jsonLine) {
        throw "$Label tidak menghasilkan ringkasan JSON Pest."
    }

    $result = $jsonLine | ConvertFrom-Json
    if ($result.result -ne 'passed') {
        throw "$Label gagal: $($result.failures | ConvertTo-Json -Compress -Depth 6)"
    }
    if ([int]$result.failed -gt 0) {
        throw "$Label masih memiliki $($result.failed) tes gagal."
    }
    if ($result.PSObject.Properties.Name -contains 'skipped' -and [int]$result.skipped -gt 0) {
        throw "$Label memiliki $($result.skipped) tes skipped; tes skipped bukan tes lulus."
    }
    if ($RequireTests -and [int]$result.tests -lt 1) {
        throw "$Label tidak menjalankan tes apa pun."
    }

    Write-Output ("[{0}] lulus={1}, tes={2}, assertions={3}, skipped={4}" -f
        $Label,
        $result.passed,
        $result.tests,
        $result.assertions,
        $(if ($result.PSObject.Properties.Name -contains 'skipped') { $result.skipped } else { 0 }))

    # Simpan di scope skrip: output teks di atas tidak boleh ikut tertangkap
    # sebagai nilai kembalian fungsi.
    $script:LastPestResult = $result
}

try {
    Set-Location $projectRoot

    if ($ScratchDatabase -notmatch '^msbd_scratch_[A-Za-z0-9_]+$') {
        throw "Nama database '$ScratchDatabase' bukan database scratch yang diizinkan."
    }

    $maintenance = Get-LaravelConnection 'pgsql_maintenance'
    $owner = Get-LaravelConnection 'pgsql_owner'
    $psql = Resolve-PgTool 'psql' 'C:\Program Files\PostgreSQL\18\bin\psql.exe'
    $createdb = Resolve-PgTool 'createdb' 'C:\Program Files\PostgreSQL\18\bin\createdb.exe'

    $env:PGPASSWORD = [string]$maintenance.password
    $connectionArgs = @(
        '--no-password',
        '--host', [string]$maintenance.host,
        '--port', [string]$maintenance.port,
        '--username', [string]$maintenance.username
    )

    $exists = & $psql -X -A -t @connectionArgs -d postgres `
        -c "SELECT 1 FROM pg_database WHERE datname = '$ScratchDatabase'"
    if ($LASTEXITCODE -ne 0) {
        throw 'Gagal memeriksa keberadaan database scratch.'
    }

    if ($null -ne $exists -and ([string]$exists).Trim() -eq '1') {
        & $psql -X @connectionArgs -d postgres `
            -c "DROP DATABASE IF EXISTS `"$ScratchDatabase`" WITH (FORCE)"
        if ($LASTEXITCODE -ne 0) {
            throw "DROP DATABASE '$ScratchDatabase' gagal dengan exit code $LASTEXITCODE."
        }
    }

    & $createdb @connectionArgs --owner ([string]$owner.username) $ScratchDatabase
    if ($LASTEXITCODE -ne 0) {
        throw "createdb '$ScratchDatabase' gagal dengan exit code $LASTEXITCODE."
    }
    Write-Output "Scratch baru dibuat: $ScratchDatabase (owner $($owner.username))."

    $databaseEnv = @(
        'DB_DATABASE',
        'DB_DATABASE_OWNER',
        'DB_DATABASE_MAINTENANCE',
        'DB_DATABASE_ADMIN',
        'DB_DATABASE_PKS_KURIKULUM',
        'DB_DATABASE_PKS_KESISWAAN',
        'DB_DATABASE_PKS_SARPRAS',
        'DB_DATABASE_GURU_MAPEL',
        'DB_DATABASE_SISWA',
        'DB_DATABASE_TU',
        'DB_DATABASE_KEPSEK',
        'DB_DATABASE_WALI_KELAS'
    )
    foreach ($name in $databaseEnv) {
        Set-Item "Env:\$name" $ScratchDatabase
    }
    if ($StorageClone) {
        $resolvedStorageClone = (Resolve-Path $StorageClone).Path
        if (-not (Test-Path (Join-Path $resolvedStorageClone 'app'))) {
            throw "Storage clone '$resolvedStorageClone' tidak mempunyai folder app."
        }
        Set-Item 'Env:\LARAVEL_STORAGE_PATH' $resolvedStorageClone
    }
    Set-Item 'Env:\LIVE_PGSQL_DATABASE' $ScratchDatabase
    # Seeder demo memakai cache; sebelum DCL diterapkan, role login belum punya
    # akses tabel cache. Cache array hanya untuk proses seeding scratch ini.
    Set-Item 'Env:\CACHE_STORE' 'array'
    foreach ($name in @(
        'RUN_LIVE_PGSQL_WORKFLOW_TEST',
        'RUN_LIVE_PGSQL_REPORT_TEST',
        'RUN_LIVE_PGSQL_ASSESSMENT_TEST',
        'RUN_LIVE_PGSQL_P6_TEST',
        'RUN_LIVE_PGSQL_P7_TEST',
        'RUN_LIVE_PGSQL_P8_TEST',
        'RUN_LIVE_PGSQL_DEMO_GRADES_TEST',
        'RUN_LIVE_PGSQL_YEARFLOW_TEST',
        'RUN_LIVE_PGSQL_HARDENING_TEST',
        'RUN_LIVE_PGSQL_BATCH_TCL_TEST'
    )) {
        Set-Item "Env:\$name" '1'
    }

    Write-Output 'Membangun schema: checkpoint + seluruh migration...'
    & php artisan migrate:fresh --database=pgsql_owner `
        --schema-path=database/schema/pgsql-schema.sql --force
    if ($LASTEXITCODE -ne 0) {
        throw "migrate:fresh gagal dengan exit code $LASTEXITCODE."
    }

    Write-Output 'Menjalankan seeder demo melalui koneksi owner...'
    & php artisan db:seed --database=pgsql_owner --force
    if ($LASTEXITCODE -ne 0) {
        throw "db:seed gagal dengan exit code $LASTEXITCODE."
    }

    Write-Output 'Menerapkan DCL otoritatif...'
    & $psql -X -v ON_ERROR_STOP=1 @connectionArgs -d $ScratchDatabase `
        -f database/sql/dcl/02_privileges.sql
    if ($LASTEXITCODE -ne 0) {
        throw "Penerapan DCL gagal dengan exit code $LASTEXITCODE."
    }

    Write-Output 'Memastikan tidak ada migration tertunda...'
    $migrationOutput = & php artisan migrate --database=pgsql_owner --force 2>&1
    $migrationText = ($migrationOutput | Out-String)
    Write-Output $migrationText
    if ($LASTEXITCODE -ne 0) {
        throw "migrate verifikasi gagal dengan exit code $LASTEXITCODE."
    }
    if ($migrationText -match 'Pending|pending') {
        throw 'Masih ada migration tertunda setelah DCL dan seeding.'
    }

    Write-Output 'Menjalankan suite SQLite (Unit + Feature)...'
    # phpunit.xml memaksa DB_CONNECTION=sqlite, tetapi variabel proses DB_DATABASE
    # diutamakan Dotenv; set eksplisit agar suite SQLite tetap memakai :memory:.
    Set-Item 'Env:\DB_CONNECTION' 'sqlite'
    Set-Item 'Env:\DB_DATABASE' ':memory:'
    Set-Item 'Env:\DB_URL' ''
    $sqliteOutput = & php artisan test --compact 2>&1
    $sqliteExit = $LASTEXITCODE
    Assert-PestResult $sqliteOutput 'SQLite' -RequireTests
    $sqliteResult = $script:LastPestResult
    if ($sqliteExit -ne 0) {
        throw "Suite SQLite keluar dengan kode $sqliteExit."
    }

    Write-Output 'Menjalankan suite integrasi PostgreSQL...'
    $integrationOutput = & php artisan test tests/Integration --compact 2>&1
    $integrationExit = $LASTEXITCODE
    Assert-PestResult $integrationOutput 'Integrasi PostgreSQL' -RequireTests
    $integrationResult = $script:LastPestResult
    if ($integrationExit -ne 0) {
        throw "Suite integrasi keluar dengan kode $integrationExit."
    }

    Write-Output ''
    Write-Output ("SELESAI: SQLite {0} tes / {1} assertions; integrasi {2} tes / {3} assertions; skipped 0." -f
        $sqliteResult.tests,
        $sqliteResult.assertions,
        $integrationResult.tests,
        $integrationResult.assertions)
}
catch {
    Write-Error $_
    exit 1
}
finally {
    if ($DropDatabase -and $ScratchDatabase -match '^msbd_scratch_[A-Za-z0-9_]+$') {
        try {
            if ($psql -and $connectionArgs) {
                & $psql -X @connectionArgs -d postgres `
                    -c "DROP DATABASE IF EXISTS `"$ScratchDatabase`" WITH (FORCE)" 2>$null
                Write-Output "Scratch dihapus: $ScratchDatabase."
            }
        }
        catch {
            Write-Warning "Gagal menghapus scratch '$ScratchDatabase': $_"
        }
    }

    Restore-ManagedEnvironment
    Set-Location $originalLocation
}
