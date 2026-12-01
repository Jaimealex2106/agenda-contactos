# Agenda de Contactos Full Stack

Aplicación web desacoplada para administrar una agenda de contactos personal:
**Front-End en Vue 3** (Composition API, Vue Router, Pinia) publicado en GitHub Pages y
**API REST en PHP nativo + MySQL** (PDO, sentencias preparadas) publicada en un hosting PHP real.

## Integrantes y roles

| Integrante | Usuario GitHub | Rol |
|---|---|---|
| Jaime | [Jaimealex2106](https://github.com/Jaimealex2106) | Back-End: API REST PHP, base de datos y hosting |
| José | [DarkBot5674](https://github.com/DarkBot5674) | Front-End: vistas Vue 3, Pinia, Vue Router y servicios HTTP |
| Julia | [carolina180906-boop](https://github.com/carolina180906-boop) | Diseño (CSS responsivo), publicación en GitHub Pages y documentación |

## Enlaces

- Front-End (GitHub Pages): https://jaimealex2106.github.io/agenda-contactos/
- Back-End (API en AlwaysData): https://agendajaime.alwaysdata.net/api

## Estructura del monorepo

```
/
├── frontend/   Vue 3 + Vite (config de la API en public/config.json)
├── backend/    API REST PHP (backend/api) + script database.sql
└── .github/workflows/deploy-frontend.yml   Compila y publica el front en gh-pages
```

## Back-End

1. Crear la base de datos MySQL en el hosting y ejecutar `backend/database.sql`
   (crea las tablas `usuarios` y `contactos` y el usuario de prueba `admin / 123456`).
2. Copiar `backend/api/config/credenciales.example.php` como `credenciales.php` y poner los datos reales.
3. Subir la carpeta `backend/api` a la raíz pública del hosting (por ejemplo `~/www/api`).
4. Verificar que `uploads/usuarios` y `uploads/contactos` tengan permiso de escritura.

| Método | Endpoint | Envío | Descripción |
|---|---|---|---|
| POST | /api/auth/login.php | JSON | Inicia sesión y devuelve token |
| POST | /api/auth/registrar.php | FormData | Registra usuario (foto opcional) |
| GET | /api/auth/perfil.php | Bearer | Datos del usuario autenticado |
| POST | /api/auth/editar.php | FormData + Bearer | Actualiza usuario |
| POST | /api/auth/logout.php | Bearer | Invalida el token |
| GET | /api/contactos/listar.php | Bearer | Lista contactos propios |
| GET | /api/contactos/detalle.php?id= | Bearer | Detalle de un contacto propio |
| POST | /api/contactos/crear.php | FormData + Bearer | Crea contacto (foto obligatoria) |
| POST | /api/contactos/actualizar.php | FormData + Bearer | Actualiza contacto |
| POST | /api/contactos/eliminar.php | JSON + Bearer | Elimina contacto |

Seguridad: contraseñas con `password_hash`, token `bin2hex(random_bytes(32))` con expiración de 8 h,
todas las consultas con `prepare()/execute()`, filtrado por `usuario_id`, entradas sanitizadas con
`strip_tags` + `htmlspecialchars`, errores SQL ocultos (se registran con `error_log`), validación de
imágenes por extensión y tipo MIME real (JPG, PNG, WEBP, máx. 2 MB) y bloqueo de ejecución de scripts en `uploads/`.

## Front-End

```bash
cd frontend
npm install
npm run dev      # desarrollo
npm run build    # genera dist/
```

La URL del API **no está en el código**: se lee en tiempo de ejecución desde `./config.json`:

```json
{ "API_URL": "https://agendajaime.alwaysdata.net/api" }
```

### Publicación en GitHub Pages

Cada `push` a `main` que modifique `frontend/` ejecuta el workflow que compila y publica `dist/` en la
rama `gh-pages`. En **Settings → Pages** elegir *Deploy from a branch* → `gh-pages` / `(root)`.

**Prueba de interoperabilidad:** editar `config.json` directamente en la rama `gh-pages`
(cambiando solo `API_URL`) y recargar el navegador. No se recompila nada.
