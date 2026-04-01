PlantillaERP – Guía de despliegue (leer siempre)

Rutas clave
- Código fuente (editar aquí): /home/codehive/codehive-data/workspaces/projects/plantillaerp/repo
- Workspace de deployment (copia que se levanta): /home/codehive/codehive-app-state/deployments/plantillaerp/workspace
- Traefik (router dinámico): /home/codehive/infrastructure/traefik/dynamic/deployment-plantillaerp.yml

Puertos y dominio
- public_service: app
- internal_port: 8080
- host_port (expuesto en host): 4102
- Dominio: erp.code-hive.space → 127.0.0.1:4102

Comando único para levantar/redeploy (usar siempre este)
docker compose -p deployment_plantillaerp \
  -f /home/codehive/codehive-app-state/deployments/plantillaerp/workspace/docker-compose.production.yml \
  -f /home/codehive/codehive-app-state/deployments/plantillaerp/workspace/docker-compose.override.generated.yml \
  up -d --build

Chequeos rápidos
- Estado contenedores: docker ps | grep deployment_plantillaerp
- Probar local: curl -I http://127.0.0.1:4102

Reglas
- No hacer docker compose up desde la carpeta fuente (repo). Solo usar el workspace de deployment anterior.
- Si cambias código, vuelve a copiar (o redeploy vía bot) para refrescar el workspace de deployment.
