# Guía de Integración — Panel Administrativo Rutas Express

Todo el Panel Administrativo está **100% encapsulado dentro de `rutasexpress/admin/`**.
No se ha modificado ningún archivo externo (`index.php`, `login.php`, `registro.php`, `config/puente.php`, `assets/`) para garantizar un `git pull` limpio y sin conflictos cuando lleguen los nuevos archivos del proyecto.

---

## 1. Estructura Organizada (`rutasexpress/admin/`)

```text
admin/
├── index.html                  # Interfaz principal (funciona con servidor HTTP estático o PHP)
├── index.php                   # Entrada PHP lista para Apache/Docker con auth_guard.php
├── api/
│   ├── api.php                 # API REST unificada (PDO -> ../../config/puente.php)
│   └── auth_guard.php          # Guardia por rol (id_rol === 2, sin 2FA)
├── assets/
│   └── isotipo-color.svg
├── css/
│   ├── tokens.css              # Tokens oficiales y variables Dark Mode
│   ├── layout.css              # Shell, sidebar, topbar, responsive
│   ├── components.css          # Modales, tablas, badges, formularios
│   └── dashboard.css           # Bento grid, Factura imprimible y Mapa de asientos 2+2
└── js/
    ├── app.js                  # Router SPA, estado, dark mode, polling
    ├── components/
    │   ├── charts.js           # Gráficos SVG (líneas y dona)
    │   ├── facturaModal.js     # Comprobante / Factura alineado al diseño Reserva Confirmada
    │   ├── modal.js            # Controlador de modales accesible
    │   ├── seatMap.js          # Cabina 2+2 (Conductor, Acceso, Pasillo, VIP/General)
    │   └── ui.js               # Helpers, badges, toasts y validación
    ├── services/
    │   ├── mockDatabase.js     # Datos preview locales (respaldo si BD aún no está lista)
    │   └── rutasExpressService.js # Cliente unificado (auto / api / mock)
    └── views/
        ├── cuentaView.js       # Perfil y Diagnóstico/Configuración de BD
        ├── dashboardView.js    # Bento Grid + Próximas Salidas + Reservas
        ├── flotaView.js        # CRUD Autobuses + Cabina 2+2 por modelo
        ├── pagosView.js        # Conciliación de pagos
        ├── reservasView.js     # Boletos, Factura, Servicios Extra, Cancelaciones
        ├── rutasViajesView.js  # Rutas, Viajes + Mapa de Asientos en vivo
        └── usuariosView.js     # Pasajeros y Usuarios por rol (sin 2FA)
```

---

## 2. Cómo funciona la conexión automática a la Base de Datos

`rutasExpressService.js` inicia por defecto en modo **`auto`**:
1. Consulta `GET ./api/api.php?resource=health`.
2. `admin/api/api.php` se conecta usando `../../config/puente.php` (`rutas_express_bdd`) y verifica que las **19 tablas del Modelo Entidad-Relación** existan en MySQL (resolviendo automáticamente mayúsculas/minúsculas).
3. **Si la base de datos ya está importada:** el panel opera automáticamente en vivo contra MySQL (`MySQL En Vivo · rutas_express_bdd`).
4. **Si la base de datos aún no está importada o estás usando un servidor sin PHP:** cambia a modo preview local (`mockDatabase.js`) sin errores.

---

## 3. Pasos finales tras hacer `git pull` con los nuevos archivos

1. **Importar el esquema SQL** en `rutas_express_bdd` (las 19 tablas del E-R).
2. **Activar sesión obligatoria de Administrador** (sin 2FA):
   - En `admin/api/api.php`, cambia `'require_admin_session' => false` a `true`.
   - En `admin/index.php`, cambia `requireAdminAccess(false, false);` a `requireAdminAccess(true, false);`.
3. **Redirección en `login.php` (solo después del `git pull`):**
   ```php
   header('Location: ' . ((int)$user['id_rol'] === 2 ? 'admin/' : 'index.php'));
   ```

---

## 4. Recursos disponibles en `admin/api/api.php?resource=...`

| Resource | Métodos | Tablas E-R conectadas |
| :--- | :--- | :--- |
| `health` | `GET` | Verificación PDO (`config/puente.php`) y `SHOW TABLES` |
| `dashboard` | `GET` | `RESERVAS`, `VIAJES`, `RUTAS`, `AUTOBUSES`, `MODELOS_AUTOBUSES`, `EQUIPAJES`, `RESERVA_SERVICIOS`, `CANCELACIONES` |
| `rutas_viajes` / `ruta` / `viaje` | `GET` / `POST` | `RUTAS`, `VIAJES`, `AUTOBUSES`, `MODELOS_AUTOBUSES`, `PROPIETARIOS_BUSES` |
| `mapa_asientos` | `GET` | `VIAJES`, `ASIENTOS`, `CLASES_ASIENTOS`, `RESERVAS`, `PASAJERO`, `EQUIPAJES` |
| `reservas` | `GET` / `PATCH` | `RESERVAS`, `PASAJERO`, `TIPOS_DE_DOCUMENTOS`, `ASIENTOS`, `CLASES_ASIENTOS`, `EQUIPAJES`, `SERVICIO`, `RESERVA_SERVICIOS`, `CANCELACIONES`, `PAGOS` |
| `flota` / `autobus` | `GET` / `POST` / `PUT` / `DELETE` | `AUTOBUSES`, `MODELOS_AUTOBUSES`, `PROPIETARIOS_BUSES`, `ASIENTOS`, `CLASES_ASIENTOS` |
| `pagos` | `GET` / `PATCH` | `PAGOS`, `METODOS_PAGO`, `TIPOS_METODOS_PAGO`, `USUARIOS`, `RESERVAS` |
| `usuarios` | `GET` / `PUT` | `USUARIOS`, `ROLES`, `PASAJERO`, `TIPOS_DE_DOCUMENTOS` |
| `perfil` | `GET` | `USUARIOS` (`id_rol = 2`) |
| `notificaciones` | `GET` | `PAGOS`, `VIAJES`, `RESERVAS` |
