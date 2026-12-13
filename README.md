# Corro, simulador de bolsa

Juego de bolsa en el navegador: empiezas con 10.000 € e inviertes en un mercado simulado con empresas ficticias. Los precios son aleatorios, pero siguen las reglas de un mercado real.

> Es un juego educativo. Las empresas, los precios y las noticias son ficticios y nada de esto es asesoramiento financiero.

*English below.*

## Cómo jugar

Abre `index.html` en cualquier navegador moderno. No hace falta instalar nada ni conexión a internet: las tipografías (Barlow, licencia SIL Open Font License, ver `fonts/OFL.txt`) van incluidas en la carpeta `fonts`. La partida se guarda sola en el navegador. La primera vez se abre un recorrido guiado; puedes repetirlo con «Cómo se juega».

## Qué incluye

- **Precios realistas**: factores de mercado y de sector, volatilidad que llega en rachas (GARCH y régimen lento), colas gruesas (t de Student), saltos, curva de volatilidad intradía en U y gaps nocturnos. El panel «¿Se comporta como un valor real?» lo comprueba en directo.
- **Noticias que agitan el mercado**: rumores que se confirman o se desmienten, reacciones graduales o exageradas, contagio sectorial, estrangulamientos de cortos y crisis que se desarrollan durante días con desenlaces distintos.
- **Calendario con consenso**: resultados, dividendos, datos de inflación y reuniones del banco central. Solo mueve la bolsa lo que sorprende.
- **Vida corporativa**: OPAs (que pueden fracasar), quiebras, salidas a bolsa y splits.
- **Operativa real**: horquilla, comisiones, impacto de las órdenes grandes, órdenes limitadas, stop y de subasta de apertura y cierre, validez de un día, cortos con coste de préstamo, apalancamiento hasta 5× con llamadas de margen, intereses ligados al tipo del banco central e impuestos anuales con la normativa española (regla de los dos meses, compensación de pérdidas durante 4 años y retención de dividendos a cuenta).
- **Fondo indexado** que replica el índice y reinvierte dividendos, y vista **Tu cuenta** para compararte con el índice.
- **Historial**: rentabilidad de cada año frente al índice y registro de operaciones, exportable a CSV.
- **Partidas en archivo**: descarga la partida y cárgala más tarde, en este navegador o en otro ordenador.
- **Escenarios** (mercado normal, lunes negro, crisis financiera, burbuja tecnológica) y **semillas**: con la misma semilla, el mercado evoluciona igual para todos.
- Español e inglés.

## Publicar en GitHub Pages

1. Crea un repositorio público en GitHub y sube `index.html`, la carpeta `fonts` y este `README.md`.
2. En el repositorio, ve a **Settings → Pages**, elige la rama `main` y la carpeta `/ (root)`.
3. En un par de minutos estará en `https://<tu-usuario>.github.io/<repositorio>/`.

## Partida compartida con contraseña (servidor con PHP)

Para jugar entre varias personas la misma partida, el juego puede servirse desde un hosting con PHP 8:

1. Copia `datos/config.example.php` como `datos/config.php` y pon la contraseña en `CLAVE` y un texto largo al azar en `SECRETO`.
2. Guarda los datos del FTP en `%USERPROFILE%\_netrc` y ejecuta `.\subir.ps1` (sube el juego a la carpeta `corro/`).
3. Entra en `https://tu-dominio/corro/`. Cada navegador pide la contraseña una vez y la recuerda un año; `?salir` cierra la sesión.

Hay una sola partida para todos y se guarda en el servidor cada 10 segundos. Si dos personas juegan a la vez, gana quien guarda primero y al otro se le carga esa partida, así que conviene jugar por turnos.

## Licencia

El código se publica con licencia MIT (ver `LICENSE`). Las tipografías Barlow de la carpeta `fonts` tienen su propia licencia, la SIL Open Font License 1.1 (ver `fonts/OFL.txt`).

---

# Corro, stock market simulator

A browser stock market game: you start with €10,000 and invest in a simulated market of fictional companies. Prices are random, but they follow the rules of a real market.

> It's an educational game. Companies, prices and news are fictional, and none of this is financial advice.

Open `index.html` in any modern browser; there's nothing to install. Your game saves automatically in the browser. Switch to English with the **ES / EN** button, or open the page with `?lang=en`.

Features: realistic price dynamics, news that moves markets (rumours, contagion, multi-day crises), a calendar with consensus forecasts, takeovers, bankruptcies, IPOs and splits, realistic trading costs and order types, short selling, leverage with margin calls, interest and tax, an index fund, scenarios and shareable seeds.

To publish on GitHub Pages: push `index.html`, the `fonts` folder and this README to a public repository, then enable **Settings → Pages** from the `main` branch, root folder.

License: the code is MIT-licensed (see `LICENSE`); the Barlow fonts in `fonts` are under the SIL Open Font License 1.1 (see `fonts/OFL.txt`).
