# Especificación Técnica de Interfaces, Posicionamiento y Recreación — Rutas Express

> **Instrucción para OpenCode:** Usa este documento junto con `.agents/skills/rutas-express/SKILL.md` y el código PHP/CSS existente en el repositorio. Construye **una sola aplicación web responsiva** (mobile-first, sin duplicar sitios) respetando la posición exacta de cada bloque en Desktop (`>= 1024px`) y su adaptación en Mobile (`< 768px`). Eleva todos los wireframes de escala de grises al **Manual de Identidad de Marca v1.0** (`#212429`, `#1877BE`, `#19B5D8`, `#EC732B`, fuente `Alexandria`, eslogan `"Es posma de larga distancia"` y modo Claro/Oscuro). Elimina cualquier texto de plantilla (`Lorem ipsum`, inglés, `Sweetdeli`, `CoreUI`, datos ficticios o iconos ajenos a autobuses).

---

## 0. Reglas Globales de Layout y CSS para OpenCode

- **Sistema de contenedores:** `max-width: 1280px; margin-inline: auto; padding-inline: clamp(16px, 4vw, 48px);`.
- **Breakpoints estándar:**
  - Mobile: `< 768px` (1 columna, botones `width: 100%`, objetivos táctiles `>= 44px`).
  - Tablet: `768px – 1023px` (2 columnas donde aplique).
  - Desktop: `>= 1024px` (layout completo según wireframe).
- **Tema Claro / Oscuro:** Controlado por atributo `[data-theme="dark"]` en `<html>` persistido en `localStorage` y enlazado al switch del header.
- **Modularización PHP:** Extraer obligatoriamente en partials reutilizables: `header.php`, `mobile-menu.php`, `footer.php`, `fab-tickets.php`, `route-card.php`, `filters-modal.php`, `seat-modal.php` y `tracking-drawer.php` (adaptando los nombres a la estructura actual de carpetas del proyecto).

---

## 1. Componentes Globales Compartidos

### 1.1 Header de Navegación + `Menú de navegación.png` (Mobile)
- **Posición:** `position: sticky; top: 0; z-index: 100; width: 100%; height: 72px; border-bottom: 1px solid var(--border);`.
- **Desktop (`display: flex; align-items: center; justify-content: space-between;`):**
  - **Izquierda (`display: flex; align-items: center; gap: 24px;`):** Isotipo de Rutas Express (`height: 36px`) → divisor vertical (`1px × 24px`) → `<nav>` horizontal con 4 enlaces (`Inicio`, `Rutas`, `Nosotros`, `Contacto`). El enlace activo usa fondo redondeado tipo *pill* (`border-radius: 999px; padding: 6px 16px;`).
  - **Derecha (`display: flex; align-items: center; gap: 16px;`):** Botón/icono circular de usuario (lleva a `/mis-reservas` o `/login` según sesión) + switch deslizante de modo Claro/Oscuro (`width: 52px; height: 28px; border-radius: 999px`) con icono de sol/luna.
- **Mobile (`< 768px`):**
  - Barra superior con isotipo a la izquierda y botón `Menú ☰` a la derecha.
  - Al pulsar `Menú ☰`, abrir overlay/drawer a pantalla completa (`position: fixed; inset: 0; z-index: 200; padding: 24px 16px;`) con cabecera (isotipo + botón cerrar `✕`) y **4 botones apilados verticalmente** (`display: flex; flex-direction: column; gap: 14px;`): `Inicio`, `Rutas`, `Nosotros`, `Contacto` (`width: 100%; height: 56px; border: 1px solid var(--border); border-radius: 12px; font-weight: 600;`), más acceso a `Mi Cuenta / Iniciar sesión` y el switch Claro/Oscuro al final.

### 1.2 FAB Flotante de Boletos (Carrito de Reservas)
- **Posición:** `position: fixed; right: 28px; bottom: 28px; z-index: 90;` (visible en Inicio, Catálogo y Detalle de ruta).
- **Cómo recrearlo:** Botón circular (`60px × 60px; border-radius: 50%; background: #212429` o `#EC732B`; icono SVG de tickets en blanco) con badge contador en esquina superior derecha (`position: absolute; top: -4px; right: -4px; min-width: 24px; height: 24px; border-radius: 50%; background: #EC732B; color: #FFF; font-weight: 700;`). Al hacer clic redirige a `/resumen-reserva`.

### 1.3 Footer Global
- **Posición:** Al final de todas las vistas excepto Login/Registro. Fondo suave (`--color-surface-light` en modo claro / `#1A1D21` en oscuro), `padding: 56px 0 24px`.
- **Desktop:** Marca `Rutas Express` arriba a la izquierda + grid de 3 columnas (`display: grid; grid-template-columns: 1.2fr 1fr 1fr; gap: 32px;`):
  1. **Columna 1 — Contacto:** `hola@rutasexpress.example | Puerto La Cruz, Venezuela` y fila de 4 iconos sociales (`display: flex; gap: 12px;`).
  2. **Columna 2 — Rutas:** `Nacionales`, `Internacionales`, `Rutas Frecuentes (ej. Puerto La Cruz - Caracas)`, `Servicios Especiales (Chiva Rumbera)`.
  3. **Columna 3 — Nosotros:** `ADN Corporativo`, `Términos de Cancelación`, `Preguntas Frecuentes`, `Política de Equipaje`, `Términos y Condiciones`.
  - **Fila inferior (`display: flex; justify-content: space-between; margin-top: 32px;`):** Selector `Español` a la izquierda y `© Rutas Express 2026. Todos los derechos reservados.` a la derecha.
- **Mobile:** Cambiar grid a `grid-template-columns: 1fr; gap: 24px;`, todo alineado a la izquierda en una columna vertical.

### 1.4 Componente Reutilizable: Tarjeta de Ruta (`route-card.php`)
- **Estructura vertical (`display: flex; flex-direction: column; border-radius: 16px; border: 1px solid var(--border); overflow: hidden;`):**
  1. **Imagen superior:** `aspect-ratio: 16 / 10; object-fit: cover;` con badge opcional en esquina superior derecha (`Nacional` en `#1877BE` o `Internacional` en `#19B5D8`).
  2. **Cuerpo (`padding: 16px; display: flex; flex-direction: column; gap: 6px;`):**
     - Título: `Origen → Destino` (`font-weight: 700`).
     - Metadatos en texto secundario: tipo (`Nacional` / `Internacional`) y duración (`ej. 4h 30min de viaje · A/C`).
     - Precio: monto grande (`$20.99` en `font-weight: 700; font-size: 1.5rem`) + `USD total` en texto pequeño al lado.
     - Botón inferior: `Reservar` (`width: 100%; border-radius: 999px; background: #EC732B; color: #FFF; padding: 10px;`).

---

## 2. Interfaces del Portal Público y Flujo de Compra

### Interfaz 01 — Página de Inicio
- **Archivos de referencia:** `Home.png` (Desktop) · `Inicio.png` (Mobile)
- **Secciones en orden vertical de arriba hacia abajo:**
  1. **Hero (`padding: 64px 0;`):**
     - *Desktop:* `display: grid; grid-template-columns: 1.1fr 0.9fr; align-items: center; gap: 48px;`. Izquierda: `<h1>` grande (propuesta de valor real de Rutas Express, no `Titulo Llamativo`), párrafo descriptivo con el eslogan `"Es posma de larga distancia"` y botón *pill* `Ver rutas` (`#EC732B`, lleva a `/rutas`). Derecha: contenedor visual redondeado (`border-radius: 20px`) del autobús Marcopolo G8 Paradiso 1800 DD.
     - *Mobile:* `grid-template-columns: 1fr;`. Orden vertical: título → texto → botón `Ver rutas` (`width: 100%`) → imagen debajo.
  2. **Sección `Lo más popular` / `Rutas de larga distancia`:**
     - Cabecera centrada (`text-align: center;`): subtítulo pequeño `Lo más popular` + `<h2>` `Rutas de larga distancia`.
     - *Desktop:* Carrusel horizontal de 4 tarjetas (`grid-template-columns: repeat(4, 1fr); gap: 20px;`) con botones circulares `←` `→` centrados debajo y botón secundario *pill* `Ver más` centrado abajo.
     - *Mobile:* 4 tarjetas apiladas (`grid-template-columns: 1fr; gap: 16px;`) + botón ancho completo `Ver más` abajo.
  3. **Sección `Sugerencia al cliente` (banda con fondo suave a ancho completo):**
     - *Desktop:* `grid-template-columns: 1fr 1fr; align-items: center; gap: 48px;`. Imagen a la izquierda (`border-radius: 16px`); título y descripción a la derecha (destacar confort Marcopolo G8, A/C y paradas estratégicas).
     - *Mobile:* `grid-template-columns: 1fr;`. Título y texto arriba, imagen debajo.
  4. **Sección `Servicio principal` / `Elige tu próxima ruta`:**
     - Cabecera centrada (`Servicio principal` / `Elige tu próxima ruta`).
     - *Desktop:* `display: flex; justify-content: center; gap: 80px;` con 2 ítems clickeables: círculo grande (`220px × 220px; border-radius: 50%; overflow: hidden;`) + título debajo (`Ruta Nacional` y `Ruta Internacional`, ambos filtran `/rutas`).
     - *Mobile:* `flex-direction: column; align-items: center; gap: 32px;`.
  5. **Sección `Lo que nos distingue` / `La calidad es nuestra prioridad`:**
     - Cabecera centrada + grilla de 4 ítems (`grid-template-columns: repeat(4, 1fr); gap: 24px;` en Desktop; `1fr` en tarjetas blancas en Mobile). Cada ítem tiene icono circular superior (`#1877BE` o `#19B5D8`), título y párrafo real de Rutas Express (flota climatizada, selección de asiento, transparencia 10%, seguridad 2FA).

---

### Interfaz 02 — Catálogo de Rutas Disponibles
- **Archivos de referencia:** `Rutas disponibles.png` (Desktop) · `Rutas disponibles.jpg` (Mobile)
- **Posicionamiento y recreación:**
  1. **Cabecera del catálogo:**
     - *Desktop:* `display: flex; justify-content: space-between; align-items: flex-end;`. Izquierda: `<h1>` gigante en 2 líneas `RUTAS DISPONIBLES`. Derecha: imagotipo horizontal `RUTAS EXPRESS` con eslogan oficial.
     - *Mobile:* Título `RUTAS DISPONIBLES` arriba en bloque simple.
  2. **Barra de búsqueda y filtros (`display: flex; gap: 12px; max-width: 560px; margin: 24px 0 40px;`):**
     - Input con icono de lupa (`flex: 1; border-radius: 10px; placeholder="Busca origen o destino..."`).
     - Botón cuadrado oscuro (`48px × 48px; border-radius: 10px; background: #212429; color: #FFF;`) con icono de filtros que abre `Filtros.png`.
  3. **Carrusel `Recomendados`:**
     - Fila superior (`display: flex; justify-content: space-between; align-items: center;`): título `Recomendados` a la izquierda; flechas `←` `→` a la derecha (solo Desktop).
     - Contenedor de 4 tarjetas (`grid-template-columns: repeat(4, 1fr)` Desktop / `1fr` Mobile) + fila centrada de indicadores *dots* debajo.
  4. **Carrusel `Más vendidos`:** Misma posición y estructura exacta que `Recomendados`.
  5. **Grilla `Todas las rutas`:**
     - Título a la izquierda + matriz de 4 columnas en Desktop (`grid-template-columns: repeat(4, 1fr); gap: 20px;`, hasta 16 tarjetas por página) y 1 columna en Mobile.
  6. **Paginación inferior:** Centrada (`display: flex; justify-content: center; gap: 8px; margin-top: 32px;`), botones circulares (`36px × 36px`), página activa en `#1877BE` o `#212429` con texto blanco.

---

### Interfaz 03 — Modal de Filtros
- **Archivo de referencia:** `Filtros.png` (Mobile y reutilizable en Desktop)
- **Posición:** `position: fixed; inset: 0; z-index: 300; background: rgba(0,0,0,0.55); display: grid; place-items: center; padding: 16px;`.
- **Contenedor interno (`width: 100%; max-width: 420px; border-radius: 20px; padding: 24px;`):**
  1. Cabecera: `FILTROS` en negrita a la izquierda + botón cerrar `✕` a la derecha.
  2. **Lista de categorías (`display: flex; flex-direction: column; gap: 10px;`):** 4 filas clickeables con fondo suave (`display: flex; justify-content: space-between; padding: 14px 16px; border-radius: 10px;`): `Ver Todas`, `Rutas Nacionales`, `Rutas Internacionales`, `Servicios especiales`, cada una con su contador dinámico a la derecha (resaltar activa con borde `#1877BE`).
  3. **Sección `Precio`:** Etiqueta `Rango de precio` + controles de mínimo y máximo (`$ min — $ max`, slider doble o 2 inputs numéricos).
  4. **Pie:** Contador dinámico en negrita (`X rutas encontradas`) + botón `Aplicar filtros` (`width: 100%; border-radius: 12px; background: #EC732B; color: #FFF; height: 48px;`).

---

### Interfaz 04 — Detalle de Ruta
- **Archivos de referencia:** `Detalle de ruta.png` (Desktop) · `Detalle de ruta_2.png` (Mobile)
- **Posicionamiento y recreación:**
  1. **Bloque principal superior:**
     - *Desktop:* `display: grid; grid-template-columns: 1fr 1fr; gap: 48px; align-items: start;`. Izquierda: imagen cuadrada grande (`aspect-ratio: 1 / 1; border-radius: 20px;`). Derecha (`display: flex; flex-direction: column; gap: 16px;`): título `Origen → Destino`, precio destacado (`font-size: 2.25rem; font-weight: 700;`), resumen de horario/unidad Marcopolo G8 A/C/requisito documental y botón *pill* `Reservar` (`#EC732B`, abre el Selector de Asientos).
     - *Mobile:* `grid-template-columns: 1fr;`. Imagen arriba, título, precio, texto y botón `Reservar` (`width: 100%`) debajo.
  2. **Sección `Descripción` (`margin-top: 40px;`):** Título + texto completo explicando paradas programadas de comida (sin venta a bordo), política de equipaje por kg, ventana de 20 días / pago 24h y cancelación 4h (10% fee).
  3. **Sección `También te puede gustar` (`margin-top: 48px;`):**
     - *Desktop:* Carrusel de 4 tarjetas en fila con botones circulares `←` y `→` posicionados lateralmente a izquierda y derecha.
     - *Mobile:* 4 tarjetas apiladas verticalmente en 1 columna.

---

### Interfaz 05 — Selector de Asientos y Equipaje
- **Archivos de referencia:** `Detalle de ruta-1.png`, `Selector de Asientos y Equipaje.png` (Desktop) · `Asientos y equipaje.png` (Mobile)
- **Comportamiento:**
  - *Desktop:* Modal centrado sobre `Detalle de ruta` (`position: fixed; inset: 0; z-index: 300; background: rgba(0,0,0,0.6);`), caja blanca/oscura `max-width: 920px; width: 95%; border-radius: 24px; padding: 32px; display: grid; grid-template-columns: 1fr 1fr; gap: 36px;`.
  - *Mobile:* Página dedicada (o *sheet* a pantalla completa) en `1` sola columna vertical.
- **Columna Izquierda (Desktop) / Bloque Central (Mobile) — Mapa del Marcopolo G8 Paradiso 1800 DD:**
  - *Desktop:* Tarjeta contenedora redondeada con título `Mapa de asientos`, subtítulo `Origen → Destino` y diagrama del autobús:
    - Cabecera interna (`display: flex; justify-content: space-between;`): izquierda `Conductor` (icono volante), derecha `Acceso` (icono puerta).
    - Grilla de asientos: `display: grid; grid-template-columns: repeat(2, 44px) 40px repeat(2, 44px); gap: 8px; justify-content: center;`. Columna central reservada para etiqueta vertical `Pasillo` (`writing-mode: vertical-rl;`).
    - Debajo del diagrama: leyenda cromática obligatoria y 2 pestañas centradas (`Asiento VIP` | `Asiento General`, subrayada la activa para cambiar piso/zona).
  - *Mobile:* Tarjeta compacta con secciones explícitas `VIP` (fila de 4 asientos) y `General` (filas de 4 asientos, `grid-template-columns: repeat(4, 1fr); gap: 10px;`, botones `min-height: 48px;`) + leyenda debajo.
  - **Colores obligatorios de asiento (nunca alterar):**
    - General Disponible: `#1877BE` (texto blanco)
    - VIP Disponible: `#EC732B` (texto blanco)
    - Tu Selección: `#19B5D8` (borde/sombra destacada, texto blanco)
    - Ocupado / En reserva (24h) / Bloqueado: `#6B7280` con icono `X` y `disabled` (`cursor: not-allowed`).
- **Columna Derecha (Desktop) / Cabecera + Pie (Mobile) — Configuración:**
  - Título `Elige tu asiento`, precio dinámico actualizado (tarifa base + recargo VIP + equipaje), resumen en una línea (`Origen → Destino · Asiento 12 · General · 20 kg`), etiqueta `N.° 12 · General`.
  - Bloque **Equipaje:** Control numérico/stepper `Peso del equipaje (kg)` con cálculo automático del costo adicional según tarifa por kg de BD.
  - Bloque **Documento del pasajero:** Indicador si ya tiene Cédula/Pasaporte cargado en perfil o input rápido `PDF/JPG/PNG` exigiendo Pasaporte si `ruta.es_internacional == true`.
  - Banner/Toast verde (`#22C55E`): icono check + `Asiento seleccionado exitosamente`.
  - Botón CTA principal en español (`Agregar a mi reserva` / `Continuar`, **nunca** `Order Now`).

---

### Interfaz 06 — Resumen de Reserva (Carrito de Boletos)
- **Archivos de referencia:** `Resumen de Reserva.png` (Desktop) · `Resumen de Reserva_2.png` (Mobile)
- **Posición:** Contenedor centrado (`max-width: 820px; margin: 48px auto;`).
- **Estructura:**
  1. `<h1>` `Resumen de Reserva`.
  2. **Lista de boletos:**
     - *Desktop:* Caja única redondeada con cabecera `Boleto` y filas divididas por `1px solid var(--border)`. Cada fila usa `display: grid; grid-template-columns: 72px 1fr auto; gap: 20px; align-items: center; padding: 20px;`: miniatura a la izquierda; centro con `Origen`, `Destino`, `ID`, `Fecha`, `Salida`, clase y equipaje; derecha con `Asiento:` + número grande (`#12`, `font-size: 2rem; font-weight: 700;`) y opción de quitar boleto.
     - *Mobile:* Tarjetas independientes apiladas (`border-radius: 16px; padding: 20px;`), cabecera `flex justify-between` (`Boleto` a la izquierda, `#12` grande a la derecha), datos debajo (`ID`, `Fecha`, `Salida`, `Origen`, `Destino`, `Asiento`).
  3. **Barra inferior:**
     - *Desktop:* `display: flex; justify-content: space-between; align-items: center; border-top: 1px solid var(--border); padding-top: 20px;`. Izquierda: enlace `← Regresar`. Derecha: `Total: $40.00` + botón *pill* `Continuar al pago` (`#EC732B`).
     - *Mobile:* Fila `Total:` / `$40.00` (`flex justify-between`) → botón `width: 100%` `Continuar al pago` → enlace centrado `← Regresar` debajo.

---

### Interfaz 07 — Confirmar y Pagar (Checkout)
- **Archivos de referencia:** `Pago de reserva.png` (Desktop) · `Pago de reserva variante 2.png` + `X - 8.png` (Mobile)
- **Posición:**
  - *Desktop:* `display: grid; grid-template-columns: 1.4fr 1fr; gap: 48px; align-items: start;`.
  - *Mobile:* `grid-template-columns: 1fr; gap: 24px;` (formulario arriba, desglose y botón pagar abajo).
- **Columna Principal (`Confirmar y pagar`):**
  1. Subtítulo `Pagar con` + selector de métodos configurables activos en BD (`display: flex; gap: 16px;` en Desktop / apilado en Mobile): ej. `PayPal`, `Crédito o débito`, etc.
  2. Si el usuario tiene métodos guardados: selector rápido de tarjeta/método enmascarado preferido.
  3. Formulario de tarjeta (visible al elegir tarjeta): cabecera `Tarjeta de crédito o débito` con iconos Visa/Mastercard a la derecha (rescatado de `X - 8.png`), input `NÚMERO DE TARJETA` (con check de validación), input `TITULAR DE LA TARJETA`, fila 2 columnas (`grid-template-columns: 1fr 1fr; gap: 16px;`) con `FECHA DE VENCIMIENTO (MM/AA)` y `CVC`, y checkbox **`Guardar como método de pago preferido`** (rescatado de `X - 8.png`).
  4. Botón principal `Confirmar y pagar` (`#EC732B`) + botón secundario opcional `Reservar y pagar luego (hasta 24h antes)` si la salida es a `> 24 horas`.
- **Columna Resumen (`Desglose del precio`):**
  - Lista de líneas (`Boleto General $20 x 2`, recargo `VIP`, `Equipaje X kg`) y caja resaltada `Total (USD)` en negrita. *(Descartar por completo `Shipping` y cualquier referencia de `Sweetdeli`).*

---

### Interfaz 08 — Reserva Confirmada, Factura y Boleto Digital
- **Archivos de referencia:** `Reserva confirmada.png` (Desktop) · `Reserva confirmada_2.png` (Mobile)
- **Posicionamiento y recreación:**
  1. **Bloque superior de confirmación:**
     - *Desktop:* `display: flex; justify-content: center; align-items: center; gap: 36px; padding: 48px 0;`. Izquierda: ilustración SVG de autobús/boleto confirmado *(reemplazar la moto del wireframe)*. Derecha: etiqueta `RESERVA CONFIRMADA`, `<h1>` `¡Gracias por tu reserva!`, `N.° de reserva: #123456`, subtítulo `Consulta tu viaje en «Mis reservas»` y fila de 2 botones *pill*: `Ver mi reserva` (`#EC732B`) y `Ver más rutas` (bordeado).
     - *Mobile:* Apilado centrado (`text-align: center;`), ilustración arriba, textos al centro y los 2 botones a ancho completo apilados abajo (más botón `Descargar Factura / Boleto`).
  2. **Boleto Digital de Embarque (del Manual v1.0):**
     - Tarjeta destacada con borde punteado estilo pase de abordar: cabecera oscura `#212429` con logo `RUTAS EXPRESS` y badge `CLASE VIP` (`#EC732B`) o `CLASE GENERAL` (`#1877BE`); fila `ORIGEN → DESTINO`; grilla de metadatos (`ASIENTO`, `EQUIPAJE`, `DOC: Cédula/Pasaporte Verificado`); pie obligatorio `* Parada programada de comida en ruta · Cancelación hasta 4h antes (Fee 10%)`.
  3. **Bloque `Factura` (visible debajo en Desktop y colapsable/imprimible en Mobile):**
     - Título `Factura` + separador horizontal.
     - `INFORMACIÓN DEL CLIENTE` en 2 columnas (`NOMBRE`, `DIRECCIÓN`, `CORREO` izquierda; `FECHA`, `NÚMERO DE FACTURA` derecha).
     - Tabla responsive (`DESCRIPCIÓN`, `PRECIO`, `CANTIDAD`, `TOTAL`) con cabecera suave y banda final resaltada `TOTAL: $XX.XX`.
     - Pie de factura (`display: flex; justify-content: space-between; align-items: center;`): imagotipo izquierda; `@rutasexpress`, dirección en Puerto La Cruz y correo `atencionalcliente@rutasexpress.com` derecha.

---

### Interfaz 09 — Mis Reservas (Vista Post-Login)
- **Archivo de referencia:** `mis reservas.png` (Desktop; adaptar a 1 columna en Mobile)
- **Posicionamiento y recreación:**
  - Contenedor centrado (`max-width: 960px; margin: 40px auto;`).
  1. **Sección 1 — `Mis Reservas` (Confirmadas / En curso):**
     - Grid de 2 columnas en Desktop (`grid-template-columns: repeat(2, 1fr); gap: 20px;`) / `1fr` en Mobile.
     - Cada tarjeta (`border-radius: 16px; padding: 20px; border: 1px solid var(--border);`): arriba `Origen → Destino` y `#Reserva`; medio `display: flex; justify-content: space-between; align-items: center;` con icono reloj + `Llegada estimada` (`35 min`) a la izquierda y botón `Seguir` (abre el Drawer de seguimiento) a la derecha; abajo **barra de progreso de 4 segmentos horizontales** (`grid-template-columns: repeat(4, 1fr); gap: 6px;`, tramos completados en `#19B5D8`).
     - Incluir botón superior derecho `+ Nueva reserva` (redirige a `/rutas`).
  2. **Sección 2 — `Reservas por pagar` (Pendientes):**
     - Grid de 2 columnas en Desktop / `1fr` en Mobile.
     - Cada tarjeta contiene:
       - Cabecera (`flex justify-between`): `Reserva #14256` + badge *pill* `Pendiente` (`#EC732B` suave).
       - Fila de fecha/hora (`DD/MM/AA` con icono calendario + hora con icono reloj).
       - Detalle: `Origen → Destino`, `Asiento 12 · Equipaje: 20 kg`.
       - Acordeón compacto (`⌄`): `Pago ≥24 h antes · Cancelar ≥4 h: 10%` (al expandir muestra cuenta regresiva antes de la liberación automática).
       - Fila inferior de 2 botones (`grid-template-columns: 1fr 1fr; gap: 12px;`): `Pagar reserva` (primario `#EC732B`, va a `/checkout`) y `Cancelar viaje` (secundario; abre modal de confirmación calculando el 10% de fee o bloquea si faltan `< 4h`).

---

### Interfaz 10 — Seguimiento de Viaje en Vivo
- **Archivos de referencia:** `mis reservas-1.png` (Desktop Drawer) · `Seguimiento de viaje.png` (Mobile Vista Completa)
- **Posición:**
  - *Desktop:* Drawer deslizable pegado a la derecha (`position: fixed; top: 0; right: 0; bottom: 0; width: 420px; z-index: 350; overflow-y: auto; box-shadow: -8px 0 32px rgba(0,0,0,0.2);`) con backdrop oscurecido detrás.
  - *Mobile:* Vista completa vertical bajo el header móvil (con botón cerrar `✕` flotando arriba a la derecha sobre el mapa).
- **Estructura vertical interna:**
  1. **Mapa (`height: 300px; position: relative;`):** Botón circular cerrar `✕` (`position: absolute; top: 16px; right: 16px;`), ruta trazada y marcadores de origen, bus en tránsito y destino.
  2. **Métricas (`display: grid; grid-template-columns: 1fr 1fr; gap: 12px; padding: 16px;`):** Tarjeta `Llegada estimada` (`35 min`) y tarjeta `Distancia de ruta` (`360 km`).
  3. **Barra de progreso segmentada en 4 tramos** (`#19B5D8`).
  4. **Timeline vertical de hitos:** Lista con icono a la izquierda, estado en negrita y hora a la derecha: `Llegada confirmada` (pendiente), `En ruta` (check + hora), `Autobús listo` (check + hora) + desplegable `Ver más ⌄`.
  5. **Acciones de soporte en la base:**
     - *Desktop:* Fila con botón cuadrado de chat + botón ancho `Contactar a servicio al cliente`.
     - *Mobile:* Dos botones apilados a ancho completo (`Mensaje` bordeado y `Llamar a soporte` primario).

---

### Interfaz 11 — Nosotros
- **Archivos de referencia:** `About Us.png` (Desktop) · `Nosotros.png` (Mobile)
- **Secciones en orden vertical:**
  1. **Banner superior:** Fondo suave a ancho completo con `<h1>` gigante `Nosotros` (centrado en Desktop, izquierda en Mobile).
  2. **Sección `Nuestra historia`:**
     - *Desktop:* `grid-template-columns: 1fr 1fr; gap: 48px; align-items: center;` (imagen izquierda, texto derecha).
     - *Mobile:* `1fr` (título → imagen → párrafo). Usar el eslogan oficial `"Es posma de larga distancia"`.
  3. **Sección Misión y Visión:**
     - *Desktop:* Contenedor `position: relative; display: grid; grid-template-columns: 1fr 1fr; gap: 16px;`. Panel izquierdo `Nuestra misión` (texto alineado a la izquierda con `padding-right: 110px`), panel derecho `Nuestra Visión` (texto alineado a la derecha con `padding-left: 110px`), e **imagen cuadrada central superpuesta** (`position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); width: 180px; height: 180px; border-radius: 16px; z-index: 2;`).
     - *Mobile:* Bloques apilados verticalmente sin imagen superpuesta (`Nuestra misión` seguido de `Nuestra Visión`).
  4. **Sección `Nuestros Valores`:**
     - Título centrado `Nuestros Valores` + grid de 4 columnas en Desktop (`repeat(4, 1fr); gap: 24px;`) / 4 tarjetas blancas apiladas en Mobile:
       1. `Viaje a tu Medida` (`FLEXIBILIDAD`)
       2. `Seguridad Integral` (`PROTECCIÓN`)
       3. `Confort en Ruta` (`COMODIDAD`)
       4. `Cuentas Claras` (`TRANSPARENCIA`)
  5. **Galería inferior (Desktop):** Banda horizontal a ancho completo con 4 imágenes de la flota/paradas en fila (`grid-template-columns: repeat(4, 1fr); gap: 24px;`).

---

### Interfaz 12 — Contáctanos
- **Archivos de referencia:** `Contact Us.png` (Desktop) · `Contacto.png` (Mobile)
- **Posición:**
  - *Desktop:* `display: grid; grid-template-columns: 1fr 1fr; gap: 48px; align-items: stretch; padding: 56px 0;`.
  - *Mobile:* `grid-template-columns: 1fr; gap: 28px;`.
- **Columna Izquierda (Desktop) / Arriba (Mobile):**
  - `<h1>` `Contáctanos` + párrafo introductorio mencionando dudas sobre reservas, equipaje y servicios especiales (*Chiva Rumbera*).
  - Formulario: `<select>` `Asunto`, fila 2 columnas en Desktop / 1 en Mobile (`Tu nombre`, `Correo electrónico`), `<textarea>` `Descripción (opcional)` y botón *pill* `ENVIAR SOLICITUD` (`#EC732B`).
- **Columna Derecha (Desktop) / Debajo (Mobile):** Tarjeta vertical redondeada (`border-radius: 20px; min-height: 360px; overflow: hidden;`) con fotografía del Centro de Atención al Cliente.

---

### Interfaz 13 — Preguntas Frecuentes (FAQ)
- **Archivos de referencia:** `FAQ.png` (Desktop) · `Preguntas frecuentes.png` (Mobile)
- **Estructura:**
  - Título `<h1>` centrado `Preguntas frecuentes`.
  - *Desktop (Maestro-Detalle):* `display: grid; grid-template-columns: 340px 1fr; gap: 24px; max-width: 960px; margin: 32px auto;`.
    - **Tarjeta izquierda:** Lista vertical de preguntas clickeables con prefijo `+` (inactiva) o `–` (activa en `#1877BE`).
    - **Tarjeta derecha:** Muestra dinámicamente el título y la respuesta completa de la pregunta activa.
  - *Mobile:* 4 tarjetas blancas apiladas verticalmente (`display: flex; flex-direction: column; gap: 16px;`) con pregunta y respuesta visibles (o acordeón expandible) cubriendo las 4 reglas clave: 20 días/24h, sin comida a bordo/paradas, cancelación 4h con 10% fee y Cédula/Pasaporte obligatorio.

---

## 3. Interfaces de Autenticación y Cuenta de Usuario

### Interfaz 14 — Iniciar Sesión y Crear Cuenta (+ 2FA)
- **Archivos de referencia:** `log in.png` + `Create account.png` (Desktop) · `Iniciar sesión.png` + `Crear cuenta.png` (Mobile)
- **Posición:**
  - *Desktop:* Split-screen a pantalla completa (`min-height: 100vh; display: grid; grid-template-columns: 1fr 1fr;`), sin header ni footer global.
    - **Panel izquierdo (`background: #212429; color: #FFF; padding: 40px; display: flex; flex-direction: column; justify-content: space-between;`):** Isotipo arriba a la izquierda; centro con `<h1>` `¡Bienvenido a Rutas Express!`, eslogan/descripción breve y contenedor visual de autobús.
    - **Panel derecho (`display: flex; align-items: center; justify-content: center; padding: 48px;`):** Formulario centrado (`max-width: 400px; width: 100%;`).
  - *Mobile:* Header móvil arriba → banner superior (`¡Bienvenido a Rutas Express!` + imagen) → formulario debajo a ancho completo.
- **Campos exactos:**
  - **Login:** `¡Hola de nuevo!`, subtítulo `Busca tu mejor destino al mejor precio`, `Correo electrónico o teléfono`, `Contraseña` (con botón ojo mostrar/ocultar a la derecha), enlace `¿Olvidaste tu contraseña?`, CTA *pill* `Iniciar sesión` (`#EC732B`), divisor `o accede con otra cuenta`, botón bordeado `Iniciar sesión con Google` y pie `¿No tienes cuenta? Regístrate`.
  - **Registro:** `Crea tu cuenta`, subtítulo `Es gratis y fácil`, `Nombre completo`, `Correo electrónico o teléfono`, `Contraseña` (nota inferior: `Debe tener al menos 8 caracteres`), checkbox de Términos y Política de privacidad, CTA *pill* `Registrarse` (`#EC732B`), `Iniciar sesión con Google` y pie `¿Ya tienes cuenta? Inicia sesión`.
  - **Paso 2FA (al iniciar sesión si `two_fa_activo == 1`):** Mismo split-screen mostrando 6 inputs numéricos para código TOTP/OTP y botón `Verificar código`.

---

### Interfaz 15 — Datos Personales (Perfil)
- **Archivos de referencia:** `Datos personales.png` (Desktop) · `Datos personales_2.png` (Mobile)
- **Posición:**
  - *Desktop:* `display: grid; grid-template-columns: 260px 1fr; gap: 48px; align-items: start; padding: 48px 0;`.
    - **Sidebar izquierdo:** Tarjeta flotante con sombra suave (`border-radius: 16px; padding: 20px;`) con 4 enlaces verticales: `Datos personales` (activo), `Acceso y seguridad`, `Métodos de pago` y `Cerrar sesión`.
  - *Mobile:* Los enlaces de cuenta se renderizan arriba como botones bordeados apilados a ancho completo, seguidos por el formulario en 1 columna.
- **Formulario derecho (`Datos personales`):**
  - Cabecera (`flex justify-between items-center`): `<h1>` `Datos personales` + botón *pill* bordeado `Ver perfil`; debajo aviso `LOS CAMPOS CON (*) SON OBLIGATORIOS.` y subtítulo `Datos de la cuenta`.
  - Grilla de inputs (`grid-template-columns: 1fr 1fr; gap: 16px;` Desktop / `1fr` Mobile):
    - Fila 1: `NOMBRE DE USUARIO (*)` | `NOMBRE REAL (*)`
    - Fila 2: `TELÉFONO (*)` | `CORREO ELECTRÓNICO (*)`
    - Fila 3 (`grid-column: 1 / -1`): `TU DIRECCIÓN (*)` (`textarea`)
    - Fila 4 (`grid-column: 1 / -1`): Zona de carga de archivo **`CARGAR DOCUMENTO DE IDENTIDAD (CÉDULA/PASAPORTE) (*)`** con botón `+ Selecciona tu documento (PDF/JPG/PNG)` y vista previa del estado de verificación.
  - Acciones inferiores: botón *pill* `Actualizar datos` (`#1877BE` o `#EC732B`) + botón secundario `× Borrar todo` (lado a lado en Desktop / apilados en Mobile).

---

### Interfaz 16 — Acceso y Seguridad (+ Métodos de Pago)
- **Archivos de referencia:** `Login & Security.png`, `Login & Security_2.png` (Desktop) · `Acceso y seguridad.png` (Mobile)
- **Posición:** Mismo layout de 2 columnas (Desktop) / apilado (Mobile) que `Datos personales`.
- **Bloques del panel principal:**
  1. **Sección `Inicio de sesión`:** Filas divididas por borde inferior (`display: flex; justify-content: space-between; align-items: center; padding: 18px 0;` en Desktop; tarjetas individuales con botón `width: 100%` en Mobile):
     - `Contraseña` (`Actualizada hace X`) + botón bordeado `Cambiar contraseña`.
     - `Correo electrónico asociado` + botón bordeado `Cambiar correo electrónico`.
     - **Autenticación en Dos Factores (2FA):** Estado (`Activado` en `#22C55E` / `Desactivado`) + botón `Configurar / Desactivar 2FA` (despliega código QR y verificación).
  2. **Sección `Historial de dispositivos`:** Lista de sesiones activas (dispositivo/navegador, fecha y hora) con botón individual `Cerrar sesión` por cada dispositivo.
  3. **Subvista `Métodos de pago` (`/cuenta/metodos-pago`):** Mismo shell de cuenta listando tarjetas/métodos tokenizados (`datos_enmascarados`), radio/badge `Preferido`, botón `+ Agregar método` y botón `Eliminar`.

---

## 4. Panel Administrativo (`jefe`) y Taquilla (`vendedor`)

### Interfaz 17 — Dashboard y Backoffice Operativo
- **Archivo de referencia:** `image_8f01de.png` *(referencia estructural únicamente; reemplazar por completo marca CoreUI, paleta morada y textos en inglés)*.
- **Posición del Shell (`display: grid; grid-template-columns: 260px 1fr; grid-template-rows: 64px 1fr; min-height: 100vh;`):**
  - **Topbar fija (`grid-column: 1 / -1; background: #212429; color: #FFF; display: flex; align-items: center; justify-content: space-between; padding: 0 24px;`):**
    - Izquierda: isotipo `RUTAS EXPRESS`, botón colapsar sidebar (`☰` / `<`) y buscador global (`Buscar #reserva, cédula, pasajero, placa o ruta...`).
    - Derecha: icono alertas/notificaciones con badge rojo (expiraciones 24h y cancelaciones), switch Claro/Oscuro y avatar con etiqueta de rol (`Jefe` o `Vendedor`).
  - **Sidebar izquierdo (`width: 260px` colapsable a `72px` en Desktop; drawer off-canvas en Mobile):**
    - `Dashboard` (badge `EN VIVO` en `#19B5D8`).
    - Grupo `OPERACIONES` *(visible solo para rol `jefe`)*: `Rutas`, `Viajes y Horarios`, `Flota (Marcopolo G8)`, `Propietarios (Propia/Subcontratada)`, `Clases General / VIP`.
    - Grupo `VENTAS Y TAQUILLA` *(visible para `jefe` y `vendedor`)*: `Venta en Taquilla (POS)`, `Reservas`, `Cancelaciones (Fee 10%)`, `Equipaje (kg)`.
    - Grupo `GESTIÓN`: `Servicios Especiales (Chiva)`, `Pasajeros`, `Usuarios y Roles` *(solo `jefe`)*, `Métodos de Pago` *(solo `jefe`)*.
  - **Área Principal (`padding: 28px; background: var(--color-surface-light); overflow-y: auto;`):**
    1. **Cabecera:** `<h1>` `Dashboard` + breadcrumb `Inicio / Dashboard`.
    2. **Fila superior Bento (`display: grid; grid-template-columns: 1fr 1.6fr; gap: 24px;` en Desktop / `1fr` en Mobile):**
       - *Izquierda (apilado):*
         - Tarjeta grande `Ventas del Mes` (monto destacado en `#1877BE` + gráfica de área/línea suavizada).
         - Sub-grid `grid-template-columns: 1fr 1fr; gap: 16px;` debajo con 2 tarjetas KPI: `Pasajeros` y `Reservas` (icono en caja suave, cifra grande y variación porcentual verde `↑` / roja `↓`).
       - *Derecha:* Tarjeta ancha `Ocupación y Ventas Mensuales` con gráfica de barras agrupadas (`Ene–Dic`) comparando `Clase General` (`#1877BE`) vs. `Clase VIP` (`#EC732B`).
    3. **Fila inferior Bento (`display: grid; grid-template-columns: 1.8fr 0.8fr; gap: 24px; margin-top: 24px;` en Desktop / `1fr` en Mobile):**
       - *Izquierda:* Tarjeta de **Tabla Operativa** (`Próximos viajes y reservas` + subtítulo contador + botón superior derecho `+ Nueva venta / viaje` en `#EC732B`). Columnas: `Ruta / Pasajero`, `Tipo` (Nacional/Internacional), `Ocupación / Progreso` (barra horizontal con porcentaje), `Estado / Actividad` y menú contextual (`⋮`).
       - *Derecha (stack vertical `gap: 20px`):* Tarjetas KPI de color sólido con *sparkline* blanca:
         - Tarjeta 1 (`background: #1877BE; color: #FFF;`): Ocupación promedio / usuarios activos.
         - Tarjeta 2 (`background: #EC732B; color: #FFF;`): Conversión VIP o Reservas pendientes `< 24h`.
         - Tarjeta 3 (`background: #19B5D8; color: #FFF;`): Ingresos por Equipaje (kg) y Servicios Especiales.
