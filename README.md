# Proassist — Service Ticket Management API

Rekrutacyjne zadanie techniczne. Mini-system zarządzania zgłoszeniami serwisowymi.

**Stack:** PHP 8.3 · Symfony 7.2 · API Platform 4 · Doctrine ORM · PostgreSQL · Redis · Docker Compose

---

## Uruchomienie

```bash
git clone <repo> proassist-task && cd proassist-task
docker compose up -d
```

Kontener PHP automatycznie:
1. Instaluje zależności (`composer install`)
2. Generuje klucze JWT
3. Uruchamia migracje
4. Ładuje fixtures (dane testowe)

Po chwili API jest dostępne pod `http://localhost:8080`.

Dokumentacja OpenAPI: `http://localhost:8080/docs`

---

## Dane dostępowe (fixtures)

| Rola            | Email                    | Hasło      |
|-----------------|--------------------------|------------|
| `ROLE_ADMIN`    | `admin@proassist.pl`     | `admin123` |
| `ROLE_TECHNICIAN` | `jan@proassist.pl`     | `tech123`  |
| `ROLE_TECHNICIAN` | `anna@proassist.pl`    | `tech123`  |

---

## Uwierzytelnianie (JWT)

```bash
# Pobierz token
curl -s -X POST http://localhost:8080/auth/token \
  -H "Content-Type: application/json" \
  -d '{"email":"admin@proassist.pl","password":"admin123"}' | jq .token

# Użyj tokena
curl http://localhost:8080/tickets \
  -H "Authorization: Bearer <token>" \
  -H "Accept: application/json"
```

---

## Kluczowe endpointy

### Tickety

| Metoda   | URI                        | Opis                                             | Role               |
|----------|----------------------------|--------------------------------------------------|--------------------|
| `GET`    | `/tickets`                 | Lista z filtrowaniem, sortowaniem, paginacją     | TECHNICIAN, ADMIN  |
| `GET`    | `/tickets/{id}`            | Szczegóły ticketu z historią zmian               | TECHNICIAN, ADMIN  |
| `POST`   | `/tickets`                 | Nowy ticket (status → NEW automatycznie)         | TECHNICIAN, ADMIN  |
| `PATCH`  | `/tickets/{id}`            | Aktualizacja (walidacja workflow statusów)       | przypisany TECH / ADMIN |
| `POST`   | `/tickets/{id}/assign`     | Przypisanie technika (NEW → ASSIGNED)            | ADMIN only         |

### Raport

| Metoda | URI                                | Opis                                   | Role  |
|--------|------------------------------------|----------------------------------------|-------|
| `GET`  | `/reports/technicians-performance` | Wydajność techników (zamknięte, avg h) | ADMIN |

### Filtry na GET /tickets

```
?status=ASSIGNED
?priority=CRITICAL
?serialNumber=SN-001
?sort=createdAt_desc   (createdAt_asc, priority_asc, priority_desc)
?page=2&itemsPerPage=10
```

---

## Architektura

```
src/
├── Entity/           # Doctrine ORM + API Platform attributes
├── Enum/             # TicketStatus, Priority (PHP 8.1 enums)
├── Workflow/         # TicketStatusWorkflow — czysta logika przejść, bez iflow
├── Exception/        # InvalidStatusTransitionException → HTTP 422
├── Dto/Input/        # AssignTicketInput — DTO dla custom operacji
├── ApiResource/      # TechnicianPerformance — DTO jako API resource (raport)
├── State/
│   ├── Provider/     # TicketListProvider, TechnicianPerformanceProvider
│   └── Processor/    # TicketPersistProcessor, AssignTicketProcessor
├── Security/Voter/   # TicketVoter — ADMIN edytuje wszystko, TECH tylko swoje
├── Message/          # TicketClosedMessage
└── MessageHandler/   # TicketClosedHandler — symuluje wysyłkę maila
```

### Decyzje projektowe

**Custom TicketListProvider zamiast domyślnego DoctrineProvider**
Provider buduje QueryBuilder z filtrowaniem przez JOIN (brak N+1), wraca
`ApiPlatform\Doctrine\Orm\Paginator` → hydra:view działa out-of-the-box.

**TicketStatusWorkflow**
Tablica przejść jako `const ALLOWED_TRANSITIONS`. Zero logiki if/else w
procesorze — wolany `assertCanTransition()` rzuca `UnprocessableEntityHttpException(422)`.
AP4 zamienia go na standardowy JSON-LD error response.

**TechnicianPerformanceProvider**
Jeden zapytanie DQL z `LEFT JOIN`, `COUNT`, `AVG(TIMESTAMPDIFF)` i `GROUP BY`.
Żadnych kolekcji ładowanych do PHP, żadnego N+1.

**AssignTicketProcessor**
Dostaje `AssignTicketInput` (DTO), pobiera Ticket przez `{id}` z URI variables,
waliduje aktywność technika, wywołuje workflow, tworzy wpis historii, flushuje.
Jeden processor = jedna odpowiedzialność.

**TicketVoter**
`ROLE_ADMIN` → zawsze `true`. `ROLE_TECHNICIAN` → sprawdza czy `User.technician.id`
== `ticket.assignedTechnician.id`.

**Messenger async**
Po zamknięciu ticketu (`DONE`) `TicketPersistProcessor` dispatchuje
`TicketClosedMessage` na transport Redis. `TicketClosedHandler` loguje symulowaną
wysyłkę maila. W testach transport to `in-memory://`.

---

## Testy

```bash
make test           # wszystkie
make test-unit      # tylko TicketStatusWorkflowTest
make test-api       # TicketAssignTest + TechnicianPerformanceTest
```

---

## Komendy pomocnicze

```bash
make bash           # shell w kontenerze PHP
make logs           # logi PHP
make worker         # ręczny start Messenger workera
make phpstan        # statyczna analiza (level 8)
make reset          # pełny rebuild + migrate + fixtures
```

---

## Wymagania spełnione

- [x] Custom `TicketListProvider` z filtrowaniem / sortowaniem / paginacją
- [x] `POST /tickets/{id}/assign` z DTO + custom Processor
- [x] `GET /reports/technicians-performance` — zoptymalizowane query, brak N+1
- [x] Workflow statusów — `TicketStatusWorkflow`, brak ifa w kontrolerze
- [x] Historia zmian — tworzona automatycznie w procesorach
- [x] Bezpieczeństwo — JWT, `ROLE_ADMIN` / `ROLE_TECHNICIAN`, `TicketVoter`
- [x] Messenger — `TicketClosedMessage` → Redis → `TicketClosedHandler`
- [x] Walidacja — Symfony Validator, unique serial number, email, długości
- [x] OpenAPI — opisy operacji, request body, response examples, status codes
- [x] Docker Compose — `docker compose up` wystarcza
- [x] Fixtures — dane seedujące
- [x] PHPUnit — testy jednostkowe workflow + testy integracyjne API
- [x] PHPStan — konfiguracja na poziomie 8
- [x] Makefile
