# Ticket Booking API

A Laravel 13 API for event ticket reservation and payment processing.

## Quick Start - Docker (recommended)

```bash
cp .env.example .env        # APP_KEY is generated automatically on first boot

docker compose up --build   # builds image, migrates, seeds
```

The API is available at `http://localhost:8000`. The scheduler container runs
`reservations:expire` every minute automatically.

```bash
# Get your dev API token (written by the seeder on first boot)
docker compose exec app cat storage/app/test_token.txt

# List events
curl http://localhost:8000/api/events

# Reserve tickets
TOKEN=<token from above>
curl -X POST http://localhost:8000/api/events/1/reserve \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"ticket_category_id": 1, "quantity": 2}'

# Simulate paid callback
curl -X POST http://localhost:8000/api/payments/callback \
  -H "Content-Type: application/json" \
  -d '{"reference": 1, "status": "paid"}'
```

---

## 1. Riskiest areas and design decisions

- **Overselling.** `lockForUpdate` + a stored `available_seats` counter, decremented in one transaction. 
- **Slow/failing gateway.** Charged outside the transaction: commit `pending` first, restore seats on failure, so no DB connection is held during the call.
- **Webhook idempotency.** Status guard under a row lock; only `pending` to `paid`/`failed`, duplicates/unknown are a no-op `200`.
- **Expiry vs. webhook race.** `reservations:expire` re-locks and re-checks `pending`; `chunkById` avoids skipped rows.
- **GET /events under load.** Stored counter, eager loading (no N+1), cheapest `min(price_cents)`, 60s cache (stale list, never oversells).

Max 10 is per request (1-10), not cumulative per user.

## 2. Would add next

- Real gateway + queued charge
- Webhook HMAC + opaque reference
- Rate limiting
- Logging/metrics.

## 3. AI tool usage

- Built with Claude Code as a pair-programmer: drafted the code and tests. I owned the design decisions; the tool accelerated the mechanical work.
