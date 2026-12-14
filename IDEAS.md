# Ideas para más adelante

## Para la próxima sesión (pedido el 15-12-2026)

1. **Inmuebles, fase 3**: solares y edificios (construir y rehabilitar), venta entre jugadores con negociación, eventos inmobiliarios (urbanismo, normativa, ciclo y burbuja, sucesos) con sus ajustes para el admin y para cada jugador, y votación de la cartera común para las compras grandes.
2. **Revisar movimientos erráticos al hacer clic**: que los paneles y ventanas no salten, se desplacen ni cambien de tamaño de forma rara al pulsar botones, pestañas o filas. *Por aclarar con el usuario: en qué pantallas lo ha visto y qué se mueve.*
3. **Chats con proporciones correctas** (todos: chat de la partida, panel de chat siempre visible y mensajes privados, en la Sala y en el perfil): que se vean bien y no falte nada. Ejemplo visto en ordenador, en Sala > Mi cuenta > Mensajes privados: la conversación queda cortada por abajo y no se ve el campo para escribir ni el botón de enviar; la lista de conversaciones y el chat no aprovechan el alto de la ventana.
4. **La velocidad no obedece**: la partida va en Ultra aunque el admin tiene 1× en su vista. Revisar cómo se decide la velocidad (mediana de los votos de los conectados; con empate en número par, «velocidad con empate» viene por defecto en «avanza la más rápida»), si el voto del admin llega al servidor y si algún jugador que ya no está sigue contando como conectado. Valorar que el admin pueda fijar la velocidad o que la velocidad máxima de Ajustes la limite.
5. **La velocidad que manda se tiene que ver en todas partes**: si alguien cambia la velocidad (por ejemplo, un amigo pone pausa), todos deben verlo. Ahora cada uno sigue viendo marcado su propio voto (10×) aunque la partida esté en pausa. Marcar la velocidad real de la partida y distinguirla de tu voto, y avisar de quién la ha cambiado.
6. **El chat de la Sala tiene que actualizarse solo**: el panel de chat junto al juego recibe los mensajes en directo, pero en Sala > Comunidad > Mensajes no aparecen los nuevos hasta cerrar y volver a abrir.
7. **Paneles del juego a medida**: en la pantalla principal del juego (el «broker»), que cada jugador pueda hacer los paneles más pequeños o más grandes y ajustar su tamaño libremente, y que se guarde para su usuario. *Por aclarar con el usuario: qué paneles exactamente (pizarra, gráfico, órdenes, noticias, calendario…).*
8. **Confirmar la compra de inmuebles**: los botones «Comprar al contado» y «Comprar con hipoteca» compran al momento. Añadir un paso de confirmación con el resumen (precio, gastos, entrada, cuota) para no comprar por accidente algo tan caro.
9. **Pendiente de la fase 2 de inmuebles**: ver funcionar en el juego los pagos mensuales de la hipoteca, los impagos, la subasta, el final de las reformas y el impuesto de fin de año (no se pudo dejar pasar el tiempo en la prueba).

Cosas que se han propuesto pero aún no están hechas. Salvo lo que se indica como decidido, son solo ideas.

- **Especular con pisos y otros activos**: además de acciones, poder comprar y vender inmuebles (pisos, locales, garajes) y quizá otros activos, con sus propias reglas (precio por barrio, alquileres, hipoteca, gastos e impuestos de compraventa, poca liquidez). Lo decidido hasta ahora está en [Inmuebles: decisiones](#inmuebles-decisiones).
- **Abrir negocios**: montar negocios propios (bares, tiendas, restaurantes…) y hacerlos crecer hasta formar cadenas, con varios locales, franquicias, gastos de personal y alquiler, beneficios que dependen de la ubicación y la competencia, y la posibilidad de vender el negocio o sacar la cadena a bolsa.
- **Ordenar los selectores de Sala**: los selectores de arriba de la ventana «Sala» se entienden mal. Hay que agruparlos en categorías más grandes según lo que tengan en común. Lo decidido hasta ahora está en [Sala: decisiones](#sala-decisiones).
- **Perfil global y ficha de partida**: rehacer el perfil. Lo decidido está en [Perfil: decisiones](#perfil-decisiones).

## Inmuebles: decisiones

**Hecho (fase 1, 15-12-2026)**: ciudad de nueve barrios en el plano, catálogo de pisos, locales, garajes y trasteros únicos con compradores simulados, precios por barrio (bolsa con retraso y tipos), compra al contado con ITP o IVA y notaría, alquiler con inquilinos que llegan según el precio y renovación con la inflación, venta con anuncio o inmediata, IBI y comunidad mensuales, y huella del estado de la ciudad.

**Hecho (fase 2, 15-12-2026)**: hipotecas a tipo fijo o variable con el límite del 35 % de los ingresos, préstamo con garantía, amortización, impagos con embargo y subasta al 70 %, reformas en tres niveles, desperfectos al irse el inquilino e impuestos del alquiler y de la plusvalía.

**Falta**: fase 3, solares y edificios, venta entre jugadores con negociación, eventos inmobiliarios con sus ajustes y la votación de la cartera común para las compras grandes.

Decidido en la entrevista del 13-12-2026. Todavía no hay nada programado.

### Mercado y precios

- **La ciudad**: es ficticia y de tamaño mediano, con 8–10 barrios con personalidad propia (centro histórico, ensanche, barrio obrero, zona universitaria, costa, periferia en expansión…) y unos cientos de inmuebles.
- **Tipos de inmueble**: pisos, locales, garajes y trasteros, solares y edificios. Todos entran en la primera versión.
- **Inmuebles únicos**: cada uno tiene su ficha (barrio, m², estado) y un solo dueño.
- **Oferta**: un catálogo que se renueva y sale de la semilla. Los inmuebles que no son de ningún jugador se ponen a la venta y se retiran poco a poco, como en un portal inmobiliario. De vez en cuando sale obra nueva.
- **Compradores simulados**: también compran del catálogo, así que un chollo puede desaparecer antes de que lo compres. Sus compras salen de la semilla.
- **Precio**, que se forma a partir de tres cosas:
  - un precio de referencia por m² para cada barrio, que sale de la semilla, se mueve despacio y depende de los tipos de interés y del ciclo económico. Cada inmueble lo ajusta según su tamaño y su estado;
  - la bolsa, que influye con retraso: si sube mucho, los pisos suben meses después;
  - la negociación libre entre jugadores, por encima o por debajo de la referencia.

### Qué se puede hacer con un inmueble

- **Alquilarlo** (gestión intermedia): pones tú el precio y, cuanto más caro, más tarda en alquilarse. Hay riesgo de meses vacío, de impagos y de desperfectos. Los contratos tienen duración y se actualizan cada año con la inflación del juego.
- **Reformarlo** por niveles: lavado de cara, reforma media o integral. Cada nivel cuesta dinero y semanas, puede retrasarse o encarecerse y sube el estado del inmueble, su valor y su alquiler. Mientras dura la obra no se puede alquilar.
- **Construir y rehabilitar**: compras un solar, pides la licencia y construyes durante meses, con riesgo de retrasos y sobrecostes. Después vendes o alquilas las viviendas. También se puede comprar un edificio viejo, rehabilitarlo y dividirlo en pisos.
- **Venderlo**, de dos formas:
  - lo anuncias a un precio y esperas: cuanto más por encima de la referencia, más semanas o meses tarda en salir un comprador;
  - lo vendes al momento con un descuento grande.
- **Usarlo como garantía** para pedir un préstamo e invertir en bolsa o en otro inmueble.

### Financiación

- **Hipoteca con un banco sencillo**: hay que pagar una entrada mínima (por ejemplo, el 20 %) y se elige el plazo y un tipo fijo o variable. El variable va ligado al tipo del banco central que ya existe en el juego.
- **Impagos**: hay unos meses de gracia con aviso. Si sigues sin pagar, el banco subasta el inmueble por debajo de su valor y la deuda que quede sigue siendo tuya.

### Impuestos y gastos (normativa española simplificada)

- Al comprar: ITP o IVA, notaría y registro.
- Cada año: IBI y comunidad.
- Alquiler: tributa en el IRPF y se pueden deducir gastos.
- Al vender: plusvalía en el IRPF y plusvalía municipal.

### Eventos en el teletipo

Hay cuatro familias de eventos:

- **urbanismo**: metro nuevo, recalificaciones, barrios que se ponen de moda o se degradan;
- **normativa**: topes de alquiler, cambios de impuestos, ayudas;
- **ciclo y burbuja**: ligado a los escenarios;
- **sucesos del inmueble**: derramas, averías, okupas, inspecciones.

Los ajustan dos personas distintas:

- el admin decide en Sala > Ajustes qué familias ocurren en la partida;
- cada jugador decide cuáles ve en su teletipo.

### Interfaz

- Un mapa esquemático de la ciudad con los barrios coloreados por precio. Al pulsar un barrio sale el listado de los inmuebles en venta, con su ficha, como en un portal.

### Versión cooperativa y versión individual

- **En las dos versiones**. En la individual los inmuebles también son únicos: compites con los compradores simulados.
- **En la cooperativa**:
  - se compra con la cartera personal o con la común; las compras grandes con la común pasan por la votación que ya existe;
  - los jugadores pueden venderse inmuebles entre ellos;
  - el servidor decide quién compra primero.

### Escala de tiempo

- **Tiempo real del juego**: un mes es un mes del calendario del juego, como pasa con los dividendos y los impuestos.
- **Ejemplo**: una reforma de 2 meses dura unas 4,5 horas reales a 1× y unos 40 segundos a «1 día/s».
- **Consecuencia**: los inmuebles premian jugar a velocidades altas.
- **Avisos**: el juego no baja la velocidad solo cuando pasa algo con un inmueble.

### Hipoteca y embargo (detalle)

- **Cuánto financia el banco**: hasta el 80 % del valor de tasación en vivienda y entre el 60 y el 70 % en locales, garajes y solares.
- **Plazo**: de 5 a 30 años, con cuota mensual.
- **Ingresos**: el banco los mira, y la cuota no puede pasar del 35 % de lo que ganas (alquileres, dividendos…).
- **Impagos**: al dejar de pagar la primera y la segunda cuota, el banco avisa. Al dejar de pagar la tercera empieza el embargo. La subasta se hace 2 meses después, al 70 % del valor, y hasta ese día puedes ponerte al corriente.

### Locales y negocios

Cuando existan los negocios, los locales podrán:

- alquilarse a negocios simulados del juego, con un alquiler que depende del barrio y de la economía;
- usarse para tu propio negocio, y así te ahorras el alquiler;
- alquilarse al negocio de otro jugador;
- interesar a cadenas, simuladas o de jugadores, que buscan local en ciertos barrios y pagan más por los buenos.

## Negocios: decisiones

Decidido en la entrevista del 13-12-2026. Todavía no hay nada programado.

### Qué negocios hay

- **Tipos**: hostelería, comercio, servicios, e industria y logística. Todos entran en la primera versión.
- **Gestión como dueño, sin microgestión**: tú eliges la ubicación, el tamaño, el nivel de precios y de calidad, la plantilla y la publicidad. El juego simula los clientes, las ventas, los costes y el beneficio de cada mes.
- **De qué depende el beneficio**:
  - la ubicación y el barrio (gente que pasa, poder adquisitivo y si el negocio encaja con el barrio);
  - la competencia cercana;
  - la economía y los eventos (ciclo, inflación, tipos, temporada, noticias);
  - la reputación, que tarda en subir y cae rápido.

### Abrir un negocio

- Hace falta un local propio o alquilado. Las fábricas necesitan una nave o un solar industrial.
- Hay que pedir la licencia, que tarda semanas y puede denegarse en algunos barrios.
- Después se acondiciona el local con una obra que puede retrasarse, igual que las reformas.
- Los plazos van en tiempo del juego.
- Los locales se relacionan con los negocios como se explica en «Locales y negocios», en la sección de inmuebles.

### Forma jurídica, personal y cierre

- **Autónomo o SL**, con normativa española simplificada:
  - el autónomo paga una cuota mensual y su beneficio tributa en el IRPF;
  - la SL necesita un capital mínimo y paga el Impuesto de Sociedades. Su dinero no es tuyo hasta que repartes dividendos.
- **Personal por puestos**: decides cuántos empleados tienes y de qué nivel (sueldo bajo, medio o alto).
  - Con poco personal hay colas y la reputación empeora.
  - Con mejores sueldos el servicio es mejor.
  - Despedir cuesta una indemnización.
  - El salario mínimo sube con la inflación.
- **Pérdidas**: puedes cerrar cuando quieras; liquidas el stock, indemnizas y rompes el alquiler.
  - Una SL que no puede pagar entra en concurso: pierdes lo invertido, pero no tu patrimonio personal, salvo lo que hayas avalado.
  - Si eres autónomo, las deudas son tuyas.

### Financiación

- Préstamo bancario, que depende del plan de negocio y de las garantías, con el tipo ligado al banco central.
- Avales personales: pones como garantía tus inmuebles o tu cartera, y los arriesgas.
- Socios: otros jugadores o inversores simulados entran en el capital de la SL a cambio de un porcentaje.
- Ayudas y subvenciones, ligadas a los eventos de normativa.

### Cadenas

- **Tres formas de crecer**: abrir más locales propios con la misma marca, franquiciar y comprar negocios que ya estén abiertos, sean simulados o de otros jugadores.
- **Locales propios**: comparten costes y reputación.
- **Franquicias, con reglas de marca**:
  - el dueño de la marca fija los precios, la calidad y el proveedor obligatorio;
  - el franquiciado pone el local, el personal y la inversión, y paga una entrada y un canon mensual;
  - si un franquiciado lo hace mal, baja la reputación de toda la marca.

### Cadena de suministro

- **Eslabones**: materias primas → fábrica → distribuidor → negocio final.
- **Materias primas**: se pueden producir (en una granja, una explotación…) y, si no las tienes, se compran.
- **Proveedores con contratos**: cada negocio final necesita insumos (café, ropa, piezas…). Los compra a un proveedor simulado o al de un jugador con un contrato que fija el precio, la cantidad y la duración.
  - Si el proveedor es tuyo, te quedas el margen.
  - Si el proveedor falla, el negocio se queda sin género.
- **Fábricas para varios sectores**: algunas sirven a negocios distintos; por ejemplo, una de envases abastece a cafeterías, obradores y tiendas.

### Competencia

- **Negocios simulados**: cada barrio tiene los suyos, que abren y cierran según la semilla.
- **Empresas de bolsa**: las empresas ficticias que ya cotizan funcionan como grandes cadenas. Si a tu cadena le va bien, le quita cuota a la del mismo sector, y eso se nota un poco en su cotización.

### Salida a bolsa

- **Cuándo**: a partir de cierto tamaño y beneficio, tu cadena puede salir a bolsa y cotizar como un valor más. Vendes un porcentaje, recibes el dinero y los demás jugadores pueden comprar acciones.
- **Cotización**: se mueve con el mismo motor que el resto (mercado, sector, volatilidad). Cuando publica resultados, salta según si sus beneficios reales superan o no lo esperado. Las órdenes de los jugadores tienen impacto, igual que ahora las órdenes grandes.
- **Aviso técnico**: hasta ahora el mercado sale entero de la semilla y no depende de lo que haga nadie. Estos valores sí dependen de lo que hagan los jugadores. En la cooperativa siguen pudiendo calcularse igual en todos los navegadores, porque todos aplican las mismas órdenes en el mismo instante, pero hay que diseñarlo con cuidado.

### Eventos en el teletipo

- **Tipos**: huelgas, inspecciones, modas, crisis de un sector, cortes de suministro…
- **Cómo se ajustan**: igual que los inmobiliarios. El admin decide qué familias ocurren en la partida y cada jugador elige cuáles ve en su teletipo.

### Interfaz

- **Mapa**: los negocios salen en el mismo mapa de la ciudad que los inmuebles, con una capa que muestra la competencia de cada sector.
- **Panel de cada negocio o cadena**: cuenta de resultados mensual, clientes, reputación, plantilla, contratos y un esquema de la cadena de suministro.

### Versión cooperativa y versión individual

- **En las dos versiones.**
- **De quién es un negocio**: puede ser tuyo, de la cartera común (las decisiones grandes se votan) o de una SL de varios jugadores, cada uno con su porcentaje.

## Economía viva: cómo se calcula y se sincroniza

Decidido en la entrevista del 14-12-2026. Todavía no hay nada programado.

**El problema**: hoy el mercado sale entero de la semilla y no depende de lo que haga nadie. Por eso cada navegador lo calcula igual siguiendo el reloj del servidor. Con los negocios, los inmuebles y las cadenas en bolsa, la bolsa pasa a depender de lo que hacen los jugadores.

### Arquitectura: todo es una orden

- **Cada decisión es una orden**: abrir un negocio, cambiar sus precios, contratar o comprar un piso es una orden con su instante, como las de bolsa. Todos los navegadores la aplican igual.
- **El servidor sigue sin calcular nada**: guarda la semilla, el reloj, las órdenes y las fotos del estado.
- **Economía siempre viva**: la semilla fija el punto de partida y el azar, pero dos partidas con la misma semilla ya no serán iguales. No habrá un modo de «mercado clásico». Esto también afecta a la versión individual.

### Mismo resultado en todos los navegadores (prioridad)

Los navegadores no deben calcular nunca cosas distintas. Para evitarlo:

- lo que depende de los jugadores se calcula con números enteros (céntimos) y con funciones matemáticas propias, sin depender de cómo redondee cada navegador;
- el orden en que se aplican las cosas es siempre el mismo: por instante y, dentro de cada instante, por un orden fijo;
- todos usan la misma versión del juego: si alguien tiene una versión antigua, se le obliga a recargar antes de jugar.

Las huellas (ver «Guardado en vivo») sirven para comprobar que esto se cumple. Si aun así no coinciden, es un fallo de programación:

- el juego vuelve a la última foto en la que coincidían y recalcula desde ahí con las mismas órdenes, así que nadie pierde nada;
- se avisa al Dev para que lo arregle.
### Guardado en vivo

- **No se recalcula la partida desde el principio**: quien entra carga la última foto del estado y sigue desde ahí.
- **Cuándo se guarda**: cada minuto real, y también cuando sale el último conectado o el mercado se pone en pausa. Se conservan las últimas fotos por si alguna sale mal, y sirven además como copias de seguridad.
- **Huellas**: cada minuto, cada navegador conectado manda una huella, un resumen corto de su estado.
  - Sube la foto el que lleve más tiempo conectado, y el servidor solo la acepta si su huella coincide con la de la mayoría.
  - Si solo hay una persona conectada, su foto se acepta. Las órdenes quedan guardadas y el siguiente que entre la comprueba en segundo plano.

### Velocidad

- **El problema**: las órdenes se aplican 2 segundos reales después de enviarlas. En Ultra eso equivale a unos 100 días de juego.
- **La solución**: el admin fija la velocidad máxima de la partida en Sala > Ajustes. Para que las decisiones lleguen a tiempo, lo recomendable es «1 día/s», que equivale a 2 días de retraso.
- **Versión individual**: no tiene límite, porque no hay servidor que retrase las órdenes.

### Cómo reacciona la bolsa a los negocios

- **Es consecuente, como en la realidad**: si le quitas negocio a una empresa cotizada, sus acciones bajan y las tuyas suben, y al revés.
- **El mercado se entera de tres formas**:
  - noticias en el teletipo («la cadena X abre 10 locales en el centro») que mueven el precio al momento;
  - analistas que revisan poco a poco sus previsiones con los datos de ventas del sector, lo que produce una deriva diaria;
  - un salto el día de resultados por lo que el mercado no había descontado.
- **Cotización de una cadena de jugador**: sale del motor de siempre (ruido de la semilla, mercado y sector) y se ancla a sus resultados.
  - Las compras y ventas de los jugadores empujan el precio, pero el empuje se diluye en unos días.
  - Se puede mover el precio, pero no manipularlo a largo plazo.
- **Rivales simulados que reaccionan con reglas**: las cadenas simuladas y las empresas cotizadas tienen personalidad (agresiva, conservadora, low cost…). Si les quitas clientes:
  - bajan precios o hacen publicidad;
  - abren cerca de ti y compiten por los mejores locales;
  - te hacen una OPA;
  - si son tus proveedores, te cortan el suministro.

### Información privilegiada (reglas reales simplificadas)

- El dueño y los socios no pueden operar con sus acciones en el mes anterior a los resultados.
- Tras la salida a bolsa, no pueden vender durante 6 meses.
- Sus compras y ventas salen en el teletipo.
- Un regulador simulado puede multar las operaciones sospechosas, como vender justo antes de una mala noticia.

## Sala: decisiones

Decidido en la entrevista del 14-12-2026. Todavía no hay nada programado.

**El problema**: la Sala tiene hasta 13 pestañas seguidas en una sola fila (Novedades, Mensajes, Jugadores, Apuestas, Votaciones, Diario, Resultados, Retos, Personas, Registro, Ajustes, Copias y Mi cuenta).

### Grupos

| Grupo | Secciones | Quién lo ve |
|---|---|---|
| Comunidad | Novedades, Mensajes, Jugadores | Todos |
| Competición | Resultados, Diario, Retos, Apuestas, Votaciones | Todos |
| Administración | Personas, Ajustes, Registro, Copias | Quien tiene permiso de gestionar o de reiniciar |
| Mi cuenta | Perfil, Mensajes privados, Avisos y teletipo, Contraseña y sesiones | Todos |

Las secciones que hoy dependen de un ajuste o de un permiso (Novedades, Apuestas, Votaciones, Retos, Registro…) siguen apareciendo solo cuando corresponde.

### Cómo se ve

- **Dos filas de pestañas**: arriba, pestañas grandes con los grupos; debajo, pestañas pequeñas con las secciones del grupo elegido.
  - Cada grupo recuerda la última sección que abriste.
  - En el móvil, la fila de abajo se desliza hacia los lados.
- **Grupo con una sola sección visible**: se oculta la fila de abajo y el grupo abre directamente esa sección.
- **Al abrir la Sala**: vuelve al grupo y la sección donde lo dejaste. La primera vez abre Comunidad > Mensajes, o Novedades si el resumen está activado y hay novedades.
- **Avisos**:
  - un número en la sección (por ejemplo, «Mensajes 3»);
  - un punto en su grupo («Comunidad •»), para verlo sin tener que abrir el grupo.

### Ajustes, en apartados

Hoy Ajustes es una lista larga de interruptores. Se divide en apartados con título:

- **Chat y avisos**: menciones, modo lento, chat siempre visible, actividad en directo, aviso en el título.
- **Cartera común y votaciones**: votación de operaciones grandes y del apalancamiento.
- **Competición**: retos, temporadas y apuestas.
- **Información**: resumen al entrar, notas en los valores, avisos de precio y registro de acciones.
- **Economía viva**, cuando exista: velocidad máxima, y eventos de inmuebles y de negocios.

### Mi cuenta

Mi cuenta pasa a ser un grupo y en ella van los ajustes personales de cada jugador. Por ejemplo, la sección Avisos y teletipo incluirá qué eventos de inmuebles y de negocios ve cada uno en su teletipo.

## Perfil: decisiones

Decidido en la entrevista del 14-12-2026. Todavía no hay nada programado.

**Cómo es hoy**: el perfil es un formulario en Sala > Mi cuenta (color, frase, valor favorito, estilo inversor y si enseñas la cartera). El perfil de los demás se ve desde Jugadores.

### Dos niveles

- **Perfil global**: está en «Mis partidas» y no depende de ninguna partida. Incluye:
  - la presentación, que es la misma en todas las partidas;
  - los logros y trofeos de todas las partidas;
  - el historial: partidas jugadas, mejor rentabilidad y temporadas ganadas;
  - los amigos.
- **Ficha de partida**: es la sección Perfil, la primera de Sala > Mi cuenta. Deja de ser un formulario y pasa a ser tu ficha tal como la ven los demás, con un botón «Editar». La misma página sirve para ver la ficha de otro jugador. Muestra:
  - los resultados de esa partida: patrimonio, rentabilidad frente al índice, gráfica de evolución, puesto, y mejor y peor operación;
  - el patrimonio completo: cartera de bolsa y, cuando existan, inmuebles, negocios y cadenas;
  - la actividad reciente: operaciones grandes, logros, compras de pisos, aperturas de negocios…

### Imagen

- Monograma con color, como ahora.
- Además, una colección de emblemas dibujados por el juego (toro, oso, lingote, edificio, fábrica…) que se desbloquean con logros.
- No se pueden subir fotos, así que no hay nada que moderar ni que guardar.

### Logros de cuenta y vitrina

- Además de los nueve logros de cada partida, hay logros que se acumulan entre partidas (gana 5 temporadas, juega 10 años seguidos, abre tu primera cadena…).
- Tienen niveles de bronce, plata y oro.
- En una vitrina en lo alto del perfil enseñas los 3 trofeos que elijas.

### Privacidad por apartados

- **Quién puede ver el perfil global**: cualquier cuenta, pero solo lo que tú permitas.
- **Cuatro niveles**: cada apartado (presentación, trofeos, resultados, cartera, inmuebles, negocios, actividad, historial) puede verlo:
  - todo el mundo;
  - tus compañeros de partida y tus amigos;
  - solo tus amigos;
  - nadie.
- **Por defecto, prudente**:
  - presentación y trofeos: todo el mundo;
  - resultados: compañeros y amigos;
  - cartera, inmuebles, negocios y actividad: solo amigos.

  Se avisa al registrarse y se cambia en Mi cuenta.
- **El Dev ve todos los apartados**, también los ocultos, y cada vez que lo hace queda en el registro.

### Cómo se llega a un perfil

- Pulsando el nick en cualquier sitio: chat, Jugadores, teletipo, clasificación, historial de operaciones…
- Con un buscador por nick en «Mis partidas».
- Desde la clasificación global (ver abajo).

### Clasificación global

Son varias tablas, cada una en su pestaña:

- **Logros**: puntos por los logros de cuenta (bronce 1, plata 3, oro 10). Si hay empate, gana quien llegó antes.
- **Dinero**: el mayor patrimonio alcanzado en una partida. Como no todas las partidas empiezan igual, se compara la rentabilidad sobre el capital inicial y se indica en qué partida se consiguió.
- **Temporadas**: temporadas ganadas. Si hay empate, cuentan los segundos y terceros puestos.
- **Ganar al índice**: rentabilidad media anual por encima del índice, sumando todas las partidas. Hace falta haber jugado al menos 3 años de juego, para que no gane quien acierta una vez.
- **Empresario**, cuando existan los negocios y los inmuebles: el valor de las cadenas, los negocios y los inmuebles.

Cómo funcionan las tablas:

- Cada tabla tiene dos periodos: «Este mes» y «Siempre».
- Solo apareces en una tabla si el apartado del perfil del que salen sus datos es visible para todo el mundo. Si no, no sales, y en tu perfil se explica por qué.
- Cada tabla enseña los 50 primeros y tu puesto, aunque estés más abajo.

### Acciones desde el perfil de otro

- Pedir amistad, mandar un mensaje privado, retarle a una apuesta y proponerle un negocio.
- Comparar su rentabilidad con la tuya en la misma gráfica.
