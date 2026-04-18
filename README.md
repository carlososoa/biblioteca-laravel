# Sistema de Gestión de Biblioteca

## Descripción

Proyecto universitario desarrollado como parte de la carrera de **Ingeniería de Desarrollo de Software**. Sistema web para la gestión integral de una biblioteca, permitiendo administrar libros, autores, editoriales, categorías, miembros, préstamos, copias y multas.

## Stack Tecnológico

| Componente | Tecnología |
|------------|-------------|
| Backend | Laravel 12 |
| Frontend | Vue 3 + Inertia.js |
| Estilos | Tailwind CSS |
| Base de datos | MySQL (Docker) |
| Servidor | Docker Compose |
| PHP | 8.2 |

## Características

- **Gestión de Libros**: CRUD completo de libros con información de autores, categorías y editoriales
- **Gestión de Miembros**: Registro y administración de miembros de la biblioteca
- **Sistema de Préstamos**: Préstamo y devolución de ejemplares con control de fechas
- **Gestión de Copias**: Administración de ejemplares físicos por libro
- **Sistema de Multas**: Control automático de multas por retrasos
- **Dashboard**: Panel de control con estadísticas y métricas

## Modelos del Sistema

- Books (Libros)
- Authors (Autores)
- Publishers (Editoriales)
- Categories (Categorías)
- Members (Miembros)
- Copies (Ejemplares)
- Loans (Préstamos)
- Fines (Multas)

## Requisitos Previos

- PHP 8.2+
- Composer
- Node.js 18+
- Docker y Docker Compose

## Instalación

```bash
# Instalar dependencias PHP
composer install

# Copiar archivo de configuración
cp .env.example .env

# Generar clave de aplicación
php artisan key:generate

# Ejecutar migraciones
php artisan migrate

# Instalar dependencias frontend
npm install

# Compilar assets
npm run dev
```

## Ejecución con Docker

```bash
docker compose up -d
```

## Licencia

MIT