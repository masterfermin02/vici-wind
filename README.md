# vici-wind

Pantalla del agente de [VICIdial](https://www.vicidial.org/) con una capa visual nueva hecha con
[Tailwind CSS](https://tailwindcss.com/) v4.

- **Base:** VICIdial SVN trunk, revisión 4073 (`svn://svn.eflo.net/agc_2-X/trunk`),
  pantalla del agente versión 2.14-733c, build 261213-2305.
- **Alcance:** solo la interfaz del agente (`www/agc`). El resto del árbol es el VICIdial original,
  sin cambios.
- **Licencia:** AGPLv2, la misma de VICIdial (ver `docs/LICENSE.txt`).

El primer commit del repositorio es el VICIdial original y los siguientes son los cambios, así que
`git diff <primer-commit> HEAD -- www/agc` muestra exactamente qué se tocó.

## Qué cambia

- Botones, indicadores de estado (llamada en vivo, chat), volumen y MUTE son CSS en lugar de imágenes GIF.
- Cabecera, pestañas, panel principal y formulario del cliente con markup limpio (sin tablas de layout).
- Cuadros de pantalla completa (disposición, códigos de pausa, callbacks, marcación manual,
  búsqueda de leads, avisos), alerta del agente, hotkeys, llamadas en cola, vista de agentes y
  calendario de callbacks con estilo nuevo.
- Pantallas de login, incluidas las de error y las de doble factor (2FA).
- Estilo ligero en los iframes de campos personalizados, correo, chat interno y chat de cliente.
- Sin etiquetas `<font>` en `vicidial.php` ni en `vdc_script_display.php`.
- Los tres avisos de "no puedes salir" usan el cuadro de alerta de la pantalla en vez de `alert()`.

Incluye además un arreglo de un fallo del original: desde la revisión 4061,
`vdc_email_display.php` devolvía una página vacía cuando había un correo que mostrar (la página
quedó dentro de la rama "sin correo"). Aquí se muestra de nuevo. Como efecto, cuando no hay
correo para ese lead la página responde vacía en lugar de un formulario vacío.

No cambia la lógica: los `id`, `name`, funciones JavaScript y llamadas al servidor son los mismos.
La pantalla sigue usando sus capas con posición absoluta calculadas en PHP.

## Instalación en un servidor VICIdial

Requiere un VICIdial en la misma versión base (trunk r4073 / agente 2.14-733c). En otra versión,
`vicidial.php` puede no coincidir con `vdc_db_query.php` y el resto del servidor.

1. Haz respaldo de la carpeta del agente del servidor (normalmente `/srv/www/htdocs/agc` o
   `/var/www/html/agc`).
2. Copia estos archivos de `www/agc/` a esa carpeta:

   | Archivo | Tipo |
   | --- | --- |
   | `vicidial.php` | modificado |
   | `vdc_chat_display.php` | modificado |
   | `vdc_form_display.php` | modificado |
   | `agc_agent_manager_chat_interface.php` | modificado |
   | `vdc_email_display.php` | modificado |
   | `vdc_script_display.php` | modificado |
   | `agc_ui.php` | **nuevo, obligatorio** |
   | `css/tailwind.css` | **nuevo, obligatorio** |

   `agc_ui.php` lo cargan `vicidial.php` y `vdc_chat_display.php`; si falta, ambos fallan.
3. Entra a la pantalla del agente como siempre (`/agc/vicidial.php`). El enlace al CSS lleva la
   fecha del archivo, así que el navegador toma la versión nueva sin limpiar caché.

No hace falta Node en el servidor: `css/tailwind.css` ya viene compilado.

Para volver atrás, restaura el respaldo del paso 1.

## Desarrollo

Requiere Node.js 18 o superior.

```sh
npm install
npm run build:css   # compila www/agc/css/tailwind.src.css -> www/agc/css/tailwind.css
npm run watch:css   # recompila al guardar
```

Edita `www/agc/css/tailwind.src.css`, nunca `tailwind.css` (se genera).

### Convenciones

- **Prefijo `tw:`** en todas las utilidades de Tailwind (`tw:flex`, `tw:hover:underline`), para no
  chocar con las clases del CSS original.
- **Sin Preflight:** no se carga el reset de Tailwind, porque rompería el markup heredado.
- **Componentes `agc-*`** (`agc-btn`, `agc-modal`, `agc-input`, `agc-cal`, `agc-login`...) definidos
  en `tailwind.src.css` dentro de `@layer components`.
- `css/style.css` y `css/custom.css` del original no están en capas, así que ganan sobre las reglas
  de Tailwind salvo que se use `!` (por ejemplo `tw:bg-white!`).
- Tailwind solo busca clases en los archivos listados con `@source` al inicio de
  `tailwind.src.css`. Si usas utilidades `tw:` en otro archivo PHP, agrégalo ahí.
- Las capas de la pantalla se posicionan en píxeles: un botón o campo nuevo debe conservar el
  tamaño del elemento que reemplaza.

### Ayudantes

- `agc_btn($gif, $alt)` en `www/agc/agc_ui.php`: devuelve el HTML de un botón. Recibe el nombre del
  GIF que reemplaza (`vdc_LB_dialnextnumber.gif`, `vdc_XB_blindtransfer.gif`...) y de ahí saca
  texto, color y tamaño. Solo usa comillas simples, así que se puede insertar dentro de cadenas
  JavaScript. Para agregar o cambiar un botón, edita el arreglo `$buttons`.
- `agc_state(nombre, estado)` en el JavaScript de `vicidial.php`: cambia los indicadores de la
  cabecera (`livecall`, `InternalChatImg`, `CustomerChatImg`).
- `agc_cust_field()` / `agc_cust_cells()` en `vicidial.php`: generan los campos del formulario del
  cliente respetando `---HIDE---`, `---READONLY---` y `---REQUIRED---`.

### Colores de fondo

Los valores por defecto se cambiaron en `vicidial.php`; si prefieres los originales, devuélvelos:

| Variable | Nuevo | Original |
| --- | --- | --- |
| `$MAIN_COLOR` | `#E2E8F0` | `#CCCCCC` |
| `$SCRIPT_COLOR` | `#F1F5F9` | `#E6E6E6` |
| `$FORM_COLOR` | `#F1F5F9` | `#EFEFEF` |

Los colores de cabecera y marco del login siguen saliendo de la configuración del sistema.

### Traducciones

Los botones eran GIFs traducidos por nombre de archivo; ahora son textos que pasan por `_QXZ()`.
Si no existe la traducción salen en inglés, y un texto largo se corta al ancho fijo del botón.
Las etiquetas de `agc_btn()` llegan a `_QXZ()` por variable, por lo que una herramienta que busque
llamadas literales `_QXZ("...")` no las encontrará: hay que agregarlas a mano.

## Probar en local sin Asterisk

Sirve para revisar la interfaz (login, marcar, colgar, disposición, pausas, transferencia); las
llamadas nunca conectan.

1. Base de datos MariaDB 10.6 (MySQL 8 no sirve: VICIdial usa `rank` y `function` como nombres de
   columna):

   ```sh
   docker run -d --name vicidial_testdb -p 127.0.0.1:33999:3306 \
     -e MARIADB_ROOT_PASSWORD=root mariadb:10.6 --sql-mode=""
   ```

   Crea la base `1234` y el usuario `cron` con clave `1234` (son los valores que usa
   `dbconnect_mysqli.php` cuando no existe `/etc/astguiclient.conf`) y carga
   `extras/MySQL_AST_CREATE_tables.sql` y `extras/first_server_install.sql`.
2. Datos mínimos: una campaña manual con `no_hopper_leads_logins='Y'`, una lista con leads, un
   teléfono y un usuario; un evento que actualice `server_updater.last_update` y `db_time` cada
   segundo (si no, aparece "time synchronization problem"); y una fila en `live_sip_channels` para
   la extensión de la conferencia del agente (si no, aparece "No one is in your session").
3. `mysqli` con host `localhost` usa socket unix, así que hace falta un reenviador de socket unix
   a `127.0.0.1:33999` y luego:

   ```sh
   php -d mysqli.default_socket=/ruta/al/db.sock -S 127.0.0.1:18770 -t www
   ```

4. Abre `http://127.0.0.1:18770/agc/vicidial.php`.
5. Antes de volver a entrar con el mismo usuario:
   `DELETE FROM vicidial_live_agents; UPDATE vicidial_conferences SET extension='';`
   (si no, aparece "session disabled").

Revisión útil después de tocar cadenas JavaScript generadas por PHP: guardar los bloques
`<script>` de la página ya logueada y pasarlos por `node --check`. Detecta comillas rotas que
`php -l` no ve.

## Estado y límites

- Probado en Firefox sobre macOS, sin Asterisk: ninguna llamada conectada, parqueo ni tripartita.
- La eliminación de las etiquetas `<font>` se comparó contra la versión anterior midiendo todos
  los textos de la pantalla (tamaño, fuente, peso, color, fondo y posición) con los cuadros
  abiertos uno por uno. El resto (calendario, login, 2FA, iframes) se revisó por función y captura.
- Sin probar: enviar una respuesta de correo, descargar un adjunto, enviar o transferir un chat.
- Sin tocar a propósito:
  - Las capas con posición absoluta calculadas en PHP. Cambiarlas es rehacer el layout.
  - El doctype XHTML 1.0 Transitional. Con `<!DOCTYPE html>` se mueven 193 elementos: la
    columna de botones baja unos 5 px, el panel principal crece 11 px y el contenido de varios
    cuadros baja hasta 31 px.
  - Los dos `alert()` de "Incoming:" que se activan con la opción de alerta de llamada entrante:
    su función es interrumpir al agente.
  - Las etiquetas `<font>` de otros archivos: `vdc_db_query.php` (respuestas de historial, cola
    y vista de agentes), `functions.php`, `chat_db_query.php` y los dos archivos de chat.
- Con hotkeys activos y comentarios en todas las pestañas, el botón HOT KEYS tapa parte del campo
  de comentarios bajo el guion. Ocurre igual, en la misma posición, en el VICIdial original.
- Comportamientos que también ocurren en el VICIdial original en el entorno de prueba: error
  `RClookID is undefined` al grabar, estado "Calling..." que queda tras disponer, y "0" en el
  botón de historial.
