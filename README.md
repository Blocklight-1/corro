# Corro, simulador de bolsa

Juego de bolsa en el navegador: empiezas con 10.000 € e inviertes en un mercado simulado con empresas ficticias. Los precios son aleatorios, pero siguen las reglas de un mercado real.

> Es un juego educativo. Las empresas, los precios y las noticias son ficticios y nada de esto es asesoramiento financiero.

*English below.*

## Cómo jugar

Abre `index.html` en cualquier navegador moderno. No hace falta instalar nada ni conexión a internet: las tipografías (Barlow, licencia SIL Open Font License, ver `fonts/OFL.txt`) van incluidas en la carpeta `fonts`. La partida se guarda sola en el navegador. La primera vez se abre un recorrido guiado; puedes repetirlo con «Cómo se juega».

¿Quieres sacar el máximo beneficio? Lee la [guía de estrategia](GUIA.md): qué funciona y qué no, medido con el propio motor del juego.

## Qué incluye

- **Precios realistas**: factores de mercado y de sector, volatilidad que llega en rachas (GARCH y régimen lento), colas gruesas (t de Student), saltos, curva de volatilidad intradía en U y gaps nocturnos. El panel «¿Se comporta como un valor real?» lo comprueba en directo.
- **Noticias que agitan el mercado**: rumores que se confirman o se desmienten, reacciones graduales o exageradas, contagio sectorial, estrangulamientos de cortos y crisis que se desarrollan durante días con desenlaces distintos.
- **Calendario con consenso**: resultados, dividendos, datos de inflación y reuniones del banco central. Solo mueve la bolsa lo que sorprende.
- **Vida corporativa**: OPAs (que pueden fracasar), quiebras, salidas a bolsa y splits.
- **Operativa real**: horquilla, comisiones, impacto de las órdenes grandes, órdenes limitadas, stop y de subasta de apertura y cierre, validez de un día, cortos con coste de préstamo, apalancamiento hasta 5× con llamadas de margen, intereses ligados al tipo del banco central e impuestos anuales con la normativa española (regla de los dos meses, compensación de pérdidas durante 4 años y retención de dividendos a cuenta).
- **Inmuebles**: una ciudad ficticia de nueve barrios con pisos, locales, garajes y trasteros únicos. El precio del m² de cada barrio se mueve cada día, sube con la bolsa de hace unos meses y baja cuando suben los tipos. Compras al contado (8 % de impuesto, 10 % de IVA en obra nueva y 1,5 % de notaría y registro), pides un alquiler (cuanto más caro, más tarda en llegar un inquilino), lo anuncias a un precio o lo vendes ya con un 20 % de descuento. Cada mes cobras la renta y pagas el IBI y la comunidad. Se puede comprar con hipoteca (hasta el 80 % en vivienda y el 65 % en lo demás, de 5 a 30 años, a tipo fijo o variable, con una cuota que no pase del 35 % de los ingresos), pedir un préstamo con el inmueble de garantía, amortizar, reformar en tres niveles (con posibles retrasos y sobrecostes) y vender ya. Con tres cuotas sin pagar el banco embarga y, si no te pones al día, subasta el inmueble al 70 % a los dos meses. Los alquileres tributan un 21 % al cerrar el año (la vivienda, con reducción del 60 %) y las ganancias de las ventas van con las de las acciones. En la partida compartida cada inmueble es de una sola cartera. También hay solares y edificios viejos: pagas la obra, llega la licencia y al acabar tienes varios pisos. La ciudad tiene eventos de urbanismo, normativa, ciclo y burbuja, y sucesos (averías, derramas, okupas, inspecciones), que el admin activa por familias. En la partida compartida los jugadores se hacen ofertas y contraofertas por sus inmuebles, y las operaciones grandes de la cartera común pasan por la votación.
- **Fondo indexado** que replica el índice y reinvierte dividendos, y vista **Tu cuenta** para compararte con el índice.
- **Historial**: rentabilidad de cada año frente al índice y registro de operaciones, exportable a CSV.
- **Partidas en archivo**: descarga la partida y cárgala más tarde, en este navegador o en otro ordenador.
- **Escenarios** (mercado normal, lunes negro, crisis financiera, burbuja tecnológica) y **semillas**: con la misma semilla, el mercado evoluciona igual para todos.
- Español e inglés.

## Publicar en GitHub Pages

1. Crea un repositorio público en GitHub y sube `index.html`, la carpeta `fonts` y este `README.md`.
2. En el repositorio, ve a **Settings → Pages**, elige la rama `main` y la carpeta `/ (root)`.
3. En un par de minutos estará en `https://<tu-usuario>.github.io/<repositorio>/`.

## Versión cooperativa: partidas compartidas (servidor con PHP)

En la rama `cooperativa`, el juego se sirve desde un hosting con PHP 8 y varias personas juegan la misma partida:

- **Cuentas**: cada persona se registra con un código de invitación de un solo uso que crea el Dev y entra con su usuario (que no cambia y solo ve ella) y su contraseña. Los demás ven su **nick**. En su perfil ve sus partidas con su patrimonio, se une a otras con un código, crea partidas si el Dev le deja, y cambia el nick, la contraseña o cierra la sesión en los demás dispositivos. Cada navegador recuerda la sesión un año.
- **Partidas con nombre y temática** (uno de los escenarios y una descripción). Las crean las cuentas que el Dev autoriza; quien la crea es su admin. El admin añade a cada persona por su usuario o comparte un código de unión, puede vetarla y le da permisos: *jugar* (avanzar el tiempo), *operar*, *reiniciar* y *gestionar*.
- **Todos a la vez**: el mercado sale entero de la semilla y no depende de lo que haga nadie, así que cada navegador lo calcula igual siguiendo un reloj común del servidor. Cada persona tiene su cartera y además hay una común; las órdenes van al servidor, que les pone el instante del mercado en que se aplican (2 s por delante), y todos las aplican igual. La velocidad la vota cada uno con los botones de siempre: manda la mediana de los conectados que ya han votado (en un empate, la más lenta, salvo que Ajustes diga otra cosa), o la que fije el admin con «Fijar velocidad»; si no queda nadie, el mercado se para. Los botones marcan en lleno la velocidad real y subrayan tu voto, y debajo se lee quién la ha puesto. El servidor solo guarda la semilla, el reloj y las órdenes.
- **Todos calculan lo mismo**: al cerrar cada día y al quedarse el mercado en pausa, cada navegador manda una huella (un resumen de precios, carteras y azar) y el servidor las compara. Cada minuto uno sube una foto comprimida del estado, y quien entra empieza desde la última foto que nadie contradice en vez de recalcular la partida entera. Si dos huellas no coinciden, todos vuelven a la última foto buena y el desfase queda apuntado en el panel Dev. Si se sube una versión nueva del juego, los navegadores abiertos recargan solos. El admin fija la velocidad máxima de la partida (Sala > Ajustes > Economía viva).
- **Ventana «Sala»**: mensajes entre jugadores, diario de sesiones (quién jugó, cuándo y con qué resultado), resultado de las operaciones de cada uno, personas y permisos, copias de seguridad comprimidas (una al día durante 7 días y una antes de cada reinicio) y cambio de contraseña. El historial de operaciones indica quién hizo cada una. Las pestañas van en cuatro grupos (Comunidad, Competición, Administración y Mi cuenta), con un número en cada sección que tiene algo nuevo y un punto en su grupo; la Sala vuelve a donde la dejaste y Ajustes está dividido en apartados.
- **Jugadores y amigos**: el botón «Jugadores» de la barra (y la pestaña Sala > Jugadores) dice cuántos hay conectados, quiénes y qué velocidad vota cada uno. Desde ahí se pide amistad; la otra persona la acepta. En «Mis partidas» ves si tus amigos están conectados, respondes solicitudes, pides amistad por nick y añades a un amigo a las partidas que gestionas. El botón «Mis partidas» de la barra vuelve a ese panel sin cerrar la sesión.
- **Mensajes privados** (Sala > Mi cuenta): conversaciones de uno a uno, como en una app de mensajería. Se cifran en el navegador (ECDH P-256 y AES-GCM) con una clave del chat que nunca sale de él; el servidor guarda la llave privada cifrada, así que se leen desde cualquier navegador y ni el servidor ni el Dev pueden abrirlos. Entre amigos se escribe directamente; si no, el primer mensaje es una solicitud que hay que aceptar.
- **Competir**: apuestas entre jugadores (Sala > Apuestas: N días de juego, con o sin dinero de la cartera personal, y el reparto se elige al crearla), temporadas con final por años de juego o por fecha real (Sala > Ajustes; al acabar se guarda la clasificación y se empieza otra), nueve logros por cartera y tu puesto en la barra.
- **Perfiles**: al entrar en `/corro/` con la sesión iniciada ves tu perfil: monograma con color, nick, frase, estilo inversor, valor favorito, ciudad y desde cuándo juegas, tus partidas con su patrimonio y rentabilidad, amigos y buscador de jugadores; desde ahí entras a jugar (`?jugar`). El perfil de otra persona se abre en `?perfil=` y cada apartado (presentación, partidas y resultados, cartera) lo ve quien elijas: todo el mundo, compañeros de partida y amigos, solo amigos o nadie. Los resultados no se los inventa nadie: cada navegador calcula las carteras de todos y manda el patrimonio de cada una al cerrar el día; el servidor lo da por **confirmado** cuando dos cuentas distintas mandan la misma cifra (si juegas solo, queda pendiente hasta que otro jugador entra). Dentro de la partida, la ficha de cada jugador enseña su evolución frente al índice, su puesto, su mejor y peor operación, su actividad reciente y su cartera (según su privacidad), y desde ella se le pide amistad, se le escribe, se le reta a una apuesta o se compara con la tuya.
- **Logros de cuenta y clasificación global**: seis logros con bronce, plata y oro (Campeón, Rentable, Mejor que el índice, Veterano, Viajero y Sociable) que salen solo de datos confirmados o guardados en el servidor; cada uno desbloquea un emblema para usar como imagen del perfil, y tres de ellos se enseñan en la vitrina. La clasificación (`?clasificacion`) tiene tablas de logros, dinero, temporadas y ganar al índice, para siempre o este mes, y solo incluye a quien enseña ese apartado a todo el mundo. La ganadora de cada temporada la calcula el servidor con los patrimonios confirmados. El Dev puede ver los perfiles completos y queda apuntado en su panel.
- **Más cosas**: reacciones con símbolos a las noticias del teletipo, aviso de solicitudes de amistad, abandonar una partida desde «Mis partidas» y tema claro en el menú «Más».
- **Barra ordenada**: a la izquierda, la velocidad; a la derecha, la partida, tu cartera, Jugadores, Sala y Mis partidas. Lo demás (tutorial, historial, guardar, nueva partida, idioma y semilla) está en el menú «Más». El calendario y «¿Se comporta como un valor real?» se pliegan desde su título. Los paneles se agrandan y encogen arrastrando los tiradores (columnas, gráfico, paneles de la derecha y la esquina de Sala e Inmuebles); doble clic vuelve al tamaño original, y en la partida compartida se guarda en la cuenta.
- **Ajustes de la partida** (Sala > Ajustes, para quien tiene *gestionar*): el admin activa o desactiva el resumen al entrar, la votación de operaciones grandes de la cartera común (desde un importe, y opcionalmente al subir el apalancamiento), los avisos de precio, las notas en los valores, los retos (patrimonio objetivo, no bajar de un porcentaje, diversificar, ganar al índice), el registro de acciones de admin y gestores, el aviso en el título de la pestaña, las menciones con @ y el modo lento del chat (un mensaje cada tantos segundos; quien gestiona no espera), el chat siempre visible (panel plegable en la columna derecha), la actividad en directo de los demás (un aviso breve cuando alguien opera, cambia su voto de velocidad, entra o sale) y los avisos del sistema (notificaciones del navegador con la pestaña en segundo plano: menciones, votaciones aprobadas y cambios de velocidad mientras estás en pausa; cada persona las activa en Sala > Mi cuenta).
- **Panel Dev**, en pestañas (Invitaciones, Cuentas, Partidas) con buscador: crea y anula invitaciones y copia su enlace de registro; restablece contraseñas, bloquea cuentas y decide cuáles crean partidas; en cada partida veta, cambia el admin, borra o la descarga (se puede cargar con «Cargar partida») y muestra las últimas acciones de admin y Dev. Lo que hace el Dev queda siempre en el registro de la partida.

Para instalarlo: copia `datos/config.example.php` como `datos/config.php` y rellena `SECRETO`, `DEV_ACCESO` y `DEV_PANEL` (los dos códigos del panel Dev, en `?dev`); guarda los datos del FTP en `%USERPROFILE%\_netrc` y ejecuta `.\subir.ps1`, que lo sube a `public/corro/` sin tocar las partidas guardadas.

**App para Android**: la web se instala como app (PWA) y hay una APK que la abre a pantalla completa con la misma cuenta y las mismas partidas (Trusted Web Activity). Cómo generarla y firmarla, en [ANDROID.md](ANDROID.md).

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
