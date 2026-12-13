# Kat3x Action Doctor · 0.1.2

Tu tienda hace trabajo en segundo plano, y no siempre ves si ese trabajo se ha hecho.
Action Doctor lee Action Scheduler, WP-Cron y los webhooks de WooCommerce del sitio actual.
Tú inicias cada lectura. Recibes un expediente firmado con las horas y los límites de las fuentes.
El plugin no repara ni reenvía nada. En 0.1 no hay ningún canal de correo compatible. Multisitio no compatible.

## 1. Qué problema resuelve y dónde se detiene

El problema: Tu tienda ejecuta tareas en segundo plano, como acciones programadas, eventos de WP-Cron y webhooks que envían datos de la tienda a otros servicios. Cuando algo parece retrasado o ausente, cuesta ver en un solo lugar qué está esperando, retrasado o en pausa.

Qué hace: Action Doctor lee estas tres fuentes en el sitio actual. Las muestra en un solo expediente. El expediente dice cuándo se leyó cada fuente y qué límites se aplican. [F01]

Qué no hace:

- No ejecuta acciones, no llama a hooks y no reenvía webhooks.
- No envía correo y no llama a ningún servicio de red.
- No guarda informes.

Todas las funciones descritas pertenecen a `0.1.2`. No hay límite de tiempo ni acceso de pago. La activación y la desinstalación gestionan aparte las opciones de identidad local. [F01]

## 2. Elige tu recorrido

Elige la fila que corresponde a tu función.

| Lector | Secciones |
|---|---|
| Usuario | 4–9, 13, 14 |
| Administrador | 2, 3, 12, 15 |
| Técnico | `reference.md` |
| Asistente configurado | 10 |


## 3. Requisitos

Necesitas:

- WordPress `6.9` o posterior.
- PHP `8.1` o posterior, con Sodium.
- WooCommerce.
- El permiso `manage_woocommerce` en el sitio único actual.
- Un nodo local y una clave de instalación válida. Deben existir ya.

Sin el permiso, la lectura se rechaza antes de leer ninguna fuente. Si falta una tabla de una fuente, el canal muestra `non_osservabile`. El plugin no crea las tablas que faltan. La activación de red se rechaza. [F03]

## 4. Instala, actualiza y elimina

**Antes de empezar**
Usa una cuenta autorizada en el sitio único previsto. Conserva el ZIP completo de la release. [F03]

1. Sube el ZIP completo desde la página de carga de plugins de WordPress.
2. Actívalo en el sitio único previsto.
3. Abre **WooCommerce > Action Doctor**.
4. Para actualizar, sustituye la release completa. Guarda una copia de la release anterior correspondiente.
5. Para quitarlo, desactívalo y elimínalo desde WordPress.

**Verificar**
Tras la activación, comprueba que la página se abre y que se puede leer un expediente. Las actualizaciones conservan las opciones de identidad. La desactivación sola no borra nada. La desinstalación elimina `kat3x_action_doctor_node`, `kat3x_action_doctor_installation` y `kat3x_action_doctor_installation_public`. Las copias guardadas y las copias de seguridad permanecen. La revocación externa es un paso aparte. [F04]

**Si algo sale mal**
Si el acceso o la lectura fallan, usa la sección 14. Un error no significa que una fuente esté vacía. [F14]


## 5. Lee tu primer expediente

**Antes de empezar**
Usa una cuenta autorizada en el sitio único previsto. Conserva el ZIP completo de la release. [F03]

1. Abre **WooCommerce > Action Doctor**.
2. Selecciona **Leer el expediente local**.
3. En el JSON mostrado, lee la ventana de lectura (`scope`), la hora de cada fuente y `result.channels`.

**Verificar**
Espera cuatro canales: `scheduler`, `cron`, `webhooks`, `email`. El correo es `non_osservabile`. Una fuente disponible sin registros aceptados muestra `osservato_vuoto`. No es una prueba de entrega. No hay muestra de demostración integrada ni un número fijo de registros. Usa un sitio de prueba aislado para los ejemplos sintéticos. [F05]

**Si algo sale mal**
Si el acceso o la lectura fallan, usa la sección 14. Un error no significa que una fuente esté vacía. [F14]


## 6. Revisa acciones y cron

Úsala cuando una tarea programada parece retrasada.

Ejemplo (datos sintéticos en un sitio de prueba):
- Antes: Una acción programada sigue en `pending`. No sabes si está retrasada o solo está esperando.
- Después: El expediente la lista en `scheduler` con un alias local como `e0`. La marca como retrasada, porque es anterior a su hora de lectura menos `300` segundos. No nombra el hook ni una causa.

**Antes de empezar**
Usa una cuenta autorizada en el sitio único previsto. Conserva el ZIP completo de la release. [F03]

1. Selecciona **Leer el expediente local**.
2. Busca `scheduler` y `cron` en `result.channels`.
3. Compara `scaduti_osservati`, `troncato` y `completezza` con la ventana de lectura (`scope`).

**Verificar**
Un evento está retrasado cuando es anterior a su hora de lectura menos `300` segundos. En el programador, el retraso se aplica a `pending`. La ventana predeterminada va de la hora actual menos `86400` segundos a la hora actual más `86400` segundos. Cada fuente devuelve como máximo `50` registros. `cron_wp_disabilitato` refleja `DISABLE_WP_CRON`. `cron_di_sistema` sigue sin ser observable. Ni el retraso ni ese indicador prueban un worker detenido o un fallo del hosting. [F06]

**Si algo sale mal**
Si el acceso o la lectura fallan, usa la sección 14. Un error no significa que una fuente esté vacía. [F14]


## 7. Revisa webhooks y límites del correo

Úsala cuando otro servicio deja de recibir actualizaciones de tu tienda.

Ejemplo (datos sintéticos en un sitio de prueba):
- Antes: Un webhook de prueba ha dejado de enviar actualizaciones. No conoces su estado actual.
- Después: El expediente muestra su estado, por ejemplo `paused`, y su contador de fallos guardado. La completitud sigue en `parziale`. No dice por qué se detuvo el webhook.

**Antes de empezar**
Usa una cuenta autorizada en el sitio único previsto. Conserva el ZIP completo de la release. [F03]

1. Selecciona **Leer el expediente local**.
2. Busca `webhooks`. Lee `stato` y `fallimenti` actuales.
3. Revisa aparte el canal de correo y su límite de evidencia.

**Verificar**
Los estados de los webhooks son `active`, `paused`, `disabled`. El contador de fallos guardado no muestra el umbral efectivo. No muestra por qué se desactivó un webhook. La completitud de los webhooks sigue en `parziale`. Las entregas que faltan y el historial de registros no se reconstruyen. Esta release no tiene un adaptador de correo real. Las etapas sintéticas de mailer o proveedor de las pruebas no son evidencia de entrega compatible. [F07]

**Si algo sale mal**
Si el acceso o la lectura fallan, usa la sección 14. Un error no significa que una fuente esté vacía. [F14]


## 8. Conserva y compara observaciones

Úsala cuando quieras comparar el mismo sitio en dos momentos.

Ejemplo (datos sintéticos en un sitio de prueba):
- Antes: Lees un expediente y luego cambias un ajuste en el sitio de prueba. Quieres comparar los dos momentos.
- Después: Guardas dos archivos separados. Cada archivo tiene su propio `receipt_id`, su ventana y sus horas de fuente. El alias `e0` de un archivo no es el mismo evento que `e0` en el otro.

**Antes de empezar**
Usa una cuenta autorizada en el sitio único previsto. Conserva el ZIP completo de la release. [F03]

1. Copia todo el JSON mostrado en un archivo de texto local. No modifiques ningún campo.
2. Guarda las horas de las fuentes y la ventana de lectura con esa copia.
3. Para una observación posterior, inicia una nueva lectura. Guárdala en un archivo separado.

**Verificar**
Comprueba que cada copia tiene su propio `receipt_id`, su ventana y sus horas de fuente. Los alias como `e0` pertenecen a una sola respuesta. No identifican el mismo evento entre lecturas. La página no tiene archivo de informes ni botón de descarga. La sección 12 explica cómo comprobar la firma. [F08]

**Si algo sale mal**
Si el acceso o la lectura fallan, usa la sección 14. Un error no significa que una fuente esté vacía. [F14]


## 9. Prepara los parámetros

| Parámetro | Obligatorio | Ejemplo | Regla |
|---|---|---|---|
| `da_utc` | No | `2026-11-08T00:00:00Z` | Inicio en UTC |
| `a_utc` | No | `2026-11-09T00:00:00Z` | Fin en UTC, posterior al inicio |
| `limite` | No | `50` | Entero de `1` a `50` |

La página envía una entrada vacía y usa los valores predeterminados. Las solicitudes de un asistente solo aceptan estos parámetros. Todos son opcionales. El intervalo máximo es de `604800` segundos. Las marcas de tiempo necesitan fechas UTC reales en el formato mostrado. No se acepta nada más: ni CSV, ni separador, ni convención decimal, ni elección de codificación, ni carga, ni URL, ni ruta, ni callback, ni identificador de sitio. El ejemplo JSON siguiente es sintético. [F09]

```json
{"da_utc":"2026-11-08T00:00:00Z","a_utc":"2026-11-09T00:00:00Z","limite":50}
```

## 10. Úsalo con tu asistente configurado

Puedes pedir a un asistente de inteligencia artificial que lea el expediente por ti. El asistente llega a tu sitio mediante un conector que tú configuras y autenticas. Una ability es una acción con nombre que el plugin ofrece a ese conector; aquí todas las abilities solo leen. Un modelo de lenguaje grande (LLM) es el modelo de inteligencia artificial que hay detrás del asistente. El payload es el contenido que envía un webhook.

Tu conector necesita `manage_woocommerce` y tu consentimiento antes de pasar un recibo reducido a un asistente. El plugin no llama a ningún modelo. Las abilities `read-scheduler`, `read-cron`, `read-webhooks`, `read-email` y `read-dossier` inician lecturas nuevas. `node-status` y `node-key` leen la identidad y la clave pública. Antepón `kat3x-action-doctor/` a cada nombre. Las abilities que ve el asistente dependen del conector configurado. [F10]

- «Lee el expediente actual y explica los límites de cada fuente.»
- «Explica por qué este evento sintético `pending` figura como retrasado sin atribuir una causa.»
- «Compara el firmante con `node-key` y distingue integridad y entrega.»

Rechaza afirmaciones de reparación correcta, de recepción por el destinatario o de causa conocida del hosting basadas solo en este recibo. El recibo no contiene claves privadas, nombres de hooks, URL de webhooks, payload ni destinatarios. Una llamada correcta no hace observable cada canal. Consulta la [referencia técnica](reference.md). [F10]

## 11. Lee el resultado

| Valor del canal | Significado | No significa | Acción |
|---|---|---|---|
| `osservato` | Registros aceptados leídos | Entrega | Revisa la ventana |
| `osservato_vuoto` | Fuente disponible sin registros aceptados | Ausencia de eventos históricos | Revisa la ventana |
| `non_osservabile` | Fuente no compatible o ilegible | Cero eventos | Revisa la disponibilidad |
| `parziale` | Truncamiento, registros inválidos o límite histórico webhook | Cobertura completa | Lee el motivo y los límites |
| `completa_nella_finestra` | Registros aceptados dentro del límite observado | Historial completo o causa conocida | Conserva ventana y hora |

`esito` y `completezza` pertenecen a cada canal. El `state` externo del recibo es una valoración global aparte. Sus palabras incluyen `verified`, `partial`, `conflict`, `unknown`, `stale`, `denied`. Este lector no los produce todos. Lee `state_reasons` y `not_observable`. Una firma no convierte una observación parcial en completa. No hay combinaciones de compatibilidad admitidas, así que `combo_unknown` sigue siendo un límite. [F11]

## 12. Verifica el recibo firmado

**Antes de empezar**
Usa una cuenta autorizada en el sitio único previsto. Conserva el ZIP completo de la release. [F03]

1. Conserva el JSON original completo del recibo.
2. Obtén `kat3x-action-doctor/node-key` mediante tu conector autenticado.
3. Compara el nodo, el ID de la clave y la clave pública decodificada con el firmante.
4. Aplica las reglas de bytes canónicos y el procedimiento Ed25519 de la [referencia técnica](reference.md).
5. Valora frescura, confianza y ventana de lectura aparte del resultado de la firma.

**Verificar**
Una firma válida muestra la integridad respecto de la clave pública elegida. No muestra entrega, causa, frescura, revocación, admisión ni la identidad del código en ejecución. La página no ofrece comprobación de firma mediante carga. No des nunca una clave privada a un asistente. Las claves antiguas desconocidas requieren evidencia pública de confianza guardada aparte. [F12]

**Si algo sale mal**
Si el acceso o la lectura fallan, usa la sección 14. Un error no significa que una fuente esté vacía. [F14]


## 13. Datos y privacidad

Las solicitudes de diagnóstico no guardan informes, archivos ni registros de diagnóstico. Por eso el plugin no tiene un plazo de conservación de informes. Tú decides cuánto tiempo guardar las copias. Las observaciones exportan estados enumerados, horas, contadores y alias locales de una respuesta. Los argumentos, nombres de hooks, URL de webhooks, datos de webhooks, destinatarios y errores sin procesar se omiten. Los datos reducidos pueden contener aun así seudónimos de nodo y tienda e información temporal. [F13]

La identidad local usa las tres opciones de la sección 4, con autoload desactivado. La clave privada está en la base de datos. Quien accede a la base de datos o ejecuta código en el sitio puede leerla. Protege copias de seguridad y copias. La lectura del nodo usa las funciones de opciones de WordPress. Las cachés de objetos persistentes externas y otros componentes quedan fuera de la ventana de diagnóstico probada. Los registros de las fuentes pueden tener su propia conservación, pero el plugin no los lee ni los reconstruye. El plugin no envía nada automáticamente. Lo que llega a tu asistente depende de tu conector y de tu consentimiento. [F13]

## 14. Resuelve problemas por síntoma

| Síntoma o mensaje | Causa probable | Confirmación | Solución y límite |
|---|---|---|---|
| Permiso denegado. | Falta el permiso | `manage_woocommerce` | Usa una cuenta autorizada; no eludas el permiso |
| Solicitud rechazada. | Nonce o parámetros inválidos | `scope`, UTC, `limite`, nonce | Recarga la página o corrige los parámetros de la solicitud |
| Nodo local no disponible. Activa el plugin antes de la lectura. | Nodo ausente, dirección cambiada o clave inválida | `node-status`, `node-key` | Revisa activación y copia del sitio con un administrador; no hay reinicio automático de identidad |
| Observación no disponible. No se acredita ninguna entrega ni causa. | Fallo al crear o firmar el recibo | `observation_unavailable`, release, `node-key` | Conserva el código y una reproducción sintética para soporte; no se acredita una causa |
| La activación de red no es compatible. Código: node_network_activation_refused | Activación de red solicitada | `node_network_activation_refused` | Usa solo una instalación de sitio único compatible |
| `non_osservabile` | Fuente ausente o no compatible | Tablas y canal | Revisa disponibilidad; correo sigue sin ser compatible |

[F14]

## 15. Preguntas frecuentes

### ¿Repara o reenvía?

No. Las solicitudes de diagnóstico solo leen. [F15]

### ¿El resultado de correo acredita la entrega?

Esta release no admite ningún adaptador de correo real. [F15]

### ¿Un canal vacío equivale a un historial completo?

No. Revisa la disponibilidad, la ventana de lectura y la completitud. [F15]

### ¿Puedo elegir otro sitio?

No. Los identificadores de sitio y de blog se rechazan. [F15]

### ¿Se necesita un asistente?

No. La página local funciona sin modelo. [F15]

### ¿La firma acredita la causa?

No. Cubre los bytes de la observación declarada. [F15]

### ¿Se guardan los informes?

No. Guarda tu propia copia si la necesitas y decide cuánto tiempo conservarla. [F15]

### ¿La edición tiene límite de tiempo?

No. Las funciones descritas no caducan ni tienen acceso de pago. [F15]

## 16. Compatibilidad y límites conocidos

El banco de diagnóstico observó WordPress `7.1.3`, WooCommerce `11.2.1` y PHP `8.3.36`. El PHP mínimo es `8.1`. Es un requisito, no una afirmación de que se probó cada versión de PHP. El banco usa datos sintéticos para permisos, solo lectura, privacidad, firmas y canales acotados. No cubre cada combinación de tema, hosting, caché o extensión. [F16]

No compatibles: multisitio, adaptador de correo externo, análisis en segundo plano y reconstrucción del historial de registros. Un expediente lee las fuentes en momentos distintos. No es una instantánea atómica entre fuentes. La lista de combinaciones admitidas está vacía. Las etiquetas están traducidas; los códigos de resultado no cambian. [F16]

## 17. Versión y soporte

Esta guía documenta `0.1.2`. Consulta el registro de cambios del `readme.txt` correspondiente. Para soporte, usa el foro de la ficha del plugin en WordPress.org cuando esté disponible; aquí no se afirma ninguna publicación. Indica la release, el código fijo, el canal y los límites, con una reproducción sintética. No envíes claves privadas, datos de webhooks de producción ni datos de destinatarios. [F17]
