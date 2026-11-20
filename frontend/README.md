# Segundo avance: Frontend de la aplicación

En esta etapa se desarrolló la estructura visual del sistema utilizando HTML5, CSS3 con diseño responsivo y JavaScript.

El objetivo es mostrar la navegación entre módulos, los formularios de captura alineados con las tablas de `base_datos.sql` y las vistas de los reportes principales antes de conectar PHP 8 y MariaDB.

## Secciones incluidas

- **Acceso (`login.html`):** selección demostrativa de perfil Administrador o Consulta, guardada temporalmente en `sessionStorage`.
- **Resumen (`index.html`):** panel principal con indicadores generales y accesos directos.
- **Equipos (`equipos.html`):** registro y listado del inventario individual con estados y condiciones.
- **Solicitantes (`solicitantes.html`):** registro y directorio del personal que solicita equipo.
- **Préstamos (`prestamos.html`):** formulario de entrega y tabla de préstamos activos.
- **Devoluciones (`devoluciones.html`):** recepción de equipos y actualización de condición.
- **Consultas (`consultas.html`):** cinco reportes visuales e historial filtrable.

## Estructura de archivos

```text
frontend/
├── index.html
├── login.html
├── equipos.html
├── solicitantes.html
├── prestamos.html
├── devoluciones.html
├── consultas.html
├── README.md
└── assets/
    ├── css/
    │   └── styles.css
    └── js/
        └── app.js
