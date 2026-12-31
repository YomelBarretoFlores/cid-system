# Página pública autoadministrable

Objetivo: que el personal del CILN cambie desde el panel lo que la web pública todavía tiene fijo en el código. Rama `feat/portada-autoadministrable` (sobre `feat/rendimiento`). Entrega: `ask-on-risk`. Pruebas: `TRUSTED_PROXIES= vendor/bin/pest --parallel --processes=5`.

## Specs
- **S1** Noticias y afiches: «Crear, editar, programar y retirar, con imágenes y enlace para compartir». «Los afiches de Vacaciones Útiles quedarían como la primera noticia editable»; conserva su dirección `#vacaciones-utiles`. El personal puede publicar con un permiso propio, sin configurar lo demás (supuesto: pedido del audio del 29/12, que el personal publique su publicidad).
- **S2** Programas (regular, acelerado, posgrado): «Cambiar fechas de inicio, horarios y precios».
- **S3** WhatsApp y redes: «Cambiar el número y los enlaces en un solo lugar. Las redes del pie ya se editan, pero las de Noticias no».
- **S4** Trámites y FUT: «Cambiar requisitos, costos y lugar de pago, y reemplazar el PDF».
- **S5** Idiomas: «Cambiar la foto, el saludo y el país».
- **S6** Horarios, fechas y costos no llevan editor: salen de los grupos y tarifas registrados.
- **S7** Solo local y GitHub. Producción no se toca. Sin librerías nuevas. Mientras nadie edite, la página muestra lo mismo que hoy.

## Tasks
- [x] T1 (S1, S7) Noticias · inline
- [x] T2 (S2, S7) Programas · inline
- [x] T3 (S3, S7) WhatsApp y redes · inline
- [x] T4 (S4, S7) Trámites, lugar de pago y FUT · inline
- [x] T5 (S5, S7) Idiomas · inline
- [x] T6 (S1-S7) Manual, diccionario, recorrido en el navegador y suite completa · inline

## Log
- **L1** (2026-12-30) «Bien, ahora vamos para que la página sea automadministrable. Qué secciones falta?, veo que para noticias creo que no hay, qué otras más?» y, tras la propuesta con el orden de S1 a S5: «Sí, está bien, comienza.»
- **2026-12-30** El correo por Gmail se respondió aparte y no forma parte de esta rama: espera la cuenta y la conformidad de la DSTI.
- **2026-12-30** T1 en `ec41a656`; T2 a T5 en el commit siguiente (comparten formulario, limpieza y datos). Las columnas nuevas quedan vacías mientras el contenido sea el publicado con el sistema: guardar sin cambios no fija nada. Los programas editados se muestran aunque haya tarifas; los incluidos, no. Los enlaces de redes ahora también aparecen en el pie. Suite completa 3035/3035; `CostoPorHoraConcurrenteTest` falló una vez en una corrida anterior y pasó en tres repeticiones aisladas y en la corrida final (no se tocó ese código).
- **2026-12-30** Pendiente al instalar: comprobar que GD del servidor escriba WebP y que `public/storage` exista.
