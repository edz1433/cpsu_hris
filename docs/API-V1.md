# HRIS API v1: Employees and Announcements

Reference for systems (and AI agents) that read employee and announcement data from the CPSU HRIS.

## Base URL

| Environment | Base URL |
|---|---|
| Live | `https://hris.cpsu.edu.ph/api/v1` |
| Local (XAMPP) | `http://localhost/hris/public/api/v1` |

Live requires HTTPS.

## Rules for every request

- **Method:** always `POST`, even for reads. Filters go in the JSON body, not the URL. A `GET` returns `405`.
- **Headers:**
  ```
  Authorization: Bearer <TOKEN>
  Accept: application/json
  Content-Type: application/json
  ```
- **Token:** one shared token, issued by the HRIS administrator. Keep it server-side; never put it in browser or mobile code.
- **Rate limit:** 600 requests/minute, shared by every system using the token. `/employees/check-email` has its own 600/minute.
- **Responses:** always JSON. Dates are ISO 8601 with timezone (Asia/Manila, `+08:00`).

## Endpoints

| Endpoint | Purpose |
|---|---|
| `POST /employees/list` | All employees, paginated |
| `POST /employees/{id}` | One employee |
| `POST /employees/check-email` | Can this email sign in? |
| `POST /announcements/list` | Announcements that are active right now |

---

## Employee object

Every employee endpoint returns employees in this shape:

```json
{
  "id": 5,
  "fullname": "ANA LIM CRUZ",
  "campus": "CPSU Main",
  "office": "Registrar",
  "account_status": "Active",
  "org_email": "ana@cpsu.edu.ph",
  "gender": "Female",
  "image": "data:image/jpeg;base64,/9j/4AAQSkZJRgABAQ..."
}
```

| Field | Type | Notes |
|---|---|---|
| `id` | integer | HRIS employee ID |
| `fullname` | string | First, middle, last name and suffix |
| `campus` | string \| null | Campus name |
| `office` | string \| null | Office name |
| `account_status` | `"Active"` \| `"Suspended"` | Only `Active` employees may sign in |
| `org_email` | string \| null | Official `@cpsu.edu.ph` email |
| `gender` | string \| null | `Male` / `Female` |
| `image` | string \| null | Profile photo as a data URI (`data:<mime>;base64,<data>`). Can be used directly as an `<img src>`. `null` when the employee has no photo of their own. Photos can be over 1 MB. |

### POST /employees/list

Body (all optional):

```json
{ "page": 1, "per_page": 25 }
```

`per_page` is 1–100 (default 25). Sorted by last name, then first name.

Response:

```json
{
  "data": [ { "...employee object..." } ],
  "meta": { "current_page": 1, "last_page": 53, "per_page": 25, "total": 1303 }
}
```

To get everyone, request `page` 1, 2, 3, … until `page` equals `meta.last_page`. Because of photos, keep `per_page` small (about 25) to keep responses manageable.

### POST /employees/{id}

No body. Response: `{ "data": { "...employee object..." } }`. Unknown ID: `404`.

### POST /employees/check-email

Ask this before signing someone in to your system.

Body:

```json
{ "org_email": "ana@cpsu.edu.ph" }
```

Allowed:

```json
{ "allowed": true, "reason": null, "data": { "...employee object..." } }
```

Refused (`data` is always `null`):

```json
{ "allowed": false, "reason": "suspended", "data": null }
```

| `reason` | Meaning |
|---|---|
| `null` | Allowed |
| `not_found` | No employee has this email |
| `duplicate_email` | More than one employee has this email; HR must fix it |
| `suspended` | The account is not active |

Matching ignores letter case and surrounding spaces.

---

## Announcement object

```json
{
  "id": 12,
  "title": "DTR submission deadline (Regular Employees)",
  "details": "for May",
  "campus_id": 0,
  "campus": null,
  "start": "2026-12-18T08:00:00+08:00",
  "end": "2026-12-20T17:00:00+08:00",
  "when": "Dec 18 – Dec 20, 2026",
  "created_at": "2026-12-18T10:00:00+08:00"
}
```

| Field | Type | Notes |
|---|---|---|
| `id` | integer | |
| `title` | string | |
| `details` | string \| null | Extra text |
| `campus_id` | integer | `0` = every campus |
| `campus` | string \| null | Campus name; `null` = every campus |
| `start`, `end` | string | When it runs (ISO 8601) |
| `when` | string | Date/time already formatted the way HR chose to show it; may be `""` |
| `created_at` | string \| null | When it was added; `null` for announcements added before this field existed |

### POST /announcements/list

Returns only **active** announcements: not hidden by HR and running now (`start` ≤ now ≤ `end`). Upcoming, ended and hidden ones are never returned. Sorted by soonest `end` first. Not paginated.

Body (optional):

```json
{ "campus_id": 2 }
```

With `campus_id`: that campus's announcements plus the all-campus ones. Without it: all active announcements.

Response:

```json
{ "data": [ { "...announcement object..." } ] }
```

An empty list (`{ "data": [] }`) means nothing is active right now.

---

## Errors

| Status | When | Body |
|---|---|---|
| `401` | Missing or invalid token | `{ "message": "Unauthenticated." }` |
| `404` | Unknown employee ID | `{ "message": "..." }` |
| `405` | Used `GET` instead of `POST` | `{ "message": "..." }` |
| `422` | Bad body (e.g. `per_page` over 100, invalid email) | `{ "message": "...", "errors": { "field": ["..."] } }` |
| `429` | Rate limit hit | Wait for the `Retry-After` header (seconds), then retry |

## Examples

### curl

```bash
curl -X POST https://hris.cpsu.edu.ph/api/v1/announcements/list \
  -H "Authorization: Bearer $HRIS_TOKEN" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"campus_id": 2}'

curl -X POST https://hris.cpsu.edu.ph/api/v1/employees/list \
  -H "Authorization: Bearer $HRIS_TOKEN" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"page": 1, "per_page": 25}'

curl -X POST https://hris.cpsu.edu.ph/api/v1/employees/check-email \
  -H "Authorization: Bearer $HRIS_TOKEN" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"org_email": "ana@cpsu.edu.ph"}'
```

### JavaScript (server-side)

```js
const BASE = "https://hris.cpsu.edu.ph/api/v1";

async function hris(path, body = {}) {
  const res = await fetch(`${BASE}${path}`, {
    method: "POST",
    headers: {
      Authorization: `Bearer ${process.env.HRIS_TOKEN}`,
      Accept: "application/json",
      "Content-Type": "application/json",
    },
    body: JSON.stringify(body),
  });
  if (!res.ok) throw new Error(`HRIS ${res.status}: ${await res.text()}`);
  return res.json();
}

const { data: announcements } = await hris("/announcements/list", { campus_id: 2 });

// Every employee, page by page
const employees = [];
for (let page = 1, last = 1; page <= last; page++) {
  const res = await hris("/employees/list", { page, per_page: 25 });
  employees.push(...res.data);
  last = res.meta.last_page;
}
```

### PHP (Laravel)

```php
$hris = Http::withToken(env('HRIS_TOKEN'))->acceptJson()->baseUrl('https://hris.cpsu.edu.ph/api/v1');

$announcements = $hris->post('/announcements/list', ['campus_id' => 2])->throw()->json('data');
$check = $hris->post('/employees/check-email', ['org_email' => $email])->throw()->json();
```

## Notes for AI agents

- Always send `POST` with a JSON body, the `Bearer` token and `Accept: application/json`.
- Never print, log or store the token or the `image` data in chat output.
- `image` is already a complete data URI; do not add another `data:` prefix.
- For sign-in decisions, trust only `allowed`; do not re-derive it from `account_status`.
- Show `when` to users as-is; use `start`/`end` for sorting or logic.
