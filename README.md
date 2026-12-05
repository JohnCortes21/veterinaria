# DALMAPETS · Sistema de Veterinaria (PHP nativo + Bootstrap 5 + MySQL)

## Instalación (Laragon)
1. Copie la carpeta `sys_veterinaria` en `C:\laragon\www\`.
2. Inicie Apache y MySQL en Laragon.
3. Abra `http://localhost/sys_veterinaria/install.php` → crea la base `sys_veterinaria` y las tablas (opcional: datos de demostración).
4. Ingrese en `http://localhost/sys_veterinaria/` con **admin / admin123** (demo: camila, martin, recepcion · clave vet123).
5. Elimine `install.php` al terminar.

Conexión MySQL: `config/config.php` (localhost, root, sin clave, puerto 3306).

## Módulos
Dashboard · Citas · Consultas médicas · Vacunación · Desparasitación · Hospitalización · Peluquería y spa ·
Clientes · Mascotas (ficha clínica) · Punto de venta · Ventas/Tickets · Productos y servicios · Categorías · Compras · Proveedores ·
Reportes (CSV) · Usuarios y roles · Configuración de empresa (datos, logo, moneda, separadores, impuestos) ·
Copia de seguridad (crear, descargar, restaurar, resetear para empresa nueva).

Funciona sin internet: Bootstrap, iconos, Chart.js y tipografía están en `assets/vendor`.

## Inteligencia artificial (v10 · solo administrador)
- **Asistente IA** (`asistente.php`): preguntas en lenguaje natural → tabla, gráfico, resumen, SQL, CSV, favoritas e historial.
- **Chat IA** (`chat.php` + burbuja flotante en todas las pantallas).
- Activación: clave gratuita en https://aistudio.google.com/apikey → Asistente IA → «Activar». También Groq, OpenRouter u Ollama.
- Seguridad: la IA solo ve vistas `v_ia_*` (se crean solas); SQL validado, transacción READ ONLY, 8 s y 500 filas máx.; clave cifrada AES-256-GCM (`config/secret.key.php`, no se envía al navegador).
- Las vistas `v_ia_*` se regeneran automáticamente; el respaldo solo incluye tablas.
