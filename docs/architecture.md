# PlantillaERP Architecture

## Objetivo
Esta base fija la estructura empresarial del ERP antes de implementar casos de uso completos.

## Bloques principales
- `src/Shared`: piezas transversales reutilizables.
- `src/Core`: capacidades base del sistema.
- `src/Modules`: modulos funcionales del ERP.

## Entidades iniciales
- `Core/Company/Domain/Entity/Company`
- `Core/User/Domain/Entity/User`
- `Modules/Staff/Domain/Entity/Employee`
- `Modules/Services/Domain/Entity/Service`
- `Modules/Clients/Domain/Entity/Client`
- `Modules/Reservations/Domain/Entity/Reservation`

## Reglas ya reflejadas en el modelo
- `User` y `Employee` permanecen separados.
- `Service` usa `Money` como value object.
- `Reservation` usa `ReservationStatus` y calcula el fin desde la duracion del servicio.
- Todas las entidades de negocio iniciales son `CompanyAware`.
