# Borgasa - servicios web

Material de despliegue para la unidad de servidores web de Servicios en Red.

## Proyectos incluidos

- `web-publica`: sitio corporativo estático para `www.borgasa.test`.
- `intranet`: cuadrante interno estático para `intranet.borgasa.test`.
- `crud-reparaciones`: aplicación PHP y SQLite para `www.borgasa.test:8080`.

Los tres proyectos están preparados para desplegarse por separado bajo `/var/www/borgasa/`. La base de datos del CRUD debe almacenarse fuera del directorio publicado, en `/var/lib/borgasa/reparaciones.sqlite`.

Las instrucciones completas de instalación se desarrollan en la práctica UD3. Este repositorio contiene únicamente el código que utilizará el alumnado.

## Requisitos del CRUD

- Apache 2.4
- PHP 8.1 o posterior
- Extensión `pdo_sqlite`

Para crear la base de datos:

```bash
sudo mkdir -p /var/lib/borgasa
sudo chown www-data:www-data /var/lib/borgasa
sudo chmod 750 /var/lib/borgasa
sudo -u www-data php crud-reparaciones/scripts/crear-base-datos.php
```

La variable de entorno `BORGASA_DB_PATH` permite utilizar otra ruta durante las pruebas.

