# Ejecutar el bot con Docker

Este proyecto incluye todos los servicios necesarios para desarrollo: Laravel, SQLite, el worker de colas y ngrok. Al clonar no hace falta instalar PHP, Composer, Node, Twilio CLI o ngrok en el sistema anfitrion.

## Requisitos

- Docker Desktop, con el comando `docker compose` disponible
- Una cuenta de Twilio con WhatsApp Sandbox o un remitente de WhatsApp aprobado
- Una cuenta gratuita de ngrok

## Instalacion

```sh
git clone <URL_DEL_REPOSITORIO>
cd whatsapp-bot
cp .env.example .env
```

Completa en `.env` tus valores privados:

```dotenv
NGROK_AUTHTOKEN=tu_token_de_ngrok
TWILIO_ACCOUNT_SID=ACxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx
TWILIO_AUTH_TOKEN=tu_token_de_twilio
TWILIO_WHATSAPP_FROM="whatsapp:+14155238886"
```

El token de ngrok se obtiene en `https://dashboard.ngrok.com/get-started/your-authtoken`. Las credenciales de Twilio estan en **Account Info**; para el Sandbox, usa el numero de WhatsApp que muestra Twilio como `TWILIO_WHATSAPP_FROM`.

Inicia el entorno:

```sh
make up
```

El primer inicio instala dependencias PHP dentro del volumen Docker, crea `database/database.sqlite`, genera `APP_KEY` y ejecuta las migraciones. La aplicacion se expone en `http://localhost:8000` y el inspector de ngrok en `http://localhost:4040`.

## Webhook de Twilio

Consulta la URL publica de ngrok:

```sh
make tunnel-url
```

Busca `public_url` en el JSON, por ejemplo `https://abc123.ngrok-free.app`. En Twilio abre el WhatsApp Sandbox o el remitente configurado y establece **When a message comes in** con metodo `POST` en:

```text
https://abc123.ngrok-free.app/whatsapp/webhook
```

Guarda la configuracion y envia un mensaje de WhatsApp al numero de Twilio. Los dominios gratuitos de ngrok pueden cambiar al reiniciar el contenedor; cuando ocurra, actualiza esa URL en Twilio.

## Comandos disponibles

```sh
make up                 # Construye e inicia aplicacion, cola y ngrok
make down               # Detiene los contenedores
make restart            # Reconstruye y reinicia el entorno
make logs               # Sigue los logs de todos los servicios
make status             # Muestra el estado de los servicios
make shell              # Abre una consola dentro de Laravel
make artisan cmd="route:list"
make artisan cmd="migrate:fresh"
make test
make tunnel-url         # Devuelve los datos del tunel de ngrok
```

Para inspeccionar solamente el tunel y las peticiones entrantes:

```sh
docker compose logs -f ngrok
```

## Servicios

`app` ejecuta Laravel en el puerto 8000. `queue` procesa los trabajos de Laravel y comparte la base SQLite. `ngrok` expone `app:8000` hacia Internet para que Twilio pueda invocar el webhook. Las dependencias PHP se guardan en un volumen Docker para que el montaje del codigo no las reemplace.
