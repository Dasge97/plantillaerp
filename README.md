# PlantillaERP

PlantillaERP es una base ERP modular para negocios de servicios como peluquerias, centros de estetica, masajes o actividades similares.

No esta pensado como un SaaS multiempresa compartido. La idea es usar esta base para levantar una instancia independiente por negocio, con su propia base de datos, su propio dominio y sus propias personalizaciones.

## Que ofrece ahora

- gestion de empleados, servicios y clientes
- reservas con validaciones reales en backend
- agenda operativa con disponibilidad materializada
- bloqueos y ausencias del equipo
- configuracion basica de la empresa
- inventario sencillo con movimientos de stock
- notificaciones mock y registro de eventos
- backoffice en Symfony con Twig y formularios nativos

## En que punto esta

El proyecto ya tiene una base funcional y desplegable. El foco actual esta en convertirlo en una plantilla seria y reutilizable para negocios de servicios, no en sacar una demo rapida.

La prioridad es que cada modulo quede claro, mantenible y facil de ampliar.

## Stack

- Symfony
- Doctrine ORM
- Twig
- Symfony Forms
- Symfony Security
- PostgreSQL
- Docker Compose

## Arquitectura

La aplicacion se organiza en tres capas principales:

- `src/Core`: piezas base del sistema, como empresa, usuarios y seguridad
- `src/Modules`: modulos funcionales del ERP
- `src/Shared`: piezas reutilizables y transversales

Cada modulo sigue una separacion clara entre `Domain`, `Application` e `Infrastructure`.

## Modulos actuales

- `Staff`: empleados, horarios base y bloqueos
- `Services`: catalogo de servicios y asignacion por empleado
- `Clients`: ficha de cliente y notas basicas
- `Reservations`: reservas, estados, agenda y busqueda por codigo
- `Scheduling`: bloques materializados de agenda y disponibilidad
- `Inventory`: productos, stock y movimientos
- `Notifications`: ajustes y registro de notificaciones mock

## Como arrancarlo en local

1. Copia las variables de ejemplo y completa lo necesario.
2. Levanta la aplicacion con Docker Compose.
3. Ejecuta migraciones.
4. Crea el usuario administrador inicial.

Ejemplo orientativo:

```bash
cp .env.example .env
docker compose -f docker-compose.production.yml up -d --build
docker compose -f docker-compose.production.yml exec app php bin/console doctrine:migrations:migrate --no-interaction
docker compose -f docker-compose.production.yml exec app php bin/console app:user:bootstrap-admin
```

## Filosofia del proyecto

- codigo explicito antes que magia
- logica de negocio en dominio y aplicacion
- controladores finos
- interfaz simple, clara y operativa
- base comun reutilizable para nuevas instancias

## Hacia donde va

Las siguientes capas a reforzar son:

- operativa diaria de agenda y reservas
- contexto completo de cliente
- capa comercial ligera
- configuracion por instancia
- reutilizacion avanzada para nuevas implantaciones

## Documentacion interna

- `spec.md`: vision y alcance del proyecto
- `docs/architecture.md`: decisiones de estructura
- `docs/skills/`: guias de trabajo para mantener coherencia tecnica

## Licencia

Pendiente de definir.
