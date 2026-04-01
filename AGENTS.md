# PlantillaERP Agents Guide

## Objetivo
Este repositorio se mantiene como una base enterprise para un ERP modular con Symfony. Cualquier agente o task futura debe proteger la arquitectura y evitar atajos que degraden el proyecto.

## Reglas de trabajo
- Mantener la separacion por capas: `Domain`, `Application`, `Infrastructure`.
- No mover logica de negocio a controllers, forms o templates.
- No introducir frontend frameworks modernos.
- No simplificar el dominio mezclando `User` con `Employee`.
- Respetar `Shared` como capa pequena y transversal; no usarla como cajon desastre.
- Priorizar nombres explicitos, codigo legible y documentacion orientada a juniors.
- No tocar modulos fuera del alcance pedido en cada task.

## Criterios de arquitectura
- `Core` contiene capacidades base del sistema.
- `Modules` contiene dominios funcionales del ERP.
- `Shared` contiene piezas reutilizables reales.
- Repositorios como contratos en dominio e implementaciones Doctrine en infraestructura.
- Voters para permisos, no condicionales dispersos en controllers o Twig.

## Reglas de calidad
- Evitar magia innecesaria.
- Mantener tests alineados con la capa modificada.
- Si una decision tecnica abre varias opciones relevantes, dejarla documentada.
