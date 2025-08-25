# VideoClub

## Ver app desplegada

https://videoclub.ct.ws

## Configuración del Entorno

### Requisitos Previos
- PHP 7.4 o superior
- Composer
- MySQL/MariaDB
- Node.js (opcional, si usas assets)

### Instalación

1. Clona el repositorio:
```bash
git clone [URL_DEL_REPOSITORIO]
cd videoclub
```

2. Instala las dependencias PHP:
```bash
composer install
```

3. Configura las variables de entorno:
```bash
cp .env.example .env
```

4. Edita el archivo `.env` con tus credenciales:
- Configura los datos de tu base de datos local
- Añade tu STRIPE_SECRET_KEY
- Añade tu TMDB_API_KEY

5. Crea la base de datos y ejecuta las migraciones:
```bash
mysql -u root -p
CREATE DATABASE videoclub;
exit
php migrations.php
```


