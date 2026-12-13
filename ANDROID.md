# Corro en Android (APK)

La APK es una *Trusted Web Activity* (TWA): abre la web de Corro dentro de Chrome a pantalla completa, con su icono y sin barra de dirección. No hay una segunda versión del juego: lo que subes con `.\subir.ps1` es lo que ve la APK, con la misma cuenta, las mismas partidas y la misma cookie de sesión. Solo hace falta generar otra APK si cambias el nombre, el icono o los colores del `manifest.webmanifest`.

En el móvil hace falta Chrome (viene de serie en casi todos los Android). Sin él, Corro se abre en una pestaña del navegador que haya.

## 1. Instalar lo necesario (una vez)

1. Node.js (ya lo tienes).
2. Bubblewrap, la herramienta de Google que hace la APK:

   ```powershell
   npm install -g @bubblewrap/cli
   ```

   La primera vez que lo uses te pregunta si descarga él el JDK 17 y el SDK de Android: contesta que sí. No hace falta Android Studio.

## 2. Crear el proyecto Android (una vez)

Hazlo fuera del repositorio, por ejemplo en `C:\dev\corro-android`:

```powershell
mkdir C:\dev\corro-android; cd C:\dev\corro-android
bubblewrap init --manifest https://aprendizajeseconomicos.iei34618remigiomoralesbermudez.com/corro/manifest.webmanifest
```

Respuestas:

- Nombre, colores, icono y URL de inicio: deja lo que propone (los saca del manifest).
- *Application ID*: deja el que propone o pon uno tuyo, p. ej. `com.aprendizajeseconomicos.corro`. No se puede cambiar después.
- *Enable notifications*: **sí**.
- *Key store location*: `%USERPROFILE%\corro-firma\corro.keystore` (fuera de git).
- *Key name*: `corro`.
- Te pide dos contraseñas (del almacén y de la clave) y crea la clave de firma. Usa contraseñas largas y guárdalas en tu gestor de contraseñas.

## 3. Generar la APK firmada

```powershell
cd C:\dev\corro-android
bubblewrap build
```

Pide las dos contraseñas y deja `app-release-signed.apk` (para instalar a mano) y `app-release-bundle.aab` (para Google Play).

## 4. Demostrar que la web es tuya (assetlinks.json)

Sin este archivo la app funciona, pero enseña una barra con la URL arriba.

```powershell
bubblewrap fingerprint generateAssetLinks --output="C:\dev\Juego Bolsa\android\assetlinks.json"
cd "C:\dev\Juego Bolsa"; .\subir.ps1
```

`subir.ps1` lo sube a `/.well-known/assetlinks.json`, en la raíz del dominio. Solo lleva el nombre del paquete y la huella pública de la clave: puede ir a git.

## 5. Instalar en el móvil

Copia `app-release-signed.apk` al móvil y ábrelo (permite «instalar apps de origen desconocido» para el explorador de archivos), o con el cable USB y la depuración activada:

```powershell
& "$env:LOCALAPPDATA\Android\Sdk\platform-tools\adb.exe" install -r app-release-signed.apk
```

## La clave de firma

- Está en `%USERPROFILE%\corro-firma\corro.keystore`. **Nunca** va a git ni se comparte.
- Haz una copia en un USB o en otro disco y guarda las dos contraseñas en tu gestor de contraseñas.
- Si la pierdes no podrás actualizar la app instalada: habría que desinstalarla y poner una nueva con otra huella (y volver a generar `assetlinks.json`).

## Avisos

Son avisos locales: salen cuando pasa algo en la partida mientras Corro está abierto o en segundo plano desde hace poco. Se activan igual que en el PC, desde el botón de avisos de «Mi cuenta», y Android pide el permiso la primera vez. Con la app cerrada del todo no llegan (eso necesitaría Web Push en el servidor).

## Alternativa: con Android Studio

El proyecto está en `C:\dev\corro-android`. No lleva código, solo la configuración y una dependencia (`androidbrowserhelper`).

1. Ábrelo en Android Studio. La primera vez, Gradle descarga esa librería.
2. Ve a «Build > Generate Signed App Bundle or APK… > APK > Create new…» y guarda la clave en `%USERPROFILE%\corro-firma\corro.jks` con el alias `corro`. Elige «release».
3. La APK queda en `C:\dev\corro-android\app\release\app-release.apk`.
4. Para `assetlinks.json`, saca la huella SHA-256 (pide la contraseña):

   ```powershell
   & "C:\Program Files\Android\Android Studio\jbr\bin\keytool.exe" -list -v -keystore "$env:USERPROFILE\corro-firma\corro.jks" -alias corro
   ```

   Pégala en `android\assetlinks.json` de este repositorio y ejecuta `.\subir.ps1`:

   ```json
   [{"relation":["delegate_permission/common.handle_all_urls"],
     "target":{"namespace":"android_app","package_name":"com.aprendizajeseconomicos.corro",
               "sha256_cert_fingerprints":["AA:BB:…"]}}]
   ```
