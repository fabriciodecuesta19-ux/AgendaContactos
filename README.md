# Agenda de Contactos

## Descripción
Aplicación web Full Stack para administrar una agenda personal de contactos. Permite registrar usuarios, iniciar sesión y gestionar sus contactos mediante una API REST.

## Tecnologías utilizadas

### Frontend
- Vue 3
- JavaScript
- Vue Router
- Pinia
- HTML y CSS
- Vite

## Entorno de desarrollo

- Laragon: entorno de desarrollo local para ejecutar Apache, PHP y MySQL.
- Visual Studio Code: editor de código.
- Postman: herramienta para probar los endpoints de la API.
- Node.js y npm: gestión de dependencias y ejecución del frontend.

### Backend
- PHP
- MySQL
- PDO
- API REST

## Estructura del proyecto

```text
AgendaContactos/
├── frontend/
├── backend/
└── README.md
```

## Funcionalidades

- Registro e inicio de sesión de usuarios.
- Autenticación mediante tokens.
- Consulta y edición del perfil.
- Registro de contactos.
- Consulta de contactos y sus detalles.
- Actualización y eliminación de contactos.
- Carga y visualización de fotografías.
- Validación de datos.
- Protección de la información de cada usuario.

## Instalación y ejecución local

1. Clonar el repositorio.
2. Colocar el proyecto en el directorio de Laragon.
3. Crear la base de datos MySQL.
4. Configurar las credenciales de conexión a MySQL en el archivo backend/api/config/.env.
5. Configurar la dirección de la API en `frontend/public/config.json`.
6. Iniciar Apache y MySQL desde Laragon.
7. Instalar las dependencias del frontend:

```bash
cd frontend
npm install
```

8. Ejecutar el servidor de desarrollo:

```bash
npm run dev
```

## Autores
- De Cuesta Hernández Fabricio
- Monzón Perez Kevin
- Gonzalez Vazquez Esdras Ulises

## Colaboración del equipo

- Fabricio: integración y despliegue del proyecto.

- Kevin: actualización de documentación y configuración.

- Esdras: revisión de la estructura del proyecto y documentación de instalación.

## Enlaces del proyecto

- Repositorio: https://github.com/fabriciodecuesta19-ux/AgendaContactos

- Aplicación publicada: https://fabriciodecuesta19-ux.github.io/AgendaContactos/

- API REST: https://agenda-fc26.atwebpages.com/api