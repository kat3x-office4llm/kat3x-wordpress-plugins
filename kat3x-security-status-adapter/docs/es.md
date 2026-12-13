# Kat3x Security Status Adapter · 0.1.1

**El problema.** Quien gestiona una tienda a menudo no sabe, de un vistazo, si el sitio esta protegido. La consola de seguridad esta llena de detalles tecnicos y de avisos dificiles de leer.

**La solucion.** Este plugin muestra al administrador del sitio un estado breve: protegido, revisar, no verificable, antiguo o no disponible. Cuenta los avisos de los ultimos dias y propone las comprobaciones que una persona debe hacer. Nunca cambia nada.

**Ejemplo.** El administrador pregunta "mi sitio esta protegido?". La respuesta es: "revisar: falta el acceso en dos pasos para los administradores". La lista dice "activa el acceso en dos pasos para los administradores", y lo hace una persona en la consola.

## Tres pasos
1. **Activa.** Instala WooCommerce y este plugin en el sitio.
2. **Conecta.** El componente de seguridad elegido para el sitio pasa su estado al plugin. Sin esta conexion la respuesta es "no verificable".
3. **Comprueba.** Abre WooCommerce > Kat3x Security Status Adapter como administrador: ves que esta conectado y el estado actual.

## Lo que nunca hace
Nunca bloquea, borra ni cambia ajustes, usuarios, roles, claves o plugins. Nunca muestra direcciones, nombres de usuario o correos y nunca se conecta a otros sitios.

## Limites
El plugin no protege el sitio por si solo: lo hace el componente de seguridad elegido. Solo el administrador puede leer. El registro de incidentes y las notificaciones no estan en esta version.
