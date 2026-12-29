#!/bin/sh
# Имитация внешней системы: ./demo-webhook.sh BOOKING_ID confirmed|cancelled
BODY="{\"event_id\":\"demo-$(date +%s)\",\"booking_id\":$1,\"status\":\"$2\",\"occurred_at\":\"$(date -u +%FT%TZ)\"}"
SIG=$(printf '%s' "$BODY" | openssl dgst -sha256 -hmac demo-secret | awk '{print $NF}')
send() { curl -s -w " HTTP %{http_code}\n" localhost:8000/api/webhooks/1 -H 'Content-Type: application/json' -H "X-Signature: $1" -d "$BODY"; }
echo "событие:"; send "$SIG"
echo "повтор:"; send "$SIG"
echo "неверная подпись:"; send bad
