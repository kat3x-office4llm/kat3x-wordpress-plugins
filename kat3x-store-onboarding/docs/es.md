# Kat3x Store Onboarding · 0.1.1

**El problema.** Un cliente nuevo quiere usar su aplicacion de chat con la tienda y con su propio sitio, pero no sabe por donde empezar. Muchos acaban pegando una contrasena en el chat, y eso nunca es seguro.

**La solucion.** Este plugin, en la tienda, da pasos claros en cinco idiomas y nunca pide una contrasena, una clave o un codigo. Muestra lo que la tienda ve de la sesion del cliente y guia una primera tarea con el plugin Guard en el sitio del cliente. Al final el cliente puede traer un recibo firmado, y la tienda comprueba que esta intacto.

**Ejemplo.** Un cliente pregunta al chat "como conecto mi sitio?". El chat lee los pasos: instalar el Guard, crear una contrasena aparte en el perfil de WordPress, escribirla solo en los ajustes de la aplicacion de chat, nunca en el chat. Luego el cliente trae el recibo de la primera comprobacion y la tienda responde "intacto, version 0.4.1".

## Tres pasos
1. **Activar.** Instalar WooCommerce y este plugin en la tienda.
2. **Comprobar.** Abrir WooCommerce > Kat3x Store Onboarding: la pagina muestra que partes de la tienda estan conectadas.
3. **Probar.** Pedir al chat los pasos, en su idioma.

## Lo que nunca hace
Nunca se conecta al sitio del cliente, no instala ni cambia nada alli, no guarda recibos y nunca pide una contrasena.

## Limites
La comprobacion de un recibo dice que no se ha cambiado y que version lo produjo. No dice de quien es el sitio. Sin el paquete de idioma los pasos quedan en ingles y la respuesta lo dice.
