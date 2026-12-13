# Kat3x Catalog Guard · 0.5.1

Recibes listas de productos y necesitas saber dónde difieren entre sí o de tu tienda.
Catalog Guard compara dos listas de productos, o una lista con el catálogo actual de WooCommerce.
Muestra diferencias, claves duplicadas y valores que no se leen sin dudas.
Esta release lee datos del catálogo. No modifica productos.
Guarda los archivos originales con el informe, para comprobar después qué cubrió. [F01]

## 1. Qué problema resuelve y dónde se detiene

El problema: Recibes listas de productos de proveedores, exportaciones o importaciones, y los precios, el inventario o los códigos SKU pueden diferir entre dos listas o entre una lista y tu tienda. Revisar a mano fila por fila lleva tiempo, y una sola fila equivocada puede pasar inadvertida.

Qué hace: Catalog Guard compara dos archivos de valores separados por comas (CSV). También puede comparar un archivo con lo que la tienda muestra ahora. El código de artículo (SKU) es la clave que empareja las filas. Confirmas las columnas y las convenciones decimales. Después lees las diferencias y la conciliación de totales. [F01]

Qué no hace:

- No importa, no repara, no borra y no actualiza productos.
- No lee pedidos ni datos de clientes.
- No llama a servicios externos.
- Un informe describe solo lo que cubrió. No prueba que una tienda entera o un importador sean correctos.

Todo lo que describe esta guía pertenece a la release `0.5.1`. Ninguna edición futura se presenta como disponible. La comparación con la tienda usa dos capas de lectura sobre la misma base de datos. Un error en esa base afecta a las dos capas, así que su acuerdo no puede probar qué es verdad en la tienda. La firma protege la integridad de la declaración del nodo, en la medida en que confías en su clave. Un sitio comprometido puede firmar datos falsos. [F01]

## 2. Elegir el recorrido

| Objetivo | Lectura |
|---|---|
| Comparar e investigar | Secciones 4–9, 13, 14 |
| Administrar instalación | Secciones 2, 3, 12, 15 |
| Integrar o verificar bytes | [Referencia técnica](reference.md) |
| Usar asistente configurado | Sección 10 |

Empieza por la demostración integrada cuando uses una instalación nueva por primera vez. Cuando revises el informe de otra persona, empieza por la identidad de los archivos de origen, los campos asignados y el estado de la observación. Un total igual no significa que cada producto sea igual. Un informe sin excepciones puede dejar fuera campos no asignados. [F02]

## 3. Requisitos

Necesitas:

- WordPress `6.9` o posterior.
- PHP `8.1` o posterior.
- WooCommerce activo.

La ficha de la release indica WordPress `7.1.3` y WooCommerce `11.2.1` como probados. PHP sodium da soporte a claves y firmas. La conversión Windows-1252 necesita `iconv`. La clasificación de la normalización Unicode necesita `intl`. Sin `intl`, las diferencias originales se mantienen y puede aparecer una nota de alternativa. [F03]

La página y las cuatro herramientas del asistente necesitan `manage_woocommerce`. Los ajustes del nodo necesitan además `manage_options`. Sin el permiso de lectura, la página se deniega. Sin el permiso de administración, los controles de identidad se ocultan. La activación de red se rechaza: activa el plugin sitio por sitio. La página no necesita un modelo de inteligencia artificial. La asistencia opcional necesita tu conector configurado, autenticación y consentimiento. [F03]

## 4. Instalar, actualizar y retirar

### Instalar release completa

**Antes de empezar**
Lee los requisitos y permisos de la sección 3. Conserva la release completa y las pruebas originales que necesites. [F03] [F04]

1. Abre la pantalla de carga de plugins de WordPress.
2. Sube `kat3x-catalog-guard-0.5.1.zip`.
3. Actívalo para el sitio individual.
4. Abre **Kat3x Catalog Guard** dentro de WooCommerce.
5. Comprueba que aparecen los controles de carga de archivos.

**Verificar**
Encuentra **Usar el ejemplo de demostración** y los dos modos de comparación. La activación crea el material del nodo y de la clave, o lo reutiliza. Usa el ZIP distribuible, no el ZIP del banco o de prueba. Si la página se deniega, revisa los permisos. Si la activación de red se rechaza, activa en un sitio individual. [F04]

**Si algo sale mal**
Revisa el síntoma, la prueba y la solución en la sección 14 antes de repetir la operación. Conserva los archivos originales para comparar el resultado. [F14]

### Actualizar con pareja coherente

**Antes de empezar**
Lee los requisitos y permisos de la sección 3. Conserva la release completa y las pruebas originales que necesites. [F03] [F04]

1. Conserva la release completa anterior y tu copia de seguridad de mantenimiento.
2. Instala la release completa de sustitución correspondiente.
3. Actívala y ejecuta la sección 5.

**Verificar**
Compara los recuentos y totales de la demostración con la sección 5. El código y la configuración deben ir juntos. Un error del control de carga es un problema de instalación. No es un motivo para editar el CSV. El material válido del nodo se reutiliza. La activación puede restaurar la copia pública a partir de material de clave guardado válido. No recupera una clave privada no válida. Para volver atrás necesitas la pareja anterior correspondiente. [F04]

**Si algo sale mal**
Revisa el síntoma, la prueba y la solución en la sección 14 antes de repetir la operación. Conserva los archivos originales para comparar el resultado. [F14]

### Desactivar y desinstalar

**Antes de empezar**
Lee los requisitos y permisos de la sección 3. Conserva la release completa y las pruebas originales que necesites. [F03] [F04]

1. Descarga las pruebas que necesites antes de desactivar.
2. Desactiva el plugin desde WordPress.
3. Elimina el plugin desde WordPress cuando quieras desinstalarlo.

**Verificar**
La desactivación quita el evento de limpieza programado. Elimina los datos temporales de las cargas y borra el transient de comparación del usuario actual. La desinstalación elimina `kat3x_catalog_guard_node`, `kat3x_catalog_guard_installation` y `kat3x_catalog_guard_installation_public`. No recorre los transients de otros usuarios. No elimina la carpeta protegida de cargas con su contenido. La eliminación local no revoca ningún registro externo. [F04]

**Si algo sale mal**
Revisa el síntoma, la prueba y la solución en la sección 14 antes de repetir la operación. Conserva los archivos originales para comparar el resultado. [F14]

## 5. Ejecutar muestra

**Antes de empezar**
Lee los requisitos y permisos de la sección 3. Conserva la release completa y las pruebas originales que necesites. [F03] [F04]

1. Abre la página de Guard.
2. Selecciona **Usar el ejemplo de demostración**.
3. Revisa **2. Asignar columnas**.
4. Mantén las asignaciones propuestas, con punto decimal para A y coma decimal para B.
5. Selecciona **Comparar**.
6. Revisa **Excepciones** y **Conciliación de totales**.
7. Descarga el CSV de excepciones y el informe local sin firmar.

**Verificar**
Espera `15` excepciones: `9` valores distintos, `2` solo en A, `1` solo en B, `1` clave duplicada, `1` lectura ambigua y `1` valor ilegible. Claves: `20` en A, `19` en B y `17` emparejadas de forma única. Totales de inventario: `1672` y `1613`, diferencia `59`. Totales de valor: `1288400` y `1214990` céntimos, diferencia `73410`. El oráculo comprueba cada excepción, no solo el número. [F05]

La demostración prueba la comparación de archivos. No prueba un importador ni la cobertura de la tienda. Sin `intl`, la clasificación Unicode de los nombres puede cambiar. La diferencia original se mantiene y el informe muestra `normalizzazione_non_disponibile`. Lee juntos los valores de las filas y la clasificación. Si la demostración falla, repítela en una sesión nueva y revisa la instalación antes de mirar tus propios datos. [F05]

**Si algo sale mal**
Revisa el síntoma, la prueba y la solución en la sección 14 antes de repetir la operación. Conserva los archivos originales para comparar el resultado. [F14]

## 6. Comparar dos listas

Úsala cuando tienes dos listas y quieres ver dónde difieren. El resultado compara los campos asignados en A y B. Los totales calculan A menos B. Una diferencia no te dice qué lado editar. [F06]

Ejemplo (datos sintéticos):
- Antes: La lista A dice que `SYN-A1` cuesta `10.00` y que `SYN-A2` tiene `5` unidades de inventario. La lista B dice `12.00` y `4`. No sabes qué filas difieren.
- Después: El informe muestra una diferencia de precio para `SYN-A1` y una diferencia de inventario para `SYN-A2`, cada una con la referencia a la fila original.

**Antes de empezar**
Prepara claves SKU estables y encabezados únicos. Solo la clave es obligatoria. Para comparar un campo opcional, asígnalo en los dos lados. Los totales que necesitan un campo no asignado no son calculables. Cada CSV admite `5242880` bytes. Los dos archivos juntos admiten `10000` filas de datos. Guarda los originales aparte de las exportaciones. [F06]

Usa este A sintético. En B, cambia el precio de `SYN-A1` a `12.00` y el inventario de `SYN-A2` a `4`.

```csv
SKU,Name,Regular price,Stock
SYN-A1,SYN-item-A,10.00,2
SYN-A2,SYN-item-B,8.00,5
```

1. Elige **Comparar dos archivos**.
2. Selecciona A en **Archivo A (CSV, hasta 5 MB)**.
3. Selecciona B en **Archivo B (necesario para comparar dos archivos)**.
4. Selecciona **Cargar archivos**.
5. Revisa **2. Asignar columnas** y **Alternativas:**.
6. Selecciona la clave y cada campo opcional en los dos lados.
7. Confirma **Convención decimal del precio** para cada archivo.
8. Selecciona **Comparar**.
9. Lee las excepciones, los campos excluidos y la conciliación.
10. Descarga el CSV de excepciones y el informe local.

**Verificar**
Encuentra la diferencia de precio de `SYN-A1` y la diferencia de inventario de `SYN-A2`. Confirma los campos y las referencias a las filas originales. Revisa las categorías que explican la diferencia de los totales. Un total conciliado puede contener aun así diferencias en filas concretas. Cero excepciones pueden aparecer junto con campos no asignados. [F06]

**Si algo sale mal**
Usa **Cambiar la asignación de columnas** para corregir una propuesta. Incluso un alias exacto es solo una propuesta sobre un encabezado. No confirma qué significa la columna para tu negocio. Usa **Sin coincidencia** para un campo opcional que no sabes identificar. No asignes una columna a varios campos. Revisa decimales y codificación antes de editar valores. Cuando caduque la sesión, carga de nuevo los originales. [F06]

## 7. Comparar lista y tienda

Úsala antes o después de una importación que ejecutas con tu propia herramienta. La fase de importación solo etiqueta el comprobante. No ejecuta una importación ni reconstruye el catálogo anterior. [F07]

Ejemplo (datos sintéticos):
- Antes: Importaste una lista sintética con `SYN-A1` a `10.00`. No estás seguro de que la tienda muestre ahora el mismo precio.
- Después: El informe muestra primero el estado de la lectura. Si la tienda muestra otro precio para `SYN-A1`, el informe lo lista como hallazgo, junto con los campos no comparados.

**Antes de empezar**
Decide si A describe una selección o el catálogo entero. La opción de catálogo entero decide si el comprobante informa de productos inesperados. Los productos sin SKU se cuentan aparte. Los nombres de las variaciones se excluyen, porque WooCommerce los genera a partir de padres y atributos. Los dos lectores, el lector REST interno y el lector de base de datos, son locales y usan la misma base de datos. Si falta el segundo lector, la cobertura es parcial. [F07]

1. Selecciona A en **Archivo A (CSV, hasta 5 MB)**.
2. Elige **Comparar con la tienda (solo lectura)**.
3. Selecciona **Cargar archivos**.
4. Confirma la clave y las columnas compatibles.
5. Revisa **Convención decimal del precio**; el modo tienda parte del ajuste de la tienda.
6. Elige **Antes de la importación** o **Después de la importación** en **Fase de importación**.
7. Activa **El archivo describe todo el catálogo (informar de los productos inesperados)** solo cuando sea cierto.
8. Selecciona **Comparar**.
9. Lee el estado, los motivos, la cobertura y las exclusiones antes de los hallazgos.
10. Descarga el informe local y el comprobante firmado ofrecido.

**Verificar**
Confirma la fase, el resumen del origen, la asignación y la cobertura. Lee **Productos sin SKU (no comparados):**, la cobertura de páginas y **Campos no comparados:**. Para un SKU sintético en duda, revisa los valores actuales de WooCommerce como observación separada en un momento posterior. Los cambios entre las dos observaciones pueden explicar una nueva diferencia. [F07]

**Si algo sale mal**
Investiga `conflict` o `stale` antes de repetir la comparación. Con `conflict`, `stale`, `unknown` y `denied`, los hallazgos de la comparación se vacían y los totales pasan a no calculables. Las filas vacías en esos estados no aprueban el catálogo. Para `partial`, lee los motivos. El inventario gestionado por el padre indica al padre como origen. Los atributos y los campos personalizados no compatibles quedan fuera de esta comparación. [F07]

## 8. Conservar e investigar pruebas

Úsala cuando necesitas guardar la prueba de un resultado o estudiarlo fila por fila. Usa el CSV de excepciones para estudiar filas. Usa el JSON local para la comparación completa. Usa un comprobante firmado para revisar la integridad de la declaración del nodo. Estos archivos tienen fines distintos y reglas de divulgación distintas. [F08]

Ejemplo (datos sintéticos):
- Antes: La demostración muestra `15` excepciones en pantalla. Quieres estudiar solo los valores distintos y guardar la prueba.
- Después: **Filtrar por tipo** muestra una sola clase. **Todos los tipos** vuelve a mostrar las `15`. Guardas juntos `eccezioni.csv`, `resoconto.json` y los archivos CSV originales.

**Antes de empezar**
El informe local incluye nombres y valores completos. Los comprobantes firmados omiten el contenido de los nombres. El comprobante entregado a un asistente sustituye además las referencias SKU por identificadores opacos, válidos solo dentro de ese comprobante. La descarga firmada de la página y la respuesta firmada para el asistente muestran partes distintas del resultado. Quitar solo los nombres no hace anónimas las pruebas. [F08]

1. Abre **Excepciones**.
2. Usa **Filtrar por tipo** para mirar una sola clase.
3. Vuelve a **Todos los tipos** antes de sacar conclusiones sobre todo el resultado.
4. Selecciona **Descargar las excepciones en CSV** para `eccezioni.csv`.
5. Selecciona **Descargar el informe local en JSON (sin firmar)** para `resoconto.json`.
6. Selecciona **Descargar el recibo firmado en JSON (sin nombres)** cuando se ofrezca.
7. Guarda los archivos CSV originales con las descargas.
8. Sigue la sección 12 para comprobar una firma.

**Verificar**
Abre los archivos en local. Revisa la release, los recuentos sin filtro y la conciliación. El CSV de excepciones usa UTF-8 con marca de orden de bytes, punto y coma, celdas entre comillas y finales de línea CRLF. Los valores que empiezan como una fórmula reciben un apóstrofo para la exportación a hoja de cálculo. Cuando importe, usa los valores de origen del JSON local. [F08]

**Si algo sale mal**
Descarga antes de que caduque la sesión. Incluso los resultados en caché necesitan los archivos temporales del usuario. Con `session_expired`, carga de nuevo los originales y compara de nuevo. El filtro cambia la vista, no el resultado. Para soporte, prepara una reproducción sintética en lugar de compartir un informe completo de producción. [F08]

## 9. Preparar archivos

| Campo | Obligatoria | Ejemplo | Notas |
|---|---|---|---|
| SKU → `chiave` | Sí | `SYN-A1` | Clave de comparación; se indican duplicados |
| Name → `nome` | No | `SYN-item-A` | Bytes originales; nombres de variaciones excluidos en tienda |
| Regular price → `prezzo` | No | `10.00` | Confirma la convención decimal |
| Stock → `scorta` | No | `2` | Entero; existencias del padre con procedencia |
| Published → `stato` | No | `1` | Estado comparado, sin escritura |
| Type → `tipo` | No | `simple` | Tipo de producto, sin creación |
| Parent → `padre` | No | `SYN-PARENT` | La tienda resuelve `id:` con productos observados |
| Sale price → `saldo` | No | `8.00` | Distinto del precio normal |
| Date sale price starts → `inizio_saldo` | No | `2026-11-07T10:00:00Z` | Zona del sitio para fechas comparadas |
| Date sale price ends → `fine_saldo` | No | `2026-11-08T10:00:00Z` | Precio efectivo según el instante |

El lector elige coma, punto y coma o tabulador contando las celdas del encabezado leído. Un separador entre comillas no divide una celda. Los encabezados deben existir, ser únicos y no estar vacíos. Cada fila debe tener tantas celdas como el encabezado. Las líneas vacías se ignoran. Las celdas entre comillas en varias líneas conservan sus referencias a las filas originales. [F09]

Usa UTF-8, con o sin marca de orden de bytes. Un UTF-8 no válido inicia una conversión Windows-1252 con `iconv`. Otras codificaciones no son compatibles. SHA-256 y el número de bytes identifican los bytes originales subidos, antes de la conversión. Guardar de nuevo desde una hoja de cálculo puede cambiar comillas, codificación, finales de línea o decimales, aunque las celdas parezcan iguales. [F09]

Confirma punto decimal con coma para los miles, o coma decimal con punto para los miles. Los precios admiten como máximo `2` decimales y se guardan en céntimos enteros. Una celda vacía significa ausente, no cero. Un valor legible también con la otra convención puede ser ambiguo. No se corrige en silencio. Las cantidades admiten enteros con signo. Los valores mal formados o fuera de rango se rechazan. Los totales acotados pueden dar `numeric_range_exceeded`. [F09]

El estado de publicación convierte `1`, `pubblicato`, `publish`, `published` en `publish`; `0`, `privato`, `private` en `private`; `-1`, `bozza`, `draft` en `draft`; `pending`, `in attesa` en `pending`. Son formas para la comparación, no órdenes de publicar. Imágenes, categorías, atributos, metadatos y campos de envío no son compatibles. Se excluyen o se ignoran, según lo declarado. [F09]

## 10. Usar asistente configurado

Puedes pedir a un asistente de inteligencia artificial que trabaje con Catalog Guard por ti. El asistente llega a tu sitio mediante un conector que tú configuras. Puedes encontrar estas palabras:

- Una ability es una acción con nombre que el plugin ofrece a un conector. Catalog Guard ofrece cuatro.
- MCP (Model Context Protocol) es una vía común para que un asistente llegue a esas acciones.
- Un modelo de lenguaje grande (LLM) es el modelo de inteligencia artificial que hay detrás del asistente.

Las cuatro abilities necesitan `manage_woocommerce`. Leen el estado, la identidad del nodo, la clave pública y un comprobante calculado de nuevo. Los controles que cambian la identidad siguen en la página y necesitan `manage_options`. La ability de estado no es pública para MCP. Las otras tres están marcadas como públicas, según lo que exponga tu conector y según la autenticación. [F10]

Solicitudes de ejemplo:

- «Compara CSV sintético con tienda tras importar, `whole=false`; explica estado y exclusiones antes de hallazgos».
- «Lee clave pública y comprueba firmante; distingue integridad y frescura».
- «Explica `partial` y `conflict` con comprobante sintético sin cambiar productos».

La ability del comprobante acepta texto CSV, asignación, `decimal`, `whole`, `phase` y una `request` opcional. No acepta rutas, URL ni resultados guardados de la página. Cada llamada vuelve a leer la tienda. Su límite CSV es `1048576` bytes. La [referencia técnica](reference.md) define su esquema cerrado. [F10]

Revisa divulgación y consentimiento antes de que un conector envíe un comprobante reducido a través de tu modelo u otro servicio. El plugin no llama por sí mismo a ningún modelo. Rechaza un asistente que deduzca compatibilidad con un importador a partir de una firma, una identidad SKU global a partir de una referencia opaca o la completitud a partir de una lectura parcial. Una llamada correcta no equivale al estado de observación `verified`. [F10]

## 11. Leer resultado

| Estado | Significado | No significa | Siguiente acción |
|---|---|---|---|
| `verified` | Lecturas completas independientes coinciden | No es la verdad del catálogo | Revisa ámbito y hallazgos |
| `partial` | Pruebas o campos incompletos | No hay acuerdo sobre omisiones | Revisa motivos y exclusiones |
| `conflict` | Lecturas independientes discrepan | Ningún valor elegido | Investiga fuentes y caché |
| `stale` | Watermark cambió durante la lectura | No es prueba actual | Investiga cambios y vuelve a leer |
| `unknown` | Lectura incompleta | No es un control superado | Diagnostica el fallo de fuente |
| `denied` | Acceso a fuente requerida denegado | No implica ausencia de producto | Restaura acceso y vuelve a leer |

Entre los motivos están `pages_missing`, `single_observation`, `same_dependency`, `identity_ambiguous`, `field_excluded` y `permission_denied`. `combo_unknown` es un motivo de compatibilidad, no un estado aparte. La ficha actual de la release no admite combinaciones. Por eso una observación puede ser `verified` y llevar aun así ese motivo. [F11]

Las excepciones de archivo incluyen valores distintos, claves solo en A o solo en B, claves duplicadas, lecturas ambiguas y valores ilegibles. Los hallazgos del comprobante usan tipos estructurados y pruebas. Un tipo que un esquema permite no es una promesa de que cada ejecución lo produzca. La conciliación explica los totales por categoría. No prueba que la asignación sea correcta. Diferencias que se compensan pueden dejar un total igual. [F11]

## 12. Verificar comprobante firmado

Ed25519 cubre los bytes canónicos del comprobante, salvo `signature.value`. Los demás metadatos de la firma están cubiertos. La integridad no prueba frescura, revocación, admisión, compatibilidad con un importador ni la verdad de la tienda. El acceso a la base de datos o el código del sitio pueden exponer el material privado. [F12]

**Antes de empezar**
Lee los requisitos y permisos de la sección 3. Conserva la release completa y las pruebas originales que necesites. [F03] [F04]

1. Conserva el `ricevuta.json` original y los bytes del CSV referenciado.
2. Lee `kat3x-catalog-guard/node-key` mediante tu conector autenticado.
3. Compara el nodo, el identificador de la clave y la clave pública decodificada con el comprobante.
4. Sigue la comprobación de bytes canónicos de la [referencia técnica](reference.md).
5. Comprueba SHA-256 y tamaño del CSV original frente a `source_file`.
6. Sube el comprobante en el área de verificación de firma de la página.
7. Selecciona **Comprobar la firma**.
8. Lee el mensaje. Después valora por separado estado, cobertura y solicitud.

**Verificar**
Un éxito local significa que la firma coincide con la clave de esta instalación. La página no entrega al verificador los bytes originales del CSV. `chiave_sconosciuta` puede indicar una firma matemáticamente válida fuera del conjunto de claves conocidas. La rotación sustituye la clave conocida en local. Si necesitas comprobar comprobantes más antiguos, guarda aparte pruebas fiables de la clave pública. [F12]

Sin un desafío externo, la solicitud dice `plugin-locale`. Una solicitud `kernel` se comprueba por estructura y calendario UTC. No se comprueba su emisión real ni un uso anterior. El verificador que la pide debe valorar frescura y reutilización. `build_digest` declara una compilación. No prueba qué código PHP se está ejecutando. [F12]

**Si algo sale mal**
Revisa el síntoma, la prueba y la solución en la sección 14 antes de repetir la operación. Conserva los archivos originales para comparar el resultado. [F14]

### Gestionar identidad de nodo

**Antes de empezar**
Lee los requisitos y permisos de la sección 3. Conserva la release completa y las pruebas originales que necesites. [F03] [F04]

1. Lee **Identidad del nodo** y su estado.
2. Para un cambio de dirección previsto del mismo sitio, elige **Mantener la misma identidad**; para una copia separada, elige **Crear una nueva identidad**.
3. Usa **Rotar la clave de firma** cuando sustituyas al firmante.
4. Guarda una **Referencia de la tienda** admitida con **Guardar la referencia de la tienda** cuando haga falta.
5. Escribe **Código de admisión** y selecciona **Crear una solicitud de admisión** solo con un código de tu proceso de admisión.
6. Vuelve a leer el estado del nodo y la clave pública.

**Verificar**
Revisa el identificador del nodo, el identificador de la clave, `shop_ref` y el estado frente a tu elección. Una identidad nueva devuelve `shop_ref` a `locale-non-ammesso` y rota la clave. La rotación mantiene el nodo pero fija `chiave_da_ammettere`. La huella de la dirección detecta cambios de host, puerto y ruta normalizados. No detecta cada clon. Crear una solicitud de admisión no envía nada y no admite el nodo. [F12]

**Si algo sale mal**
Revisa el síntoma, la prueba y la solución en la sección 14 antes de repetir la operación. Conserva los archivos originales para comparar el resultado. [F14]

## 13. Datos y privacidad

Las cargas van a `kat3x-catalog-guard` dentro de la carpeta de cargas de WordPress, con nombres aleatorios y archivos que bloquean el acceso. Las reglas de acceso de Apache no funcionan en todos los alojamientos: tu administrador debe revisar la exposición en tu servidor. El plugin lee listas y datos del catálogo, no pedidos ni clientes. No hace llamadas salientes a servicios. [F13]

El transient por usuario es `kat3x_catalog_guard_` seguido del ID de usuario. Caduca a los `3600` segundos. Los datos temporales más antiguos se rechazan al leerlos. La limpieza horaria de WP-Cron depende de las visitas al sitio, así que el borrado real puede llegar tarde. Una carga nueva elimina los datos temporales de la sesión anterior. Las descargas no alargan la conservación. [F13]

Las tres opciones guardadas contienen el nodo, la clave privada de instalación y una copia de la clave pública, con autoload desactivado. Los administradores de la base de datos o el código del sitio pueden leer el material privado. Protege copias de seguridad y copias. Da una identidad nueva a una copia separada. Los comprobantes omiten los nombres, pero pueden quedar longitudes, clasificación, seudónimos de nodo y tienda y otras pruebas. Las referencias `prodotto:` del comprobante para el asistente valen solo dentro de ese comprobante. No son identificadores globales. [F13]

Los informes locales descargados contienen nombres completos. Si usas asistencia, los servicios que configuraste deciden la divulgación y la conservación más allá de la limpieza local. La desinstalación local no revoca un registro externo. La sección 4 indica los límites exactos de la eliminación. [F13]

## 14. Resolver por síntoma

| Síntoma/código | Causa probable | Prueba | Solución | Límite |
|---|---|---|---|---|
| `file_too_large` | CSV supera límite de bytes | Bytes originales | Reduce bajo `5242880`; asistente `1048576` | El alojamiento puede limitar más |
| `row_limit_exceeded` | Demasiadas filas | Filas analizadas | No superes `10000` filas combinadas | Ámbitos separados |
| `mapping_invalid` | Asignación inválida | Clave y columnas repetidas | Elige columnas existentes distintas | Los alias son propuestas |
| `decimal_invalid` | Convención no admitida | Decimal seleccionado | Elige punto o coma | La ambigüedad requiere revisión |
| `encoding_invalid` | Conversión fallida | Codificación original | Exporta UTF-8 | Conserva bytes originales |
| `encoding_unsupported` | Falta soporte de conversión | No UTF-8 e iconv | Usa UTF-8 o revisa iconv | No cualquier codificación |
| `header_invalid` | Cabecera vacía o duplicada | Primer registro CSV | Usa cabeceras únicas no vacías | Se aplican comillas CSV |
| `header_missing` | Falta cabecera | Archivo vacío | Añade cabecera | Nombre no es cabecera |
| `row_width_invalid` | Número de celdas distinto | Cabecera y fila entrecomillada | Corrige comillas y columnas | Celdas multilínea posibles |
| `identity_invalid` | Celda de identidad inválida | Valores SKU | Indica clave prevista | Sin coincidencia inventada |
| `session_expired` | Estado temporal caducado | Antigüedad sesión y archivo | Recarga originales y compara | Resultado en caché insuficiente |
| `upload_invalid` | Carga incompleta | Archivo y límites alojamiento | Reintenta archivo permitido | El host puede rechazar antes |
| `woocommerce_unavailable` | Lector no disponible | WooCommerce activo | Restaura fuente y vuelve a leer | Sin fuente inventada |
| `numeric_range_exceeded` | Límite de cálculo superado | Magnitudes elegidas | Revisa valores y ámbito | Totales acotados |
| `load_check_failed` | Pareja de release incoherente | Archivos instalados completos | Restaura pareja coherente | CSV no repara código |
| `node_address_changed` | Huella de dirección cambiada | Estado nodo y propósito sitio | Elige misma o nueva identidad | Copias con identidad distinta |
| `key_invalid` | Clave inválida o incoherente | Estado nodo/clave | Revisa recuperación o rotación deliberada | Sin regeneración silenciosa al leer |
| `shop_ref_invalid` | Formato referencia inválido | Referencia introducida | Usa formato de referencia | No un nombre visible |
| `node_permission_denied` | Falta permiso administrativo | `manage_options` | Usa administrador autorizado | Permiso lectura insuficiente |
| `admission_code_invalid` | Código admisión inválido | Código del proceso admisión | Indica código admitido | Solicitud no es admisión |
| `operation_failed` | Fallo de operación no expuesto | Etapa y reproducción sintética | Repite muestra y pide soporte | Entradas y rutas ocultas |

Los mensajes usan códigos fijos. No repiten celdas, rutas de archivos ni detalles del transporte. Abajo están los mensajes traducidos exactos de la página. Si un estado es `conflict` o `stale`, investiga el origen. No trates un resultado vacío como una aprobación. Los nombres técnicos de los errores y los límites internos de los fallos están en la [referencia técnica](reference.md). [F14]

| Mensaje mostrado | Prueba relacionada | Solución y límite |
|---|---|---|
| No tiene permiso para utilizar Catalog Guard. | `manage_woocommerce` | Comprueba acceso, sesión u original fiable según el caso; una firma válida no prueba corrección actual de la tienda. |
| La sesión ha caducado. Cargue los archivos de nuevo. | `session_expired` | Comprueba acceso, sesión u original fiable según el caso; una firma válida no prueba corrección actual de la tienda. |
| Nodo no disponible. Reactive el plugin o revise la clave local. | `node_invalid / key_invalid` | Comprueba acceso, sesión u original fiable según el caso; una firma válida no prueba corrección actual de la tienda. |
| No se ha podido completar la operación. Código: | `operation_failed` | Comprueba acceso, sesión u original fiable según el caso; una firma válida no prueba corrección actual de la tienda. |
| El recibo no tiene firma. | `firma_assente` | Comprueba acceso, sesión u original fiable según el caso; una firma válida no prueba corrección actual de la tienda. |
| No se ha podido ejecutar la comprobación de la firma. | `non_verificabile` | Comprueba acceso, sesión u original fiable según el caso; una firma válida no prueba corrección actual de la tienda. |
| La firma no coincide con el recibo. | `firma_non_valida` | Comprueba acceso, sesión u original fiable según el caso; una firma válida no prueba corrección actual de la tienda. |
| Un contenido de referencia ha cambiado. | `contenuto_cambiato` | Comprueba acceso, sesión u original fiable según el caso; una firma válida no prueba corrección actual de la tienda. |
| Esta instalación no reconoce la clave de firma. | `chiave_sconosciuta` | Comprueba acceso, sesión u original fiable según el caso; una firma válida no prueba corrección actual de la tienda. |
| La firma coincide con esta clave de instalación. Esto no demuestra la actualidad de los datos ni la veracidad de los datos de la tienda. | `firma_valida` | Comprueba acceso, sesión u original fiable según el caso; una firma válida no prueba corrección actual de la tienda. |

## 15. Preguntas frecuentes

### ¿Corrige diferencias?
No. Lee y compara. Tú decides si actuar y cómo, en tu forma habitual de trabajar. [F15]

### ¿Solo SKU es obligatorio?
Sí. Los campos opcionales necesitan asignaciones. Si falta algo de lo que dependen, los totales relacionados no son calculables. [F15]

### ¿Verified significa importación correcta?
No. Se refiere al acuerdo entre lecturas y a la cobertura. No se refiere a cómo funcionó un importador ni a la corrección comercial. [F15]

### ¿Puedo comparar selección?
Sí. Deja desactivada la opción de catálogo entero cuando el archivo es un subconjunto. Los hallazgos de productos inesperados en el comprobante dependen de esa opción. [F15]

### ¿Por qué descargas distintas?
Tienen fines y reglas de exportación distintos. El JSON local conserva todos los detalles de la comparación. Los comprobantes firmados los reducen. El comprobante para un asistente sustituye además las referencias SKU. [F15]

### ¿Necesito asistente?
No. La página funciona sin modelo. La asistencia opcional necesita tu conector configurado, autenticación y consentimiento. [F15]

### ¿Qué pasa copiando sitio?
La copia de la base de datos puede contener el nodo y el firmante antiguos. Crea una identidad nueva para una copia separada y después vuelve a leer los datos del nodo y de la clave. Un cambio de dirección puede bloquear la firma hasta que lo resuelvas. [F15]

### ¿Eliminar revoca firmante externamente?
No. La desinstalación elimina las opciones locales. La revocación externa y la comprobación de comprobantes antiguos son procesos separados. [F15]

## 16. Compatibilidad y límites

La ficha declara probados WordPress `7.1.3` y WooCommerce `11.2.1`. Los mínimos son WordPress `6.9` y PHP `8.1`. El banco de release ejecuta el Guard solo, la sonda de coexistencia y ambos cargados a la vez. Esto no cubre cada combinación de tema, extensión, alojamiento o importador. La lista de combinaciones admitidas está vacía; `combo_unknown` no es una aprobación. [F16]

La activación de red se rechaza. El emparejamiento usa el SKU, no el nombre. Los nombres de las variaciones y los atributos se excluyen de la comparación con la tienda. Una base de datos común, cambios hechos al mismo tiempo y una caché REST antigua pueden limitar las dos lecturas. Sin `intl`, las diferencias Unicode originales se mantienen. [F16]

Límite CSV de la página: `5242880` bytes por archivo. Límite CSV para el asistente: `1048576` bytes. Filas de datos: `10000`, sumadas en los dos archivos. El alojamiento puede fijar límites de carga menores. Dividir un archivo o repetir una lectura no une los informes en un historial completo. [F16]

## 17. Versión y soporte

Esta guía documenta `0.5.1`. Lee el registro de cambios del `readme.txt` correspondiente. Para soporte, indica la release, la etapa, el código de error fijo, el estado y los campos excluidos, con una reproducción sintética. No compartas material de la clave privada ni un informe completo de producción. [F17]

Usa foro de ficha WordPress.org cuando exista; no se afirma publicación realizada. Ayuda: [Plugins WordPress](https://wordpress.org/plugins/) y [Documentación WooCommerce](https://woocommerce.com/documentation/). [F17]
