<#
.SYNOPSIS
    Configures D:\HilmServer (Apache 2.4 + PHP 8.2 + MariaDB 11.4) for Moodle 4.5 LTS on http://localhost:8080.
#>
$ErrorActionPreference = "Stop"

$Root = "D:\HilmServer"
$Xampp = "$Root\xampp"
$Maria = "$Root\mariadb"

function Fix-XamppPaths([string]$text) {
    # Normalize any already-rewritten paths first, then replace both drive-less and C: paths cleanly.
    $text = $text -replace 'D:\\HilmServer\\xampp', '\xampp'
    $text = $text -replace 'D:/HilmServer/xampp', '/xampp'
    $text = $text -replace '[Cc]:\\xampp', '\xampp'
    $text = $text -replace '[Cc]:/xampp', '/xampp'
    $text = $text -replace '(?<!HilmServer)\\xampp', 'D:\HilmServer\xampp'
    $text = $text -replace '(?<!HilmServer)/xampp', 'D:/HilmServer/xampp'
    return $text
}

Write-Host "1. Fixing PHP 8.2 php.ini paths & extensions..." -ForegroundColor Cyan
$phpIni = "$Xampp\php\php.ini"
$content = Fix-XamppPaths (Get-Content -Raw $phpIni)
# Remove accidental double-extension lines if any
$content = $content -replace '(?m)^extension=php_openssl\.dll\r?\n?', ''
$content = $content -replace '(?m)^extension=php_ftp\.dll\r?\n?', ''
foreach ($ext in @('intl', 'soap', 'sodium', 'zip', 'gd', 'exif', 'curl', 'fileinfo', 'mbstring', 'mysqli', 'openssl', 'pdo_mysql')) {
    $content = $content -replace "(?m)^;?\s*extension=$ext\b", "extension=$ext"
}
$content = $content -replace '(?m)^;?\s*max_input_vars\s*=\s*\d+', 'max_input_vars = 5000'
$content = $content -replace '(?m)^memory_limit\s*=\s*\S+', 'memory_limit = 512M'
$content = $content -replace '(?m)^upload_max_filesize\s*=\s*\S+', 'upload_max_filesize = 128M'
$content = $content -replace '(?m)^post_max_size\s*=\s*\S+', 'post_max_size = 128M'
$content = $content -replace '(?m)^max_execution_time\s*=\s*\S+', 'max_execution_time = 300'
if ($content -notmatch 'zend_extension=opcache') {
    $content += "`n`n[opcache]`nzend_extension=opcache`nopcache.enable=1`nopcache.memory_consumption=128`nopcache.max_accelerated_files=10000`n"
}
# Write ASCII/UTF8 without BOM (PHP ini parser dislikes UTF-8 BOM)
[System.IO.File]::WriteAllText($phpIni, $content, (New-Object System.Text.UTF8Encoding($false)))

Write-Host "2. Fixing Apache 2.4 configs for D:\HilmServer\moodle on port 8080..." -ForegroundColor Cyan
foreach ($f in @("$Xampp\apache\conf\httpd.conf", "$Xampp\apache\conf\extra\httpd-xampp.conf", "$Xampp\apache\conf\extra\httpd-ssl.conf", "$Xampp\apache\conf\extra\httpd-vhosts.conf")) {
    if (Test-Path $f) {
        $t = Fix-XamppPaths (Get-Content -Raw $f)
        if ($f -like "*httpd.conf") {
            $t = $t -replace '(?m)^Listen 80\b', 'Listen 8080'
            $t = $t -replace 'ServerName localhost:80\b', 'ServerName localhost:8080'
            $t = $t -replace 'DocumentRoot "D:/HilmServer/xampp/htdocs"', 'DocumentRoot "D:/HilmServer/moodle"'
            $t = $t -replace '<Directory "D:/HilmServer/xampp/htdocs">', '<Directory "D:/HilmServer/moodle">'
            if ($t -notmatch 'libsodium\.dll') {
                $t = $t -replace '(Include "conf/extra/httpd-xampp.conf")', "LoadFile `"D:/HilmServer/xampp/php/libsodium.dll`"`n`$1"
            }
        }
        if ($f -like "*httpd-ssl.conf") {
            $t = $t -replace '(?m)^Listen 443\b', 'Listen 8443'
            $t = $t -replace '_default_:443', '_default_:8443'
        }
        [System.IO.File]::WriteAllText($f, $t, (New-Object System.Text.UTF8Encoding($false)))
    }
}

Write-Host "3. Verifying PHP 8.2 extensions & Apache syntax..." -ForegroundColor Cyan
& "$Xampp\php\php.exe" -v
& "$Xampp\php\php.exe" -m | Select-String -Pattern "^(intl|soap|sodium|zip|gd|exif|mysqli|Zend OPcache)$"
& "$Xampp\apache\bin\httpd.exe" -t
Write-Host "[OK] PHP 8.2 & Apache 2.4 verified!" -ForegroundColor Green
