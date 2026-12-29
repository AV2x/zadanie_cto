# Бронирование залов

    docker compose up --build -d
    docker compose exec app php artisan test
    ./demo-webhook.sh 1 confirmed      # после создания брони
    docker compose logs app | grep mock-crm

- Начните отсюда: http://localhost:8000 (админ +79990000000, код 0000)

Архитектура, ограничения, переезд и сроки: ARCHITECTURE.md

- Фейковая amoCRM: http://localhost:8000/#/admin/integrations
