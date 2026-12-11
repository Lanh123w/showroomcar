param(
    [string]$BackupDirectory = '',
    [string]$MysqlDump = ''
)

$ErrorActionPreference = 'Stop'
$projectRoot = Split-Path $PSScriptRoot -Parent
$xamppRoot = Split-Path (Split-Path $projectRoot -Parent) -Parent
if (-not $BackupDirectory) { $BackupDirectory = Join-Path $xamppRoot 'Showroomcar-backups' }
if (-not $MysqlDump) { $MysqlDump = if ($env:SHOWROOM_MYSQLDUMP) { $env:SHOWROOM_MYSQLDUMP } else { Join-Path $xamppRoot 'mysql\bin\mysqldump.exe' } }
if (-not (Test-Path -LiteralPath $MysqlDump -PathType Leaf)) { throw "Không tìm thấy mysqldump: $MysqlDump" }

$database = if ($env:SHOWROOM_DB_NAME) { $env:SHOWROOM_DB_NAME } else { 'showroomcar' }
$database = [string]$database
if ($database -notmatch '^[A-Za-z0-9_$-]+$') { throw 'Tên database không hợp lệ.' }
$hostName = if ($env:SHOWROOM_DB_HOST) { $env:SHOWROOM_DB_HOST } else { '127.0.0.1' }
$username = if ($env:SHOWROOM_DB_USER) { $env:SHOWROOM_DB_USER } else { 'root' }
$password = [string]$env:SHOWROOM_DB_PASSWORD
New-Item -ItemType Directory -Path $BackupDirectory -Force | Out-Null
$identity = [Security.Principal.WindowsIdentity]::GetCurrent().Name
$rules = @("${identity}:(OI)(CI)F", '*S-1-5-32-544:(OI)(CI)F', '*S-1-5-18:(OI)(CI)F')
& icacls.exe $BackupDirectory /inheritance:r /grant:r $rules | Out-Null
if ($LASTEXITCODE -ne 0) { throw 'Không thể giới hạn quyền truy cập thư mục bản sao lưu.' }
$stamp = Get-Date -Format 'yyyyMMdd-HHmmss'
$target = Join-Path $BackupDirectory "$database-$stamp.sql"
$previousMysqlPassword = $env:MYSQL_PWD
$env:MYSQL_PWD = $password
try {
    & $MysqlDump --host=$hostName --user=$username --default-character-set=utf8mb4 --single-transaction --routines --triggers --events --hex-blob --databases $database --result-file=$target
    if ($LASTEXITCODE -ne 0) {
        if (Test-Path -LiteralPath $target) { Remove-Item -LiteralPath $target -Force }
        throw "mysqldump kết thúc với mã lỗi $LASTEXITCODE."
    }
    Write-Output "Đã sao lưu database: $target"
} finally {
    if ($null -eq $previousMysqlPassword) { Remove-Item Env:MYSQL_PWD -ErrorAction SilentlyContinue }
    else { $env:MYSQL_PWD = $previousMysqlPassword }
}
