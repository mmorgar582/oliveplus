# Documentación del proyecto Olive Plus

Última actualización: 23 de mayo de 2026

---

## 1. Descripción general del proyecto

Olive Plus es una aplicación web construida con HTML, CSS, JavaScript y PHP. El proyecto combina páginas públicas estáticas bajo `paginas/` con un backend PHP alojado en `servidor/` que gestiona usuarios, sesiones, suscripciones y endpoints API.

- **Objetivo de la plataforma**
  Mostrar los servicios de una plataforma para agricultores de olivo y ofrecer un flujo de registro, login y suscripción premium. Incluye tanto contenido informativo como funcionalidades básicas de interacción con el backend.

- **Público objetivo**
  Agricultores, expertos agrícolas, administradores y profesionales interesados en análisis de suelo, asesoramiento y gestión de suscripciones.

- **Funcionalidades principales actuales**
  - Páginas públicas: `paginas/index.html`, `paginas/servicios.html`, `paginas/noticias.html`, `paginas/contacto.html`, `paginas/sobreNosotros.html`.
  - Formularios de acceso: `paginas/login.html` y `paginas/registro.html`.
  - Modal de suscripción en el frontend con validación y envío de datos a `servidor/api/suscripciones/crear-suscripciones.php`.
  - Gestión de roles: `registrado`, `plus`, `experto`, `admin`.
  - Autenticación y sesiones con `servidor/api/usuarios/session.php`.
  - Paneles privados: `servidor/admin/` para administración y `servidor/experto/` para expertos.
  - Gráfico Chart.js en la home que consume `servidor/api/diagramas.php`.
  - Manejo de archivos subidos en `uploads/noticias/` y `uploads/productos/`.

---

## 2. Tecnologías utilizadas

- **HTML5**: páginas y estructuras semánticas.
- **CSS3**: estilos personalizados en `assets/css/global.css`, `assets/css/index.css`, `assets/css/auth.css`.
- **Bootstrap 5**: grid y componentes, cargado desde CDN en las páginas.
- **JavaScript (vanilla)**: lógica de cliente en `assets/js/`, validación, fetch y control de UI.
- **PHP 8.x**: backend en `servidor/api/`, `servidor/admin/` y `servidor/experto/`.
- **MySQL/MariaDB**: esquema definido en `bd/oliveplus.sql`.
- **Chart.js**: gráfica de tipo doughnut para estadísticas.

---

## 3. Estructura del proyecto

```
oliveplus/
├─ bd/
│  ├─ oliveplus.sql
│  └─ README_DATABASE.md
├─ paginas/
│  ├─ index.html
│  ├─ login.html
│  ├─ registro.html
│  ├─ servicios.html
│  ├─ noticias.html
│  ├─ contacto.html
│  ├─ sobreNosotros.html
│  └─ _footer.html
├─ servidor/
│  ├─ admin/
│  │  ├─ auth.php
│  │  ├─ dashboard.php
│  │  ├─ login.php
│  │  ├─ noticias.php
│  │  ├─ productos.php
│  │  ├─ suscripciones.php
│  │  ├─ usuarios.php
│  │  └─ ...
│  ├─ api/
│  │  ├─ conexion.php
│  │  ├─ diagramas.php
│  │  ├─ noticias.php
│  │  ├─ productos_recomendados.php
│  │  ├─ usuarios/
│  │  ├─ suscripciones/
│  │  ├─ consultas/
│  │  └─ ...
│  ├─ experto/
│  │  ├─ dashboard.php
│  │  ├─ auth.php
│  │  ├─ logout.php
│  │  └─ ...
│  ├─ uploads/
│  └─ logout.php
├─ assets/
│  ├─ css/
│  ├─ js/
│  ├─ ...
├─ src/
│  ├─ logo/
│  └─ secciones/
├─ uploads/
│  ├─ noticias/
│  └─ productos/
└─ DOCUMENTACION_PROYECTO.md
```

### Archivos clave
- `paginas/index.html`: página principal con contenido, secciones informativas y gráfico.
- `assets/js/main.js`: fetch del backend y renderizado del gráfico Chart.js.
- `assets/js/navbar.js`: control de la navegación y botones de sesión.
- `assets/js/suscripcion.js`: renderiza el modal de suscripción y valida el formulario.
- `assets/css/index.css`: estilos generales de la web.
- `assets/css/auth.css`: estilos de login/registro.
- `servidor/api/`: API PHP que responde con JSON y gestiona operaciones de usuarios, suscripciones y consultas.
- `servidor/admin/`: panel administrativo para noticias, productos, suscripciones y usuarios.
- `servidor/experto/`: panel de experto para gestionar consultas y renovaciones.

---

## 4. Funcionamiento del frontend

### Hero carousel
- Implementado con Bootstrap 5 (carrusel con `carousel-fade`).
- Contenido: imágenes de `src/slide/` con overlay para mejorar legibilidad.
- Comportamiento: autoplay con intervalo (`data-bs-interval="5000"`), controles y indicadores.

### Navbar
- Navbar responsive de Bootstrap con logotipo en `src/logo/logoOlivePlus.png`.
- Botones de `Login` y `Registro` enlazados a `login.html` y `registro.html`.
- `assets/js/navbar.js` contiene el JS de comportamiento del navbar (menú mobile, actualización de botones según sesión y cierre de desplegables).

### Sección “¿Qué es Olive Plus?”
- Presenta la descripción de la plataforma, iconos SVG y un grid de funcionalidades.
- Estética: fondo beige claro (`#f7f2e7`) y paleta de colores oliva/marrón suave.
- Mantiene tipografías y espaciado adaptados a la identidad visual.

### Secciones de servicio y premium
- Incluyen información de servicios, características y llamados a la acción.
- Botones estilizados (`.btn-primary-carousel`, `.btn-secondary-carousel`) con formas suaves y transiciones.
- La sección de productos recomendados se carga desde `servidor/api/productos_recomendados.php`.

### Suscripciones
- El modal de suscripción aparece al hacer clic en botones de la página de servicios.
- `assets/js/suscripcion.js` monta el formulario, valida campos, muestra alertas y envía los datos a `servidor/api/suscripciones/crear-suscripciones.php`.
- Los usuarios `registrado` pasan a `plus` cuando se suscriben. Los roles `admin` y `experto` pueden activar una suscripción sin perder su rol.

### Footer
- Incluye contacto por email, teléfono y ubicación.
- El icono de teléfono ha sido actualizado con un SVG distinto para diferenciarlo.
- Contiene enlaces a redes sociales y copyright.

### Responsive y animaciones
- Breakpoints definidos en `assets/css/index.css`.
- Se adapta a dispositivos móviles, tablets y desktop.
- Se usan transiciones suaves en botones, cards e iconos.

---

## 5. Funcionamiento del gráfico Chart.js

### Flujo general
1. `paginas/index.html` incluye Chart.js desde CDN:

```html
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
```

2. En `assets/js/main.js` se espera el evento `DOMContentLoaded` y se busca el `canvas` con id `olivePlusRadialChart`. Si existe, se realiza un `fetch('../servidor/api/diagramas.php')`.

3. `servidor/api/diagramas.php` responde JSON con dos claves: `subscribers` y `registered`.

4. Con los datos obtenidos se crea un gráfico de tipo `doughnut` (radial) con una configuración que incluye:
   - `cutout` para el hueco central
   - `backgroundColor` con la paleta Olive Plus
   - animación inicial (`duration` y `easing`) y tooltips personalizados
   - un plugin local para dibujar texto central en el `canvas`

### Ejemplo simplificado del `fetch` y creación del gráfico

```js
fetch('../servidor/api/diagramas.php')
  .then(res => res.ok ? res.json() : Promise.reject())
  .then(data => {
    const { subscribers, registered } = data;
    const ctx = document.getElementById('olivePlusRadialChart').getContext('2d');
    new Chart(ctx, {
      type: 'doughnut',
      data: {
        labels: ['Usuarios suscritos', 'Registrados gratuitos'],
        datasets: [{ data: [subscribers, registered], backgroundColor: ['#5d7a2b', '#bba672'] }]
      },
      options: { responsive: true, cutout: '72%', animation: { duration: 1200 } }
    });
  })
  .catch(err => console.error(err));
```

### Nota importante
- Los datos de `servidor/api/diagramas.php` son estáticos en el estado actual. Para métricas reales hay que conectar el endpoint a la base de datos.

---

## 6. Sistema responsive

El diseño usa breakpoints en CSS para adaptar la UI:

- **Desktop (>= 1200px)**: layout de múltiples columnas.
- **Tablet (~768px - 1199px)**: reducción de paddings y ajuste de tamaños.
- **Móvil (<= 767px)**: stack vertical y contenido reordenado para legibilidad.

Las reglas relevantes están en `assets/css/index.css` con media queries en 1200px, 992px, 768px y 576px.

---

## 7. Estilo visual y diseño

- **Estética**: paleta inspirada en oliva y tonos tierra.
- **Colores clave**: `#5d7a2b`, `#f7f2e7`, `#bba672`, `#253028`, `#3d4a3a`.
- **Botones**: estilos redondeados y transiciones suaves.
- **Sombras**: suaves y consistentes con la identidad del sitio.

---

## 8. Posibles mejoras futuras

- Autenticación real y control de sesiones.
- Persistencia completa en MySQL para usuarios, consultas y estadísticas.
- Endpoint REST con datos reales en lugar de respuestas estáticas.
- Integración de pago real para suscripciones.
- Dashboard privado para agricultores y expertos.
- Internacionalización.

---

## 9. Cómo ejecutar el proyecto localmente

1. Copia la carpeta `oliveplus` dentro de `htdocs` de XAMPP o Laragon.
2. Arranca Apache y MySQL.
3. Visita:

```
http://localhost/oliveplus/paginas/index.html
```

4. El endpoint de gráficos está en:

```
http://localhost/oliveplus/servidor/api/diagramas.php
```

Si importas la base de datos, usa:

```bash
mysql -u root -p oliveplus < bd/oliveplus.sql
```

---

## Notas para desarrolladores

- El backend se basa en PHP y no requiere build de Node.js.
- Para pruebas de la API, abrir la consola y ejecutar:

```js
fetch('/oliveplus/servidor/api/diagramas.php')
  .then(r => r.json())
  .then(console.log)
  .catch(console.error);
```

---

Si quieres, puedo revisar también `bd/README_DATABASE.md` para alinearlo con los campos exactos y los endpoints actuales.
