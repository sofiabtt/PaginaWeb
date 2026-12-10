# Nuvia

**Sistema web de búsqueda, reserva y gestión de pasajes de avión.**

Nuvia es un sitio web desarrollado como proyecto académico para la materia Entornos Gráficos de la Universidad Tecnológica Nacional (UTN). Su objetivo es facilitar la consulta y reserva de vuelos, así como la administración de aerolíneas, vuelos y promociones.

---

## Funcionalidades

### Usuarios no registrados

- Acceso a las funcionalidades públicas del sitio.
- Consulta y búsqueda de vuelos.
- Visualización de información de los vuelos.
- Registro de una cuenta.

### Usuarios

- Registro e inicio de sesión.
- Verificación de cuenta mediante correo electrónico.
- Recuperación de contraseña.
- Consulta y búsqueda de vuelos.
- Visualización de información de los vuelos.
- Reserva de pasajes de solo ida e ida y vuelta.
- Simulación de confirmación de pago.
- Consulta del historial de reservas.
- Cancelación de reservas.
- Gestión del perfil personal.

### CEOs de aerolíneas

- Gestión de los vuelos de su aerolínea.
- Administración de precios y disponibilidad.
- Gestión de promociones.
- Consulta de reportes relacionados con su aerolínea.

### Administración

- Gestión de aerolíneas.
- Evaluación de solicitudes de registro de CEOs.
- Aprobación o rechazo de promociones.
- Gestión de novedades del sitio.
- Administración de cuentas de CEOs.
- Consulta de reportes generales.

---

## Tecnologías utilizadas

- **PHP:** desarrollo de la lógica del sitio.
- **MySQL/MariaDB:** gestión de la base de datos.
- **phpMyAdmin:** administración de la base de datos.
- **HTML y CSS:** estructura y presentación de las páginas.
- **Bootstrap:** diseño de interfaces responsivas.
- **JavaScript:** interacciones visuales del sitio.
- **Composer:** gestión de dependencias de PHP.
- **PHPMailer:** envío de correos electrónicos.
- **PHP dotenv:** gestión de variables de entorno.
- **Git y GitHub:** control de versiones.
- **Alwaysdata:** alojamiento del sitio web.

---

## Checklist de revisión

El proyecto incluye un archivo con las verificaciones realizadas sobre el sitio:

- [Checklist de revisión](readmeChequeos.md)

---

## Integrantes

Proyecto desarrollado en equipo por cuatro integrantes:

- Azurmendi Felicitas.
- Benetti Sofia.
- Maciá Julieta.
- Magliaro Violeta.

---

## Acceso al sitio

Nuvia se encuentra disponible en su versión web publicada.

**Sitio web:** [https://nuvia.alwaysdata.net](https://nuvia.alwaysdata.net)

---

## Instalación y ejecución local

### 1. Requisitos previos

Para ejecutar el proyecto localmente se requiere:

- PHP 8.2 o superior.
- Servidor web Apache.
- MySQL o MariaDB.
- Composer.
- Git.
- Extensión mysqli de PHP habilitada.

Se recomienda utilizar XAMPP, ya que incluye Apache, PHP, MariaDB y phpMyAdmin.

### 2. Clonar el repositorio

Abrir una terminal y ejecutar:

```bash
git clone https://github.com/sofiabtt/PaginaWeb.git nuvia
cd nuvia
```

El proyecto debe estar ubicado dentro del directorio público del servidor web.

En caso de utilizar XAMPP, dicho directorio se encuentra habitualmente en:

- Windows: `C:\xampp\htdocs`
- Linux: `/opt/lampp/htdocs`

La carpeta del proyecto debe llamarse `nuvia`.

En Linux también es posible crear un enlace simbólico desde el directorio público de XAMPP hacia la ubicación del proyecto:

```bash
sudo ln -s "$(pwd)" /opt/lampp/htdocs/nuvia
```

Este comando debe ejecutarse desde la raíz del proyecto y únicamente si no existe previamente una carpeta o enlace con ese nombre en `htdocs`.

### 3. Iniciar el servidor local

Iniciar los servicios de Apache y MySQL desde el panel de control de XAMPP.

En Linux, también se pueden iniciar mediante el siguiente comando:

```bash
sudo /opt/lampp/lampp start
```

### 4. Crear e importar la base de datos

Acceder a phpMyAdmin desde el navegador:

```text
http://localhost/phpmyadmin
```

Realizar los siguientes pasos:

1. Crear una base de datos denominada `nuvia`.
2. Seleccionar la base de datos creada.
3. Ingresar a la pestaña **Importar**.
4. Seleccionar el archivo `database/nuvia.sql`.
5. Ejecutar la importación.

El archivo SQL contiene la estructura de las tablas y los datos iniciales del sistema.

No es necesario ejecutar migraciones adicionales para una instalación nueva.

Como alternativa, la importación puede realizarse desde la terminal:

```bash
mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS nuvia CHARACTER SET utf8mb4;"
mysql -u root -p nuvia < database/nuvia.sql
```

En Linux, si se utiliza XAMPP y el comando `mysql` no está disponible directamente, se puede utilizar `/opt/lampp/bin/mysql`.

### 5. Instalar las dependencias

Desde la raíz del proyecto, ejecutar:

```bash
composer install
```

Este comando instala las dependencias definidas en `composer.json` y `composer.lock`.

Las principales dependencias del proyecto son:

- `phpmailer/phpmailer`: versión ^7.1.
- `vlucas/phpdotenv`: versión ^5.6.

### 6. Configurar las variables de entorno

Crear un archivo llamado `.env` en la raíz del proyecto, al mismo nivel que `index.php` y `composer.json`.

Agregar el siguiente contenido:

```env
DB_HOST=localhost
DB_PORT=3306
DB_NAME=nuvia
DB_USER=root
DB_PASS=""

GMAIL_USUARIO=correo@gmail.com
GMAIL_PASSWORD="contraseña_de_aplicacion"

APP_URL=http://localhost/nuvia
```

Los valores deben adaptarse a la configuración del entorno local.

| Variable | Descripción |
|---|---|
| DB_HOST | Dirección del servidor de base de datos. |
| DB_PORT | Puerto de conexión a la base de datos. |
| DB_NAME | Nombre de la base de datos. |
| DB_USER | Usuario de la base de datos. |
| DB_PASS | Contraseña de la base de datos. |
| GMAIL_USUARIO | Dirección de correo utilizada para realizar los envíos. |
| GMAIL_PASSWORD | Contraseña de aplicación de Google. |
| APP_URL | Dirección base del sitio web. |

El archivo `.env` no debe subirse al repositorio, ya que contiene información confidencial.

### 7. Configurar el envío de correos electrónicos

Nuvia utiliza PHPMailer para realizar el envío de correos electrónicos asociados a las funcionalidades del sistema.

Para configurar una cuenta de Gmail:

1. Acceder a la configuración de seguridad de la cuenta de Google.
2. Activar la verificación en dos pasos.
3. Generar una contraseña de aplicación, si la cuenta lo permite.
4. Configurar el correo electrónico en la variable `GMAIL_USUARIO`.
5. Configurar la contraseña de aplicación en la variable `GMAIL_PASSWORD`.

No debe utilizarse la contraseña habitual de la cuenta de Gmail.

La configuración del correo electrónico es necesaria para probar correctamente las funcionalidades que requieren el envío de mensajes, como la verificación de cuentas y la recuperación de contraseña.

### 8. Acceder al sistema

Una vez completados los pasos anteriores, acceder desde el navegador a:

```text
http://localhost/nuvia/
```

El sistema estará disponible siempre que Apache y MySQL se encuentren en ejecución y las variables de entorno estén configuradas correctamente.

---

## Usuarios de prueba

Para facilitar la evaluación de Nuvia, el sistema dispone de cuentas de prueba correspondientes a los siguientes roles:

- Usuario registrado.
- CEO de aerolínea.
- Administrador.

Las credenciales de acceso se encuentran documentadas en la sección "Puesta en Funcionamiento" del informe entregado al equipo docente.

El acceso como usuario no registrado no requiere credenciales.

---

## Seguridad

El sistema incorpora diferentes mecanismos de seguridad y validación:

- Almacenamiento de contraseñas mediante hash.
- Consultas preparadas para el acceso a la base de datos.
- Validación de datos del lado del servidor.
- Protección de formularios mediante tokens CSRF.
- Control de acceso según el rol del usuario.
- Verificación de cuentas mediante correo electrónico.
- Recuperación de contraseña mediante tokens temporales.
- Validación de cantidades de pasajeros y disponibilidad de asientos.
- Cálculo y validación de precios y descuentos del lado del servidor.
- Protección de credenciales mediante variables de entorno.

---

## Contexto académico

Proyecto desarrollado en equipo para la materia **Entornos Gráficos** de la Universidad Tecnológica Nacional (UTN).

El proyecto integra contenidos de desarrollo web, gestión de bases de datos, diseño de interfaces, seguridad informática y control de versiones.

---