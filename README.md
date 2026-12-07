# Actividad 1: Docker Compose avanzado

Proyecto sencillo con Docker Compose que integra tres servicios independientes comunicados mediante una red interna (`app-network`):

- **backend (`php-api`)**: API REST sencilla en PHP 8.2 + Apache conectada a MySQL mediante PDO (`http://localhost:8080`).
- **db (`mysql-db`)**: Base de datos MySQL 8.0 con persistencia en volumen (`mysql-data`) e inicialización automática (`database/init.sql`).
- **python (`python-worker`)**: Servicio auxiliar en Python 3.11 que se conecta a MySQL, inserta un registro de prueba y consulta los mensajes periódicamente.

---

## Estructura del proyecto

```text
Docker-Avanzado/
├── backend/
│   ├── Dockerfile
│   └── index.php
├── python/
│   ├── Dockerfile
│   ├── requirements.txt
│   └── app.py
├── database/
│   └── init.sql
├── docker-compose.yml
├── .env.example
├── .gitignore
└── README.md
```

---

## Requisitos previos

- [Docker Desktop](https://www.docker.com/products/docker-desktop/) o Docker Engine con el plugin **Docker Compose v2** (`docker compose`).

---

## Instalación y ejecución desde cero

1. **Clonar el repositorio:**
   ```bash
   git clone https://github.com/eduardopat09/Docker-Avanzado.git
   cd Docker-Avanzado
   ```

2. **Crear el archivo de variables de entorno `.env`:**
   ```bash
   cp .env.example .env
   ```
   *(En Windows PowerShell: `Copy-Item .env.example .env`)*
   Edita `.env` si deseas cambiar las credenciales de prueba.

3. **Construir y levantar los contenedores en segundo plano:**
   ```bash
   docker compose up -d --build
   ```

4. **Verificar que todos los servicios estén activos:**
   ```bash
   docker compose ps
   ```

---

## Comandos básicos de Docker Compose

| Comando | Descripción |
| :--- | :--- |
| `docker compose up -d` | Levanta todos los servicios en segundo plano. |
| `docker compose ps` | Muestra el estado de los contenedores del proyecto. |
| `docker compose logs` | Muestra los logs acumulados de todos los servicios. |
| `docker compose logs -f` | Sigue los logs en tiempo real (`Ctrl+C` para salir). |
| `docker compose exec backend sh` | Abre una terminal dentro del contenedor PHP (`backend`). |
| `docker compose exec python sh` | Abre una terminal dentro del contenedor Python. |
| `docker compose down` | Detiene y elimina los contenedores y la red (conserva el volumen). |
| `docker compose down -v` | Detiene todo y **elimina también el volumen** de MySQL. |

---

## Pruebas de comunicación y persistencia

1. **Comprobar que PHP se conecta a MySQL:**
   - Abrir `http://localhost:8080` en el navegador o ejecutar:
     ```bash
     curl http://localhost:8080
     ```
   - Para insertar un nuevo mensaje desde la API PHP:
     ```bash
     curl -X POST http://localhost:8080 \
       -H "Content-Type: application/json" \
       -d "{\"autor\":\"Prueba\",\"contenido\":\"Hola desde PHP hacia MySQL\"}"
     ```

2. **Comprobar que Python se conecta a MySQL:**
   ```bash
   docker compose logs python
   ```
   Debe mostrarse el registro insertado por `Python Worker` y la consulta de los últimos mensajes.

3. **Verificar resolución por nombre de servicio (`db`):**
   ```bash
   docker compose exec backend getent hosts db
   docker compose exec python getent hosts db
   ```

4. **Comprobar persistencia de datos en MySQL:**
   ```bash
   docker compose down
   docker compose up -d
   curl http://localhost:8080
   ```
   Los mensajes insertados antes de `docker compose down` deben seguir apareciendo gracias al volumen `mysql-data`.

---

## Problemas comunes resueltos en la configuración

1. **Error de conexión al iniciar (`Connection refused`):**
   `depends_on` por defecto solo espera a que el contenedor arranque, no a que MySQL esté listo para aceptar conexiones. Se resolvió añadiendo un `healthcheck` en el servicio `db` (`mysqladmin ping`) y configurando `condition: service_healthy` en `backend` y `python`, además de un mecanismo de reintentos en `python/app.py`.

2. **Extensión `pdo_mysql` faltante en PHP y uso de `localhost`:**
   La imagen `php:8.2-apache` no incluye `pdo_mysql` habilitado por defecto; se instaló con `docker-php-ext-install pdo pdo_mysql` en `backend/Dockerfile`. Además, dentro de los contenedores `localhost` apunta al propio contenedor y no a MySQL, por lo que se configuró `DB_HOST=db` para usar el DNS interno de la red `app-network`.
