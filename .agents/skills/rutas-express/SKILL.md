---
name: rutas-express
description: >
  Especificación maestra de negocio, identidad visual, arquitectura UI/UX (Desktop, Mobile y Panel
  Admin/Taquilla) y modelo de datos SQL para Rutas Express, plataforma web responsiva de venta y
  reserva de boletos de autobuses de larga distancia. Activar siempre que se diseñen pantallas,
  componentes, flujos de compra/reserva, mapa de asientos, panel administrativo, endpoints,
  validaciones de negocio, esquemas SQL o textos UX para el proyecto Rutas Express.
---

# Rutas Express — Skill Maestra de Proyecto, Diseño y Arquitectura

## 1. Identidad del Proyecto y Negocio
**Rutas Express** es una plataforma web responsiva (escritorio y móvil) para la reserva, compra y
gestión de pasajes de transporte terrestre de larga distancia (rutas nacionales e internacionales),
junto con un módulo configurable para servicios especiales grupales (ej. *Chiva Rumbera*).

- **Eslogan oficial (Manual v1.0):** `"Es posma de larga distancia"`
  - *(Nota: Algunos wireframes de media fidelidad muestran el texto antiguo `"Conectando caminos, acortando distancias"`. Usar siempre el eslogan oficial del Manual v1.0 en producción).*
- **Misión:** Conectar destinos de larga distancia mediante autobuses cómodos y seguros, ofreciendo
  una plataforma web sencilla para elegir asientos y gestionar viajes sin complicaciones.
- **Visión:** Ser la línea de autobuses líder en transporte terrestre nacional e internacional,
  reconocida por su practicidad, flota climatizada y facilidad de reserva digital.
- **Sede de referencia y contacto:** Puerto La Cruz, Venezuela · `hola@rutasexpress.example` ·
  `atencionalcliente@rutasexpress.com` · `@rutasexpress`.
- **Flota estandarizada:** Todas las rutas operan sobre el modelo **Marcopolo G8 Paradiso 1800 DD**
  (gran capacidad, diseñado para largas distancias, climatizado con A/C). Las unidades pueden ser
  **propias** de la empresa o **subcontratadas** (trazables por propietario).

### Pilares de Marca (5 Valores)
1. **Viaje a tu Medida (Flexibilidad Total):** Mapa interactivo de asientos (General/VIP), equipaje
   cobrado por peso exacto en `kg` y reservas desde 20 días antes.
2. **Cuentas Claras (Transparencia):** Sin cargos ocultos; liberación automática a las 24h sin pago
   y penalización fija del 10% al cancelar hasta 4h antes.
3. **Confort en Ruta (Practicidad):** Cabinas climatizadas (ej. *Puerto La Cruz – Caracas*), sin
   comida a bordo y con paradas estratégicas en puntos reconocidos.
4. **Seguridad Integral (Confianza Digital y Física):** Carga obligatoria de Cédula/DNI o Pasaporte
   por compra y autenticación de dos factores (2FA).
5. **Adaptabilidad (Versatilidad Operativa):** Flota propia o subcontratada, rutas y pasarelas
   configurables y módulo de servicios especiales (ej. *Chiva Rumbera*).

---

## 2. Reglas de Negocio Invariantes (Lógica Obligatoria)
Respetar estrictamente estas reglas en frontend, backend, base de datos y copy:

1. **Mapa interactivo de asientos:** Selección visual estilo aerolínea/cine en tiempo real con
   diferenciación entre clase **General** y clase **VIP**.
2. **Clases de asiento configurables:**
   - **General:** Estándar climatizado.
   - **VIP:** Mayor ángulo de reclinación, espacio extra para piernas, cabina delantera silenciosa,
     puertos de carga individuales y Wi-Fi prioritario (tarifas y beneficios editables por el Admin).
3. **Ventana de reserva y liberación automática (20 días / 24 horas):**
   - Las reservas se habilitan desde **20 días antes** de `fecha_hora_salida`.
   - Para quedar confirmada, el pago debe efectuarse como máximo **24 horas antes** de la salida.
   - Al llegar a `<= 24 horas` antes de la salida en estado `pendiente_pago`, el sistema **libera
     automáticamente** el asiento y marca la reserva como `expirada`.
4. **Política de cancelación y reembolsos (4 horas / 10% fee):**
   - Solo se permite cancelar hasta **4 horas antes** de `fecha_hora_salida`.
   - Se aplica un **fee fijo del 10%** sobre el valor cobrado (`monto_rembolsado = precio_cobrado * 0.90`).
   - Con menos de 4 horas antes de la salida, **no se permite cancelar ni hay reembolso**.
5. **Verificación documental obligatoria en cada compra/reserva:**
   - Ruta **nacional**: foto legible de **Cédula de Identidad / DNI**.
   - Ruta **internacional**: foto legible de **Pasaporte**.
   - Formatos admitidos en UI: `PDF`, `JPG`, `PNG`. El usuario puede tener un documento cargado en su
     perfil para agilizar compras, pero cada compra/reserva debe validar el documento del pasajero.
6. **Equipaje configurable:** Opcional, tarifado según peso en kilogramos (`peso_kg`). Reglas y
   precios por `kg` deben leerse de configuración/BD.
7. **Política de comidas:** No se sirve ni vende comida a bordo. Se realizan paradas estratégicas en
   restaurantes/puntos famosos a lo largo de la ruta según la distancia.
8. **Pagos y 2FA:**
   - Pasarelas/métodos de pago **configurables** (ej. PayPal, Tarjeta de crédito/débito y otros que
     habilite el Admin), con opción de guardar método de pago preferido (`token_pago` +
     `datos_enmascarados`, jamás almacenar PAN ni CVC en texto plano).
   - **Autenticación de dos factores (2FA)** soportada y gestionable desde *Acceso y seguridad*.
9. **Fuera de alcance actual (no inventar):**
   - No existen membresías ni programas de puntos/afiliación.
   - No existen rutas turísticas regulares (solo traslados punto a punto y servicios especiales
     configurables en `servicios`).

---

## 3. Roles de Usuario y Permisos (RBAC)
El sistema implementa 3 roles estrictos:

- **`jefe` (Administrador):** Control total del backoffice (Dashboard financiero/operativo, CRUD de
  rutas, viajes, flota propia/subcontratada, propietarios, clases VIP/General, tarifas de equipaje,
  métodos de pago, servicios especiales, usuarios/roles y reportes).
- **`vendedor` (Taquilla física):** Acceso con credenciales propias al módulo de taquilla para
  emitir ventas presenciales, seleccionar asientos, adjuntar foto de documento del pasajero,
  confirmar pagos de reservas pendientes y procesar cancelaciones permitidas. Sin acceso a
  configuración global del sistema ni gestión de roles.
- **`cliente`:** Registro/login (email/teléfono o Google) + 2FA, gestión de datos personales y
  documento, métodos de pago preferidos, compra/reserva, pago, cancelación, seguimiento de viaje y
  descarga de boletos/facturas.

---

## 4. Sistema de Diseño e Identidad Visual (Manual v1.0)
Los wireframes adjuntos son de media fidelidad en escala de grises. Al implementar la interfaz real,
**aplicar siempre la paleta oficial y la tipografía Alexandria** del Manual v1.0, manteniendo soporte
para el **selector de tema Claro / Oscuro** presente en la barra de navegación.

### Paleta de Colores (Design Tokens)
```css
:root {
  /* Colores oficiales de marca */
  --color-asphalt: #212429;     /* Gris Asfalto Oscuro: navbar dark, hero dark, encabezados, texto principal */
  --color-route-blue: #1877BE;  /* Azul Ruta Profundo: isotipo, botones secundarios, enlaces, asiento General */
  --color-sky-cyan: #19B5D8;    /* Celeste Dinámico: "RUTAS" sobre fondo claro, badges A/C, iconos activos, Tu Selección */
  --color-express: #EC732B;     /* Naranja Express: "EXPRESS", CTAs primarios (Comprar/Reservar), categoría VIP */

  /* Superficies y estados UI */
  --color-bg-light: #FFFFFF;
  --color-surface-light: #F8FAFC;
  --color-surface-muted: #F1F5F9;
  --color-bg-dark: #212429;
  --color-surface-dark: #2B2F36;
  --color-border-light: #E2E8F0;
  --color-border-dark: #3A3F47;
  --color-text-muted: #64748B;
  --color-seat-locked: #6B7280; /* Ocupado / En reserva (24h) / Bloqueado */
  --color-success: #22C55E;     /* Confirmación de asiento / documento verificado */
  --color-danger: #EF4444;      /* Alertas de expiración / errores / cancelación */
}
```

### Tipografía Oficial
- **Familia única:** `Alexandria` (Google Fonts).
  - **600–700 (Semibold / Bold):** Títulos (`h1`–`h3`), palabra `"RUTAS"`, botones CTA, precios y
    códigos de asiento.
  - **400–500 (Regular / Medium):** Palabra `"EXPRESS"`, eslogan, inputs, etiquetas y párrafos.
- **Voz y tono:** Español cercano, práctico, directo y transparente. Entusiasta y cálido en Inicio,
  Rutas y Servicios; claro e instructivo en Registro, Documentos, Cancelaciones y 2FA.

### Código Cromático Obligatorio — Selector de Asientos
No alterar esta semántica en ninguna vista (Desktop, Mobile ni Taquilla):
- **General Disponible:** `#1877BE` (Azul Ruta Profundo) — ej. `12A`
- **Asiento VIP Preferencial:** `#EC732B` (Naranja Express) — ej. `02B`
- **Tu Selección (Activo):** `#19B5D8` (Celeste Dinámico) — ej. `04A`
- **En reserva (24h) / Ocupado / Bloqueado:** Gris deshabilitado con icono `X` y `cursor: not-allowed`

### Componente Referencia — Boleto Digital de Embarque
- Cabecera: Imagotipo `RUTAS EXPRESS` + badge de clase (`CLASE VIP` en `#EC732B` o `CLASE GENERAL`
  en `#1877BE`).
- Trayecto destacado: `ORIGEN` → `DESTINO` (ej. `Puerto La Cruz` → `Caracas (CCS)`).
- Metadatos: `ASIENTO: 04-A (Ventana)` · `EQUIPAJE: 25 kg` · `DOC: Cédula Verificada` /
  `Pasaporte Verificado`.
- Pie obligatorio: `* Parada programada de comida en ruta · Cancelación hasta 4h antes (Fee 10%)`.

---

## 5. Arquitectura de Pantallas del Portal Público y Cliente (Desktop & Mobile)

### Shell Global y Navegación
- **Header Desktop:** Isotipo a la izquierda + divisor vertical | Enlaces: `Inicio`, `Rutas`,
  `Nosotros`, `Contacto` (enlace activo resaltado en estilo *pill*) | Derecha: icono de cuenta/perfil
  + **switch de modo Claro/Oscuro**.
- **Header Mobile:** Isotipo a la izquierda | Botón `Menú ☰` a la derecha que despliega pantalla/drawer
  con botones apilados a ancho completo (`Inicio`, `Rutas`, `Nosotros`, `Contacto`), acceso a cuenta
  y switch de tema.
- **FAB Flotante de Boletos (Carrito de Reservas):** Botón circular fijo en esquina inferior derecha
  con icono de ticket y badge contador (ej. `2`), visible en Inicio, Catálogo y Detalle de ruta;
  dirige a `/resumen-reserva`.
- **Footer (3 columnas en Desktop / apilado vertical en Mobile):**
  - `Contacto`: `hola@rutasexpress.example | Puerto La Cruz, Venezuela` + iconos sociales (FB, LI, X, IG).
  - `Rutas`: Nacionales, Internacionales, Rutas Frecuentes (ej. Puerto La Cruz - Caracas), Servicios
    Especiales (Chiva Rumbera).
  - `Nosotros`: ADN Corporativo, Términos de Cancelación, Preguntas Frecuentes, Política de Equipaje,
    Términos y Condiciones.
  - Base: selector de idioma (`Español`) + `© Rutas Express 2026. Todos los derechos reservados.`

### Inventario de Vistas (Fiel a Wireframes Desktop y Mobile)

1. **Inicio (`/`):**
   - **Hero:** 2 columnas en Desktop (izquierda título, descripción y CTA `Ver rutas` en `#EC732B`;
     derecha visual del autobús/viaje) / apilado en Mobile.
   - **Lo más popular — Rutas de larga distancia:** Carrusel horizontal de 4 tarjetas con flechas y
     botón `Ver más` en Desktop / 4 tarjetas apiladas + `Ver más` en Mobile. Cada tarjeta muestra:
     imagen, `Origen → Destino`, etiqueta (`Nacional` / `Internacional`), duración estimada, precio
     en `USD total` y botón `Reservar`.
   - **Sugerencia al cliente:** Bloque destacado en 2 columnas (imagen izquierda, mensaje derecha en
     Desktop / apilado en Mobile) resaltando confort de la flota Marcopolo G8 o promociones activas.
   - **Servicio principal — Elige tu próxima ruta:** Dos tarjetas visuales circulares grandes
     (`Ruta Nacional` y `Ruta Internacional`) lado a lado en Desktop / apiladas en Mobile.
   - **Lo que nos distingue — La calidad es nuestra prioridad:** Grid de 4 diferenciadores con icono
     circular (4 columnas Desktop / 4 tarjetas apiladas Mobile).

2. **Rutas Disponibles / Catálogo (`/rutas`):**
   - Encabezado tipográfico grande `RUTAS DISPONIBLES` acompañado del imagotipo.
   - Barra de búsqueda (`Busca lo que quieras...`) + botón disparador de **Filtros**.
   - **Modal / Sheet de Filtros:**
     - Categorías con contador dinámico: `Ver Todas`, `Rutas Nacionales`, `Rutas Internacionales`,
       `Servicios especiales`.
     - Filtro de `Rango de precio` (`$ min — $ max`).
     - Contador en vivo (`X rutas encontradas`) y botón `Aplicar filtros`.
   - Bloques de catálogo: `Recomendados` (carrusel 4 cols con flechas y dots en Desktop / stack en
     Mobile), `Más vendidos` (misma estructura) y `Todas las rutas` (grilla 4 columnas en Desktop /
     stack en Mobile) con paginación numérica (`1, 2, 3, 4...`).

3. **Detalle de Ruta (`/rutas/:id`):**
   - Cabecera en 2 columnas (Desktop) / apilada (Mobile): imagen, `Origen → Destino`, precio
     destacado, resumen de horario/paradas y botón `Reservar`.
   - Sección `Descripción`: detalles del recorrido, unidad Marcopolo G8 A/C, paradas de comida y
     documento requerido (Cédula o Pasaporte).
   - Sección `También te puede gustar`: carrusel/lista de 4 rutas relacionadas.

4. **Selector de Asientos y Equipaje (Modal sobre Detalle en Desktop / Vista dedicada en Mobile):**
   - **Desktop (Modal 2 columnas):**
     - *Izquierda:* Silueta del autobús con cabecera `Conductor` / `Acceso`, mapa de asientos 2+2 con
       `Pasillo` central, leyenda cromática obligatoria y pestañas inferiores `Asiento VIP` /
       `Asiento General`.
     - *Derecha:* `Elige tu asiento`, precio actualizado, resumen (`Origen → Destino · Asiento 12 ·
       General · 20 kg`), selector de equipaje en `kg` (configurable), verificación/carga de foto de
       documento del pasajero, botón `Reservar` y notificación verde `Asiento seleccionado exitosamente`.
   - **Mobile (Flujo vertical):**
     - Precio y resumen superior, grilla táctil de 4 columnas dividida explícitamente en bloques `VIP`
       y `General` (objetivos táctiles `>= 44x44px`), leyenda cromática, campo numérico
       `Peso del equipaje (kg)`, notificación verde de confirmación y CTA final en español
       (`Agregar a reserva` / `Continuar`). *(Corregir el texto `"Order Now"` del wireframe).*

5. **Resumen de Reserva / Carrito (`/resumen-reserva`):**
   - Contenedor con lista de boletos seleccionados: cada ítem muestra miniatura, `Origen`, `Destino`,
     `ID`, `Fecha`, `Salida`, clase/equipaje y número de asiento destacado (`#12`, `#16`).
   - Pie con enlace `← Regresar`, `Total: $XX.XX` y CTA `Check out` / `Continuar al pago`.

6. **Confirmar y Pagar (`/checkout`):**
   - **Desktop (2 columnas) / Mobile (apilado):**
     - *Columna principal:* `Pagar con` con botones de métodos configurables (ej. `PayPal`,
       `Crédito o débito` y otros activos en BD), selector de método guardado si existe, formulario de
       tarjeta (`Número de tarjeta` con iconos Visa/Mastercard, `Titular de la tarjeta`, `Fecha de
       vencimiento MM/AA`, `CVC`), checkbox **`Guardar método de pago`** (preferido), validación
       final de documento (Cédula/Pasaporte) y CTA `Confirmar y pagar` (más opción de `Reservar y
       pagar luego` si faltan `> 24h`).
     - *Columna resumen:* `Desglose del precio` (boletos por clase, recargo de equipaje por kg y
       `Total (USD)`). *(Nunca incluir campos de envío físico/"Shipping").*

7. **Reserva Confirmada y Factura (`/reserva-confirmada/:id`):**
   - Bloque de confirmación: ilustración de autobús/boleto *(reemplazar la moto genérica del
     wireframe)*, etiqueta `RESERVA CONFIRMADA`, `¡Gracias por tu reserva!`, `N.° de reserva: #123456`,
     aviso `Consulta tu viaje en «Mis reservas»` y botones `Ver mi reserva` y `Ver más rutas`.
   - **Factura oficial** (visible en Desktop y descargable/imprimible en PDF en ambos dispositivos):
     `Información del cliente` (Nombre, Dirección, Correo, Fecha, N.º de factura), tabla
     (`Descripción`, `Precio`, `Cantidad`, `Total`), `TOTAL` y pie con imagotipo e info corporativa.
   - Acceso directo para visualizar/descargar el **Boleto Digital de Embarque**.

8. **Mis Reservas (`/mis-reservas` — Pantalla principal post-login) + Seguimiento de Viaje:**
   - **Sección 1 — Mis Reservas (Confirmadas / En ruta):** Tarjetas con `Origen → Destino`,
     `#Reserva`, `Llegada estimada`, barra de progreso segmentada en 4 tramos y botón `Seguir`.
   - **Sección 2 — Reservas por pagar (Pendientes):** Tarjetas con `#Reserva`, badge `Pendiente`,
     fecha y hora de salida, ruta, asiento, equipaje, recordatorio de reglas
     `Pago ≥24 h antes · Cancelar ≥4 h: 10%` (expandible) y botones `Pagar reserva` y
     `Cancelar viaje` (mostrar modal con desglose del 10% de fee y monto reembolsable si `> 4h`, o
     bloquear con explicación clara si `<= 4h`).
   - **Seguimiento en vivo (Drawer lateral derecho en Desktop / Vista completa en Mobile):**
     - Mapa con ruta trazada, pines de origen/unidad/destino y botón cerrar `✕`.
     - Tarjetas de métricas: `Llegada estimada` y `Distancia de ruta (km)` + barra de progreso.
     - Timeline de estados: `Autobús listo`, `En ruta`, `Llegada confirmada` + desplegable `Ver más`.
     - Botones de soporte: chat/mensaje y `Contactar a servicio al cliente` (en móvil `Mensaje` y
       botón de llamada a soporte/coordinador).

9. **Autenticación (`/login`, `/registro`, `/2fa`):**
   - **Layout:** Split-screen 50/50 en Desktop (panel izquierdo en `#212429` con isotipo,
     `¡Bienvenido a Rutas Express!` e ilustración; panel derecho blanco con formulario) / banner
     superior + formulario en Mobile.
   - **Login:** `¡Hola de nuevo!`, `Correo electrónico o teléfono`, `Contraseña` (con icono
     mostrar/ocultar), `¿Olvidaste tu contraseña?`, CTA `Iniciar sesión`, `Iniciar sesión con Google`
     y enlace `¿No tienes cuenta? Regístrate`.
   - **Registro:** `Crea tu cuenta`, `Nombre completo`, `Correo electrónico o teléfono`, `Contraseña`
     (mínimo 8 caracteres), checkbox de Términos y Política de privacidad, CTA `Registrarse`,
     `Iniciar sesión con Google` y enlace `¿Ya tienes cuenta? Inicia sesión`.
   - **Verificación 2FA (`/2fa`):** Pantalla dedicada para introducir código TOTP/OTP cuando la cuenta
     tiene `two_fa_activo = true`.

10. **Perfil de Usuario (`/cuenta/datos-personales`, `/cuenta/seguridad`, `/cuenta/metodos-pago`):**
    - Menú lateral flotante en Desktop / 3 botones apilados arriba en Mobile (`Datos personales`,
      `Acceso y seguridad`, `Métodos de pago`, `Cerrar sesión`) + botón `Ver perfil`.
    - **Datos personales:** `Nombre de usuario (*)`, `Nombre real (*)`, `Teléfono (*)`, `Correo
      electrónico (*)`, `Tu dirección (*)`, cargador de archivo **`Cargar documento de identidad
      (Cédula/Pasaporte) (*)`** (`PDF/JPG/PNG`), botones `Actualizar datos` y `Borrar todo`.
    - **Acceso y seguridad:** Cambio de contraseña, cambio de correo asociado, **activación y
      configuración de Autenticación en Dos Factores (2FA con QR/código)** e **Historial de
      dispositivos** con botón individual `Cerrar sesión`.
    - **Métodos de pago:** Lista de métodos vinculados enmascarados, selección de método preferido y
      eliminación/alta de métodos configurados.

11. **Institucionales (`/nosotros`, `/contacto`, `/faq`):**
    - **Nosotros:** Hero `Nosotros`, `Nuestra historia`, bloque dividido `Nuestra misión` y
      `Nuestra Visión` (con imagen central superpuesta en Desktop / apilado en Mobile), grid de 4
      tarjetas en `Nuestros Valores` (*Viaje a tu Medida*, *Seguridad Integral*, *Confort en Ruta*,
      *Cuentas Claras*) y galería de 4 fotos.
    - **Contáctanos:** 2 columnas Desktop / apilado Mobile: copy cercano mencionando reservas,
      equipaje y servicios especiales (*Chiva Rumbera*), formulario (`Asunto`, `Tu nombre`, `Correo
      electrónico`, `Descripción (opcional)`, CTA `ENVIAR SOLICITUD`) + fotografía del Centro de
      Atención al Cliente.
    - **Preguntas Frecuentes (FAQ):** Maestro-detalle en 2 tarjetas en Desktop (lista con `+`/`–` a
      la izquierda y respuesta activa a la derecha) / tarjetas desplegadas en Mobile, cubriendo:
      anticipación 20 días / pago 24h, política de comida y paradas, cancelación 4h / 10% fee y
      requisitos de Cédula/Pasaporte.

---

## 6. Panel Administrativo y Taquilla (`/admin/*` y `/taquilla/*`)
Tomar como referencia estructural un **dashboard SaaS modular** (barra superior fija + sidebar
izquierdo colapsable + lienzo en Bento Grid con gráficas y tablas operativas), **re-estilizado
100% a la marca Rutas Express** (nunca usar paletas moradas/genéricas ni textos de plantillas).

### Estructura Visual del Backoffice
- **Topbar fija (`#212429`):** Isotipo de Rutas Express, botón de colapsar sidebar, buscador global
  (`Buscar #reserva, cédula, pasajero, placa o ruta...`), campana de alertas con contador (reservas
  próximas a expirar en 24h, cancelaciones recientes), switch claro/oscuro y avatar del rol activo.
- **Sidebar izquierdo colapsable (agrupado por dominio):**
  - **General:** `Dashboard` (con badge de actividad en vivo).
  - **Operaciones *(solo `jefe`)*:** `Rutas` (Nacionales/Internacionales), `Viajes y Horarios`,
    `Flota (Marcopolo G8)` (unidades propias/subcontratadas y `Propietarios`), `Clases y Asientos`
    (tarifas y beneficios General/VIP).
  - **Ventas y Taquilla *(`jefe` y `vendedor`)*:** `Venta en Taquilla (POS)` (flujo ágil de compra
    presencial con selector de asiento y carga de foto de documento), `Reservas` (Confirmadas /
    Pendientes 24h / Expiradas), `Cancelaciones y Reembolsos (10%)`, `Equipaje (kg)`.
  - **Servicios y Configuración:** `Servicios Especiales` (ej. Chiva Rumbera), `Pasajeros`,
    `Usuarios y Roles` *(solo `jefe`)*, `Métodos de Pago` *(solo `jefe`)*.
- **Lienzo del Dashboard (`Inicio / Dashboard` — Bento Grid):**
  - **Bloque superior izquierdo:** Tarjeta de **Ventas / Ingresos** en USD con gráfica de área/línea
    en `#1877BE`, más dos KPI compactos debajo (`Pasajeros registrados` y `Boletos emitidos` con
    porcentaje de variación `↑/↓`).
  - **Bloque superior derecho:** Tarjeta ancha de **Ocupación y Tráfico Mensual** con gráfica de
    barras comparativas (`Clase General` en `#1877BE` vs. `Clase VIP` en `#EC732B`).
  - **Bloque inferior izquierdo (ancho):** **Tabla operativa interactiva** (ej. *Próximos viajes /
    Reservas recientes*) con botón `+ Nueva venta` / `+ Nuevo viaje`, columna con barra de progreso
    de ocupación (`%` asientos vendidos), estado, actividad reciente y menú de acciones (`⋮`).
  - **Bloque inferior derecho (lateral):** Tarjetas KPI de color sólido con *sparklines*:
    - Azul Ruta (`#1877BE`): Tasa de ocupación / usuarios activos.
    - Naranja Express (`#EC732B`): Conversión VIP o reservas pendientes `< 24h`.
    - Celeste Dinámico (`#19B5D8`): Ingresos por equipaje y servicios especiales.

---

## 7. Modelo de Datos Relacional (SQL)
Esquema normalizado de **19 tablas** compatible con PostgreSQL, MySQL o Supabase.
*(Se corrigen nombres y claves menores del diagrama ER borrador: `cancelaciones.id_cancelacion`,
`propietarios_buses`, atributos propios de `clases_asientos` y relación `tipos_metodos_pago 1:N
metodos_pago`).*

### Tablas y Columnas Principales
1. **`roles`**: `id_rol` (PK), `rol` (`jefe` | `vendedor` | `cliente`)
2. **`usuarios`**: `id_usuario` (PK), `id_rol` (FK), `username`, `email`, `password_hash`,
   `two_fa_secret`, `two_fa_activo` (boolean), `telefono`, `direccion`
3. **`tipos_documentos`**: `id_tipo_documento` (PK), `tipo_documento` (`cedula` | `dni` | `pasaporte`)
4. **`pasajeros`**: `id_pasajero` (PK), `id_usuario_predeterminado` (FK nullable, 0..1),
   `id_tipo_documento` (FK), `nombre`, `apellido`, `numero_documento`, `foto_documento`
5. **`propietarios_buses`**: `id_propietario_bus` (PK), `propietario_bus` (propio / nombre subcontratista)
6. **`modelos_autobuses`**: `id_modelo_autobus` (PK), `marca` (`Marcopolo`),
   `modelo` (`G8 Paradiso 1800 DD`), `capacidad`
7. **`autobuses`**: `id_autobus` (PK), `id_propietario_bus` (FK), `id_modelo_autobus` (FK), `placa`
8. **`clases_asientos`**: `id_clase_asiento` (PK), `nombre` (`General` | `VIP`),
   `recargo_o_tarifa`, `beneficios`
9. **`asientos`**: `id_asiento` (PK), `id_modelo_autobus` (FK), `id_clase_asiento` (FK), `numero`
10. **`rutas`**: `id_ruta` (PK), `origen`, `destino`, `duracion_estimada`, `descripcion_ruta`,
    `precio_base`, `es_internacional` (boolean — determina exigencia de pasaporte)
11. **`viajes`**: `id_viaje` (PK), `id_ruta` (FK), `id_autobus` (FK), `fecha_hora_salida`, `estado`
12. **`tipos_metodos_pago`**: `id_tipo_metodo_pago` (PK), `nombre`, `estado`
13. **`metodos_pago`**: `id_metodo_pago` (PK), `id_usuario` (FK), `id_tipo_metodo_pago` (FK),
    `datos_enmascarados`, `token_pago`, `es_preferido` (boolean)
14. **`pagos`**: `id_pago` (PK), `id_metodo_pago` (FK), `monto_total`, `fecha_pago`, `estado`,
    `referencia`
15. **`reservas`**: `id_reserva` (PK), `id_usuario` (FK), `id_pasajero` (FK), `id_viaje` (FK),
    `id_asiento` (FK), `id_pago` (FK nullable), `fecha_creacion`,
    `estado` (`pendiente_pago` | `confirmada` | `cancelada` | `expirada`), `precio_cobrado`
16. **`equipajes`**: `id_equipaje` (PK), `id_reserva` (FK), `peso_kg`, `precio_cobrado`
17. **`cancelaciones`**: `id_cancelacion` (PK), `id_reserva` (FK), `fecha_cancelacion`,
    `fee_cobrado`, `monto_rembolsado`
18. **`servicios`**: `id_servicio` (PK), `nombre`, `descripcion`, `precio_base`, `estado`
19. **`reserva_servicios`**: `id_reserva_servicio` (PK), `id_usuario` (FK), `id_servicio` (FK),
    `id_pago` (FK nullable), `fecha_reserva`, `estado`

*(Opcional recomendado por UI de Acceso y Seguridad: tabla `sesiones_dispositivos` con `id_sesion`,
`id_usuario`, `user_agent`, `ip`, `ultimo_acceso`, `revocada` para soportar el historial y cierre
de sesión por dispositivo).*

### Reglas de Integridad y Concurrencia Críticas
- **Bloqueo único de asiento por viaje:** Restricción única parcial o bloqueo transaccional sobre
  `(id_viaje, id_asiento)` para estados activos (`pendiente_pago`, `confirmada`) para evitar doble
  venta concurrente.
- **Expiración automática (24h):** Cron/job programado (y verificación al consultar disponibilidad)
  que cambie a `expirada` toda reserva en `pendiente_pago` donde
  `fecha_hora_salida - NOW() <= INTERVAL '24 hours'`.
- **Validación de ventana de reserva (20 días):** Rechazar en backend creación de reservas si
  `fecha_hora_salida > NOW() + INTERVAL '20 days'`.
- **Validación de cancelación (4h / 10%):** Rechazar cancelación si
  `fecha_hora_salida - NOW() < INTERVAL '4 hours'`; caso contrario, registrar en `cancelaciones` con
  `fee_cobrado = ROUND(precio_cobrado * 0.10, 2)` y `monto_rembolsado = precio_cobrado - fee_cobrado`.

---

## 8. Checklist de Calidad y Limpieza al Implementar
- **Cero restos de plantilla:** Eliminar cualquier `Lorem ipsum`, textos en inglés (`Order Now`,
  `Confirm and pay`, `Shipping`), nombres placeholder (`Sweetdeli`, `PHAM TRAN LAN CAM NGOC`,
  `123 Ave, Nueva York`, `CoreUI`) y sustituirlos por contenido real de Rutas Express en español.
- **Configurabilidad total:** No hardcodear rutas, tarifas General/VIP, precio por `kg`, pasarelas
  de pago ni servicios especiales; todo debe gestionarse desde BD y panel del `jefe`.
- **Seguridad:** Contraseñas con Argon2/bcrypt, autorización estricta por rol en cada endpoint,
  validación de MIME/tamaño para fotos de documentos (almacenamiento privado/firmado) y cero
  exposición de `two_fa_secret` o `token_pago` al cliente.
- **Accesibilidad y responsive:** Diseño mobile-first real; botones táctiles `>= 44x44px` en el mapa
  de asientos; los estados nunca deben depender únicamente del color (siempre acompañar con texto,
  etiqueta o icono).