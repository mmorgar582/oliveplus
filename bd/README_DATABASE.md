# Documentación de la Base de Datos - Olive Plus

## Visión general

Olive Plus utiliza una base de datos MySQL/MariaDB para almacenar usuarios, análisis de suelo, consultas, noticias, suscripciones y productos recomendados. El esquema actual está diseñado para mantener la integridad relacional con claves foráneas y datos normalizados.

## Tablas principales

### `usuarios`
- `id`: clave primaria autoincremental.
- `nombre`: nombre completo del usuario.
- `email`: correo electrónico único.
- `password`: contraseña hasheada con `bcrypt`.
- `rol`: enum con valores `registrado`, `plus`, `experto`, `admin`.
- `suscripcion_activa`: booleano que indica si la suscripción está activa.
- `fecha_registro`: fecha y hora de creación.

Esta tabla es la base del sistema. Define cuentas y roles del sitio.

### `analisis`
- `id`: clave primaria.
- `id_usuario`: referencia al usuario propietario del análisis.
- `ph`: valor decimal del pH del suelo.
- `nitrogeno`: enum `bajo`, `medio`, `alto`.
- `fosforo`: enum `bajo`, `medio`, `alto`.
- `potasio`: enum `bajo`, `medio`, `alto`.
- `materia_organica`: enum `baja`, `media`, `alta`.
- `humedad`: enum `seca`, `adecuada`, `humeda`.
- `textura`: enum `arenoso`, `arcilloso`, `franco`.
- `tipo`: enum `arcilloso`, `arenoso`, `calizo`, `indeterminado`.
- `fecha`: marca temporal del análisis.

Registra los datos técnicos de cada análisis de suelo asociados a un usuario.

### `consultas`
- `id`: clave primaria.
- `id_usuario`: referencia al usuario que crea la consulta.
- `pregunta`: texto de la consulta.
- `respuesta`: texto de la respuesta; puede ser `NULL` si aún no está respondida.
- `id_experto`: referencia al experto que responde.
- `estado`: enum `pendiente`, `respondida`.
- `fecha`: marca temporal del registro.

Gestiona las preguntas realizadas por los usuarios y su seguimiento.

### `noticias`
- `id`: clave primaria.
- `titulo`: título del artículo.
- `contenido`: texto completo de la noticia.
- `fecha`: fecha de publicación.
- `imagen`: ruta relativa a la imagen asociada.
- `enlace`: URL externa opcional.

Almacena contenido editorial para la sección de noticias.

### `suscripciones`
- `id`: clave primaria.
- `id_usuario`: referencia al usuario suscrito.
- `fecha_inicio`: inicio del plan.
- `fecha_fin`: fin estimado de la suscripción.
- `activa`: booleano que indica si la suscripción está activa.
- `direccion`: dirección de envío o contacto.
- `provincia`: provincia del usuario.
- `codigo_postal`: código postal.
- `telefono`: teléfono de contacto.

Controla planes de suscripción y datos asociados.

### `productos_recomendados`
- `id`: clave primaria.
- `nombre`: nombre del producto.
- `descripcion`: descripción del producto.
- `imagen`: ruta relativa a la imagen del producto.
- `enlace_externo`: URL externa opcional.
- `categoria`: enum `arcilloso`, `arenoso`, `calizo`.
- `marca`: marca del producto.
- `fecha`: fecha de registro.

Contiene los productos que se muestran en el módulo de recomendaciones.

## Relaciones entre tablas

- `usuarios.id` → `analisis.id_usuario`
- `usuarios.id` → `consultas.id_usuario`
- `usuarios.id` → `consultas.id_experto`
- `usuarios.id` → `suscripciones.id_usuario`

Estas relaciones aseguran que los datos de análisis, consultas y suscripciones siempre pertenezcan a usuarios válidos.

## Roles del sistema

1. `registrado`
   - Usuario básico con acceso al sitio y registro.
2. `plus`
   - Usuario suscrito con acceso premium.
3. `experto`
   - Profesional habilitado para responder consultas.
4. `admin`
   - Usuario con control administrativo.

## Flujo de funcionamiento actual

1. Un usuario se registra en `usuarios`.
2. Si compra una suscripción, se crea un registro en `suscripciones`.
3. Los análisis de suelo se guardan en `analisis`.
4. Las consultas se almacenan en `consultas` y pueden ser respondidas por un experto.
5. Las noticias aparecen desde la tabla `noticias`.
6. Los productos recomendados se leen desde `productos_recomendados`.

## Propósito de cada tabla

- `usuarios`: gestión de cuentas y roles.
- `analisis`: almacenamiento de resultados de suelo.
- `consultas`: preguntas y respuestas entre usuarios y expertos.
- `noticias`: contenido informativo.
- `suscripciones`: control de acceso premium.
- `productos_recomendados`: catálogo de recomendaciones.

## Observaciones

- El esquema actual NO incluye tablas como `cooperativas`, `kits`, `analisis_recomendaciones` o `recomendaciones`.
- El endpoint de productos recomendados utiliza la tabla `productos_recomendados`.
- El archivo `bd/oliveplus.sql` contiene la definición completa y al menos un usuario de ejemplo.

## Importar la base de datos

1. Abrir MySQL/MariaDB.
2. Crear la base de datos:
   ```sql
   CREATE DATABASE oliveplus CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
   ```
3. Seleccionar la base de datos:
   ```sql
   USE oliveplus;
   ```
4. Importar el SQL:
   ```bash
   mysql -u root -p oliveplus < bd/oliveplus.sql
   ```

## Recomendaciones para futuros desarrolladores

- Mantener índices en las columnas de relación (`id_usuario`, `id_experto`).
- Conservar las claves foráneas para mantener integridad de datos.
- Añadir auditoría si se ampliará la administración.
- Extender el esquema sólo cuando haya una necesidad funcional clara.
