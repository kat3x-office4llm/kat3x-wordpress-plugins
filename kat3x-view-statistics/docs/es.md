# Kat3x View Statistics · 0.1.1

**El problema.** El equipo de la tienda quiere saber cuántas personas leen una guía, descargan un producto o lo pagan. Muchas herramientas de estadística mezclan números muy distintos, guardan datos de cada visitante y muestran cero cuando simplemente no han mirado.

**La solución.** Este plugin muestra pocas cifras de la tienda para un periodo, sin ningún dato sobre personas. Para cada cifra dice si se midió, durante cuántos días y de qué fuente. Una fuente que falta aparece como "no disponible", nunca como cero.

**Ejemplo.** El responsable de la tienda abre la página de la semana pasada: 4 lecturas de guías, 1 descarga, 1 pedido pagado, cobertura completa. El número de intentos de instalación dice "no disponible", porque esa fuente todavía no está conectada.

## Tres pasos
1. **Activar.** Instale WooCommerce y este plugin en la tienda.
2. **Abrir.** Vaya a WooCommerce > Kat3x View Statistics: verá los últimos siete días.
3. **Leer.** Mire la línea de cobertura antes de comparar dos cifras.

## Lo que nunca hace
Nunca muestra una persona, una dirección, un usuario, un número de pedido o un importe, y nunca se conecta a otros sitios.

## Límites
Las cifras vienen de un resumen que prepara otra parte de la tienda. Esta primera versión no recoge las visitas por sí misma: sin el resumen, la página dice "no disponible".
