param(
    [Parameter(Mandatory = $true)]
    [string]$BackupFile,
    [string]$PrimaryDatabase = 'msbd_tubes_kel7',
    [string]$TargetDatabase = 'msbd_scratch_e2e',
    [switch]$ReplaceExistingScratch
)

$ErrorActionPreference = 'Stop'
$originalPassword = $env:PGPASSWORD
$originalConnection = $env:P9_PG_CONNECTION
$projectRoot = Resolve-Path (Join-Path $PSScriptRoot '..\..\..')
$backupPath = (Resolve-Path -LiteralPath $BackupFile).Path
$tocPath = Join-Path (Split-Path -Parent $backupPath) 'e2e_filtered_restore.list'

function Get-LaravelConnection([string]$Name) {
    $env:P9_PG_CONNECTION = $Name
    $configCode = @'
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$name = getenv('P9_PG_CONNECTION');
echo base64_encode(json_encode(config('database.connections.'.$name)));
'@
    $encoded = & php -r $configCode
    if ($LASTEXITCODE -ne 0 -or -not $encoded) {
        throw "Konfigurasi koneksi '$Name' tidak dapat dibaca."
    }

    return [Text.Encoding]::UTF8.GetString(
        [Convert]::FromBase64String([string]$encoded.Trim())
    ) | ConvertFrom-Json
}

function Resolve-PgTool([string]$Name, [string]$Fallback) {
    $command = Get-Command $Name -ErrorAction SilentlyContinue
    if ($command) {
        return $command.Source
    }

    if (Test-Path -LiteralPath $Fallback) {
        return $Fallback
    }

    throw "$Name tidak ditemukan."
}

try {
    Set-Location $projectRoot

    if ($TargetDatabase -notmatch '^msbd_scratch_[A-Za-z0-9_]+$') {
        throw 'Target bukan database scratch yang diizinkan.'
    }
    if ($PrimaryDatabase -ne 'msbd_tubes_kel7' -or $env:DB_DATABASE -ne $PrimaryDatabase) {
        throw 'DB_DATABASE harus secara eksplisit menunjuk ke database utama untuk preflight read-only.'
    }

    $maintenance = Get-LaravelConnection 'pgsql_maintenance'
    $owner = Get-LaravelConnection 'pgsql_owner'
    if ($maintenance.database -ne $PrimaryDatabase -or $owner.database -ne $PrimaryDatabase) {
        throw 'Koneksi maintenance/owner tidak menunjuk ke DB_DATABASE yang direncanakan.'
    }
    if ($owner.username -ne 'app_owner') {
        throw "Koneksi owner menggunakan '$($owner.username)', bukan app_owner."
    }

    $pgRestore = Resolve-PgTool 'pg_restore' 'C:\Program Files\PostgreSQL\18\bin\pg_restore.exe'
    $createdb = Resolve-PgTool 'createdb' 'C:\Program Files\PostgreSQL\18\bin\createdb.exe'
    $psql = Resolve-PgTool 'psql' 'C:\Program Files\PostgreSQL\18\bin\psql.exe'
    $env:PGPASSWORD = [string]$maintenance.password
    $connectionArgs = @(
        '--no-password',
        '--host', [string]$maintenance.host,
        '--port', [string]$maintenance.port,
        '--username', [string]$maintenance.username
    )

    Write-Output "DB_DATABASE=$PrimaryDatabase connection=pgsql_maintenance command=psql preflight (read-only)"
    $preflight = & $psql -X -A -t @connectionArgs --dbname $PrimaryDatabase `
        -c "SELECT current_database() || '|' || EXISTS (SELECT 1 FROM pg_database WHERE datname = '$TargetDatabase') || '|' || COALESCE((SELECT pg_get_userbyid(datdba) FROM pg_database WHERE datname = '$TargetDatabase'), '-') || '|' || (SELECT count(*)::text FROM pg_stat_activity WHERE datname = '$TargetDatabase' AND pid <> pg_backend_pid())"
    if ($LASTEXITCODE -ne 0 -or [string]$preflight -notmatch '^msbd_tubes_kel7\|(true|false)\|[^|]+\|\d+$') {
        throw "Preflight gagal: $preflight"
    }

    $preflightParts = ([string]$preflight).Trim().Split('|')
    if ($preflightParts[1] -eq 'true') {
        Write-Output "DB_DATABASE=$TargetDatabase connection=pgsql_maintenance command=psql scratch inspection (read-only)"
        $scratchInspection = & $psql -X -A -t @connectionArgs --dbname $TargetDatabase `
            -c "SELECT current_database() || '|' || (SELECT count(*) FROM information_schema.tables WHERE table_schema = 'public' AND table_type = 'BASE TABLE') || '|' || (SELECT count(*) FROM pg_class c JOIN pg_namespace n ON n.oid = c.relnamespace WHERE n.nspname = 'public' AND c.relkind IN ('v','m')) || '|' || (SELECT count(*) FROM pg_proc p JOIN pg_namespace n ON n.oid = p.pronamespace WHERE n.nspname = 'public') || '|' || (SELECT count(*) FROM pg_trigger t JOIN pg_class c ON c.oid = t.tgrelid JOIN pg_namespace n ON n.oid = c.relnamespace WHERE n.nspname = 'public' AND NOT t.tgisinternal) || '|' || (SELECT count(*) FROM pg_policies WHERE schemaname = 'public') || '|' || (SELECT string_agg(extname, ',' ORDER BY extname) FROM pg_extension)"
        if ($preflightParts[2] -ne 'app_owner' -or $preflightParts[3] -ne '0') {
            throw "Target scratch tidak dimiliki app_owner atau masih memiliki koneksi: $preflight"
        }
        if ($LASTEXITCODE -ne 0) {
            throw "Pemeriksaan target scratch gagal: $scratchInspection"
        }
        if ([string]$scratchInspection -notmatch '^msbd_scratch_e2e\|\d+\|\d+\|\d+\|\d+\|\d+\|plpgsql$') {
            throw "Pemeriksaan target scratch tidak valid: $scratchInspection"
        }
        $scratchParts = ([string]$scratchInspection).Trim().Split('|')
        $isEmpty = ($scratchParts[1..5] -join '|') -eq '0|0|0|0|0'
        if (-not $isEmpty -and (-not $ReplaceExistingScratch -or $TargetDatabase -ne 'msbd_scratch_e2e')) {
            throw "Target sudah berisi objek; perlu verifikasi dan izin eksplisit untuk mengganti klon E2E ini: $scratchInspection"
        }

        Write-Output "DB_DATABASE=$TargetDatabase connection=pgsql_maintenance command=DROP DATABASE verified scratch only"
        & $psql -X @connectionArgs --dbname $PrimaryDatabase `
            -c "DROP DATABASE `"$TargetDatabase`" WITH (FORCE)"
        if ($LASTEXITCODE -ne 0) {
            throw "DROP DATABASE scratch kosong gagal dengan exit code $LASTEXITCODE."
        }
    }
    elseif ($preflightParts[0] -ne $PrimaryDatabase) {
        throw "Koneksi preflight bukan database utama: $preflight"
    }

    Write-Output 'Membaca TOC backup dan menyiapkan daftar tanpa extension contrib...'
    $toc = @(& $pgRestore --list $backupPath)
    if ($LASTEXITCODE -ne 0) {
        throw 'pg_restore --list gagal.'
    }

    Write-Output "DB_DATABASE=$PrimaryDatabase connection=pgsql_maintenance command=psql catalog read-only for btree_gist members"
    $memberSql = @"
SELECT p.proname || E'\t' || pg_get_function_identity_arguments(p.oid) || E'\t' ||
       (SELECT count(*) FROM pg_proc p2
        WHERE p2.pronamespace = p.pronamespace AND p2.proname = p.proname)::text || E'\t' ||
       (SELECT count(*) FROM pg_proc p2
        JOIN pg_depend d2 ON d2.classid = 'pg_proc'::regclass
            AND d2.objid = p2.oid
            AND d2.refclassid = 'pg_extension'::regclass
            AND d2.deptype = 'e'
        JOIN pg_extension e2 ON e2.oid = d2.refobjid AND e2.extname = 'btree_gist'
        WHERE p2.pronamespace = p.pronamespace AND p2.proname = p.proname)::text
FROM pg_proc p
JOIN pg_depend d ON d.classid = 'pg_proc'::regclass
    AND d.objid = p.oid
    AND d.refclassid = 'pg_extension'::regclass
    AND d.deptype = 'e'
JOIN pg_extension e ON e.oid = d.refobjid AND e.extname = 'btree_gist'
JOIN pg_namespace n ON n.oid = p.pronamespace
WHERE n.nspname = 'public'
ORDER BY p.proname, pg_get_function_identity_arguments(p.oid)
"@
    $membersOutput = & $psql -X -A -t @connectionArgs --dbname $PrimaryDatabase -c $memberSql
    if ($LASTEXITCODE -ne 0) {
        throw 'Query katalog anggota btree_gist gagal.'
    }

    $memberNames = @{}
    $memberSignatures = @{}
    $extensionFunctionCount = 0
    foreach ($memberLine in $membersOutput) {
        $parts = ([string]$memberLine).Split("`t")
        if ($parts.Count -eq 4) {
            $name = $parts[0].Trim().ToLowerInvariant()
            $signature = $name + '(' + (($parts[1] -replace '\s+', ' ').Trim().ToLowerInvariant()) + ')'
            $memberNames[$name] = [pscustomobject]@{
                TotalOverloads = [int]$parts[2]
                ExtensionOverloads = [int]$parts[3]
            }
            $memberSignatures[$signature] = $true
            $extensionFunctionCount++
        }
    }

    $filtered = New-Object System.Collections.Generic.List[string]
    $extensionExcluded = 0
    $commentExcluded = 0
    $aclExcluded = 0
    foreach ($line in $toc) {
        if ($line -match '^\s*\d+;\s+\d+\s+\d+\s+EXTENSION\s+-\s+btree_gist(?:\s|$)') {
            $filtered.Add(';' + $line)
            $extensionExcluded++
            continue
        }
        if ($line -match '^\s*\d+;\s+\d+\s+\d+\s+COMMENT\s+-\s+EXTENSION\s+btree_gist(?:\s|$)') {
            $filtered.Add(';' + $line)
            $commentExcluded++
            continue
        }
        if ($line -match '^\s*\d+;\s+\d+\s+\d+\s+ACL\s+public\s+FUNCTION\s+([^(]+)\((.*)\)\s+\S+\s*$') {
            $key = $matches[1].Trim().ToLowerInvariant() + '(' +
                (($matches[2] -replace '\s+', ' ').Trim().ToLowerInvariant()) + ')'
            $functionName = $matches[1].Trim().ToLowerInvariant()
            $signature = $functionName + '(' + (($matches[2] -replace '\s+', ' ').Trim().ToLowerInvariant()) + ')'
            $isUniqueMember = $memberNames.ContainsKey($functionName) `
                -and $memberNames[$functionName].TotalOverloads -eq $memberNames[$functionName].ExtensionOverloads
            if ($isUniqueMember -or $memberSignatures.ContainsKey($signature)) {
                $filtered.Add(';' + $line)
                $aclExcluded++
                continue
            }
        }
        $filtered.Add($line)
    }

    if ($extensionExcluded -ne 1 -or $commentExcluded -ne 1 -or $aclExcluded -lt 1) {
        throw "Filter TOC tidak sesuai: extension=$extensionExcluded, comment=$commentExcluded, ACL=$aclExcluded."
    }
    Set-Content -LiteralPath $tocPath -Value $filtered -Encoding ASCII
    Write-Output "toc_entries=$($toc.Count) filtered_entries=$($filtered.Count) extension_excluded=$extensionExcluded comment_excluded=$commentExcluded extension_member_functions=$extensionFunctionCount extension_member_acl_excluded=$aclExcluded"

    Write-Output "DB_DATABASE=$TargetDatabase connection=pgsql_maintenance command=createdb --owner app_owner"
    & $createdb @connectionArgs --owner app_owner $TargetDatabase
    if ($LASTEXITCODE -ne 0) {
        throw "createdb gagal dengan exit code $LASTEXITCODE. Scratch tidak dihapus."
    }

    Write-Output "DB_DATABASE=$TargetDatabase connection=pgsql_maintenance command=pg_restore preserving owners and ACLs"
    & $pgRestore --exit-on-error --no-password @connectionArgs --dbname $TargetDatabase `
        --use-list $tocPath $backupPath 2>&1
    if ($LASTEXITCODE -ne 0) {
        throw "pg_restore gagal dengan exit code $LASTEXITCODE. Scratch dipertahankan untuk diagnosis."
    }

    Write-Output "Restore selesai pada $TargetDatabase; opsi --no-owner, --no-privileges, --role, dan --clean tidak digunakan."
    Write-Output "TOC tersaring: $tocPath"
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
}
