# Sube el juego al servidor FTP, en modo partida compartida con contraseña.
# La conexión la saca de %USERPROFILE%\_netrc (servidor, usuario y contraseña), así que la contraseña no aparece aquí.
#   .\subir.ps1 -Listar          muestra qué hay en el servidor
#   .\subir.ps1                  sube el juego a public/corro/ (https://tu-dominio/corro/)
#   .\subir.ps1 -Destino otra    lo sube a otra carpeta
# Nunca sube datos/partida.php: la partida que haya en el servidor no se toca.
param(
    # el certificado TLS del hosting es para el nombre del servidor, no para ftp.<tu-dominio> (los dos son la misma máquina)
    [string]$Servidor = 'paul.cloudserver18.com',
    [string]$Cuenta = 'ftp.iei34618remigiomoralesbermudez.com',   # el nombre que aparece en _netrc
    [string]$Destino = 'public/corro',   # public/ es la raíz de la web
    [switch]$Listar
)
$ErrorActionPreference = 'Stop'
$netrc = Join-Path $env:USERPROFILE '_netrc'
if (-not (Test-Path $netrc)) { throw "Falta $netrc con los datos de acceso al FTP." }
# copia temporal de _netrc con el nombre del servidor en lugar del de la cuenta; se borra al terminar
$netrcTmp = Join-Path ([IO.Path]::GetTempPath()) "corro-netrc-$PID"
[IO.File]::WriteAllText($netrcTmp, ([IO.File]::ReadAllText($netrc) -replace [regex]::Escape($Cuenta), $Servidor))
# --ssl-reqd: la contraseña nunca viaja sin cifrar
$base = @('--netrc-file', $netrcTmp, '--ssl-reqd', '--silent', '--show-error', '--fail')
try {

if ($Listar) {
    & curl.exe @base "ftp://$Servidor/$(if ($PSBoundParameters.ContainsKey('Destino')) { "$Destino/" })"
    if ($LASTEXITCODE) { throw "No se pudo listar (curl devolvió $LASTEXITCODE)." }
    return
}

$raiz = $PSScriptRoot
$config = Join-Path $raiz 'datos\config.php'
if (-not (Test-Path $config)) { throw 'Falta datos\config.php: cópialo de datos\config.example.php y pon la contraseña.' }
if ((Get-Content $config -Raw) -match "CLAVE = 'cambia-esto'") { throw 'Pon la contraseña en datos\config.php (CLAVE) antes de subir.' }

# el juego se sirve desde datos/juego.php: index.html con una cabecera que impide abrirlo directamente
$tmp = Join-Path ([IO.Path]::GetTempPath()) 'corro-juego.php'
[IO.File]::WriteAllText($tmp, "<?php exit; ?>`n" + [IO.File]::ReadAllText((Join-Path $raiz 'index.html')), (New-Object Text.UTF8Encoding $false))

$archivos = [ordered]@{
    'index.php'          = 'index.php'
    'api.php'            = 'api.php'
    'privado.js'         = 'privado.js'
    'sw.js'              = 'sw.js'
    'manifest.webmanifest' = 'manifest.webmanifest'
    '.htaccess'          = '.htaccess'
    'datos/.htaccess'    = 'datos\.htaccess'
    'datos/comun.php'    = 'datos\comun.php'
    'datos/vista.php'    = 'datos\vista.php'
    'datos/dev.php'      = 'datos\dev.php'
    'datos/config.php'   = 'datos\config.php'
    'datos/juego.php'    = $tmp
}
Get-ChildItem (Join-Path $raiz 'fonts') -File | ForEach-Object { $archivos["fonts/$($_.Name)"] = "fonts\$($_.Name)" }
Get-ChildItem (Join-Path $raiz 'iconos') -File | ForEach-Object { $archivos["iconos/$($_.Name)"] = "iconos\$($_.Name)" }
# la APK (TWA) comprueba que la web es suya con /.well-known/assetlinks.json en la raíz del dominio, no en la carpeta del juego
if (Test-Path (Join-Path $raiz 'android\assetlinks.json')) { $archivos["../.well-known/assetlinks.json"] = 'android\assetlinks.json' }

foreach ($remoto in $archivos.Keys) {
    $local = $archivos[$remoto]
    if (-not [IO.Path]::IsPathRooted($local)) { $local = Join-Path $raiz $local }
    Write-Host "Subiendo $remoto"
    & curl.exe @base --ftp-create-dirs -T $local "ftp://$Servidor/$Destino/$remoto"
    if ($LASTEXITCODE) { throw "No se pudo subir $remoto (curl devolvió $LASTEXITCODE)." }
}
Remove-Item $tmp
Write-Host "Listo. Abre la carpeta '$Destino' de tu web en el navegador."
} finally { Remove-Item $netrcTmp -ErrorAction SilentlyContinue }
