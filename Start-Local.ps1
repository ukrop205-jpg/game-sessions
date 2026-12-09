$ErrorActionPreference = 'Stop'

Push-Location $PSScriptRoot
try {
    $databaseRoot = Join-Path $PSScriptRoot '../../work/mariadb'
    $databaseExe = Join-Path $databaseRoot 'mariadb-11.4.14-winx64/bin/mariadbd.exe'
    $databaseData = Join-Path $databaseRoot 'data'

    if (Test-Path -LiteralPath $databaseExe) {
        $databaseClient = [System.Net.Sockets.TcpClient]::new()
        try {
            $databaseClient.Connect('127.0.0.1', 33077)
        } catch [System.Net.Sockets.SocketException] {
            Start-Process -FilePath $databaseExe -ArgumentList @(
                '--no-defaults', ('--datadir="{0}"' -f (Resolve-Path -LiteralPath $databaseData).Path),
                '--bind-address=127.0.0.1', '--port=33077', '--console'
            ) -WindowStyle Hidden -RedirectStandardOutput (Join-Path $databaseRoot 'launcher.out.log') `
                -RedirectStandardError (Join-Path $databaseRoot 'launcher.err.log')
        } finally {
            $databaseClient.Dispose()
        }
    }

    $siteClient = [System.Net.Sockets.TcpClient]::new()
    try {
        $siteClient.Connect('127.0.0.1', 8001)
        Write-Output 'Сайт уже запущено. Відкрийте http://127.0.0.1:8001'
        return
    } catch [System.Net.Sockets.SocketException] {
        $cacheRoot = Join-Path ([IO.Path]::GetTempPath()) ('game-sessions-' + [guid]::NewGuid().ToString('N'))
        New-Item -ItemType Directory -Path $cacheRoot | Out-Null
        $env:APP_PACKAGES_CACHE = Join-Path $cacheRoot 'packages.php'
        $env:APP_SERVICES_CACHE = Join-Path $cacheRoot 'services.php'

        Push-Location public
        try {
            php -S 127.0.0.1:8001 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
        } finally {
            Pop-Location
        }
    } finally {
        $siteClient.Dispose()
    }
} finally {
    Pop-Location
}
