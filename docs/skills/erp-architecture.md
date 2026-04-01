# ERP Architecture Skill

## Uso
Guia de referencia para futuras tasks dentro de PlantillaERP.

## Principios
- Modularidad por dominio antes que organizacion tecnica plana.
- Casos de uso en `Application`.
- Logica de negocio pura en `Domain`.
- Acoplamiento de Symfony y Doctrine solo en `Infrastructure`.
- Seguridad basada en roles y voters.

## Recordatorios clave
- `Reservation` depende de `Client`, `Service`, `Employee` y `Company`.
- No permitir solapamientos por empleado.
- `endDateTime` se calcula desde la duracion del servicio.
- Preparar auditoria ligera y timestamps desde el inicio.
