# Compute fallback (queue, retry, push)

*IITA Internal Use*

When the Akilimo Compute service cannot be reached, `POST /v1/recommendations/compute` no longer just fails: the request is kept, retried on the queue, and the farmer is told by push when the advice is ready.

## What counts as "unreachable"

A connection error, a timeout, or a **5xx** answer from the compute service. A **4xx** (the service rejected the request, for example `outside_coverage`) is never queued: the client gets the error as before.

## Flow

1. The request is logged in `api_requests` as always. The compute call fails as unreachable.
2. The row gets `compute_status = queued` and a `ProcessQueuedCompute` job is queued. The client still gets an **error, `503`** (so a client that only knows success and error needs no change), but the body says the request is queued. `message` is plain language for the farmer, in the request's language (`lang/*/compute_fallback.php`), meant to be shown as it is: no technical detail. Header `Retry-After` carries the seconds:

```json
{ "message": "Your request has been queued. We will notify you when your advice is ready.", "status": 503,
  "queued": true, "request_id": "0b8e2c4e-7d0e-4f4e-9c55-6d2f5f1d3a10", "retry_after": 30 }
```

3. The job calls the compute service again with the payload that was logged (`plumber_request`), up to **5 attempts** with backoff (30, 60, 120, 300 seconds). It reuses `RecommendationService`, so the result is stored exactly as a normal compute does: `plumber_response`, duration, PDF report store, report email and the result cache (the same inputs asked again are answered from the cache).
4. Success: `compute_status = completed`, `completed_at` set. A 4xx during a retry, or the fifth failed attempt: `compute_status = failed`.
5. Either way the farmer gets **one private push** through `MessageService::publishPrivate`: to the farmer's account when the request belongs to one (every phone signed in to it), otherwise to the request's `device_token`; one FCM push per registered `push_devices` row. The text is in the request's language (`en`, `sw`, `rw`; `lang/*/compute_fallback.php`) and the message has `type: advice`, `target: recommendations` and the **`request_id`**. The message is stored first, so a phone without push finds it in the sync (`GET /v1/messages`, field `request_id`). The FCM data message carries `request_id` too.

## Fetching the result

`GET /v1/recommendations/{request_id}` (a client that wants the result without waiting for the push; throttle `read`; a farmer Bearer token is optional):

| `compute_status` | Meaning | Body |
|---|---|---|
| `queued` | Still being retried | `status: queued`, `data: []`, `retry_after` (seconds) |
| `completed` | Done | The normal compute answer (`status`, `version`, `data`, `report`) plus `compute_status` |
| `failed` | All attempts used or rejected | `status: failed`, `message`, `data: []` |

`404` for a request that never needed the fallback, an unknown id, and an advice that belongs to a farmer account when the caller is not that account (the `request_id` is the secret for anonymous requests). A signed-in farmer also finds the state in `GET /v1/account/history` (`compute_status`) and the result in `GET /v1/account/history/{request_id}` (`result`).

## Configuration (`config/compute-fallback.php`)

| Variable | Default | Purpose |
|---|---|---|
| `COMPUTE_FALLBACK_ENABLED` | `true` | Off: an unreachable service answers a plain `503` and nothing is queued |
| `COMPUTE_FALLBACK_MAX_ATTEMPTS` | `5` | Attempts of the job in all |
| `COMPUTE_FALLBACK_BACKOFF_SECONDS` | `30,60,120,300` | Wait before each retry; the last value repeats |
| `COMPUTE_FALLBACK_JOB_TIMEOUT` | `85` | Seconds one attempt may run; keep below `REDIS_QUEUE_RETRY_AFTER` (90) |
| `COMPUTE_FALLBACK_NOTIFY` | `true` | Push the farmer when done or failed |
| `COMPUTE_FALLBACK_MESSAGE_EXPIRES_DAYS` | `14` | How long the message stays in the sync |

A queue worker must run (as for every push). Each attempt also makes the service client's own HTTP retries (`AKILIMO_COMPUTE_RETRIES`, default 3), so a slow service can take long per attempt: a worker stops an attempt after the job timeout and it counts as failed.

## Database

Migration `2026_12_03_000001`: `api_requests.compute_status` (null for requests answered at once), `compute_attempts`, `compute_last_error`, `completed_at`, and `messages.request_id`. Run `php artisan migrate --force` before deploying. The model columns live in the child models `ApiRequest` and `Message`, not in the generated base models.

## For IITA review

The Swahili and Kinyarwanda push texts were written without a native review.
