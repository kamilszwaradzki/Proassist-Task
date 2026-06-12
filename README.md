# Proassist - Service Ticket Management API

Rekrutacyjne zadanie techniczne. Mini-system zarządzania zgłoszeniami serwisowymi.

*Do odczytu danych wykorzystałem State Providery, natomiast operacje modyfikujące zostały obsłużone przez dedykowane Processory. Dzięki temu logika biznesowa nie trafia do kontrolerów, a poszczególne operacje pozostają niezależne.*

**Stack:** PHP 8.3 · Symfony 7.2 · API Platform 4 · Doctrine ORM · PostgreSQL · Redis · Docker Compose

---

## Uruchomienie

```bash
git clone https://github.com/kamilszwaradzki/Proassist-Task.git proassist-task && cd proassist-task
docker compose up -d
```

Kontener PHP automatycznie:
1. Instaluje zależności (`composer install`)
2. Generuje klucze JWT
3. Uruchamia migracje
4. Ładuje fixtures (dane testowe)

Po uruchomieniu API jest dostępne pod `http://localhost:8080`.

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

```text
src/
├── Entity/           # Encje Doctrine
├── Enum/             # Statusy i priorytety ticketów
├── Workflow/         # Logika przejść między statusami
├── Exception/        # Wyjątki domenowe
├── Dto/Input/        # DTO dla niestandardowych operacji
├── ApiResource/      # DTO zwracane przez API
├── State/
│   ├── Provider/
│   └── Processor/
├── Security/Voter/   # Uprawnienia do ticketów
├── Message/
└── MessageHandler/
```

## Kilka słów o implementacji

Przy realizacji zadania starałem się trzymać podejścia, którego użyłbym również w projekcie komercyjnym. Nie chciałem dodawać warstw tylko po to, żeby architektura wyglądała bardziej „enterprise”, ale jednocześnie zależało mi na oddzieleniu logiki biznesowej od warstwy HTTP.

### Lista ticketów

Zgodnie z wymaganiami zadania lista ticketów została wystawiona przez własny provider.

Nie chciałem opierać tego endpointu wyłącznie na domyślnym providerze Doctrine, ponieważ zależało mi na pełnej kontroli nad filtrowaniem, sortowaniem i sposobem budowania zapytania.

Provider buduje QueryBuilder z odpowiednimi joinami i zwraca paginator API Platform, dzięki czemu zachowane jest standardowe zachowanie paginacji.

### Workflow statusów

Logikę przejść pomiędzy statusami wydzieliłem do osobnej klasy `TicketStatusWorkflow`.

Dzięki temu procesory nie zawierają wiedzy o dozwolonych przejściach i jedynie delegują walidację do workflow.

Rozważałem użycie Symfony Workflow, jednak przy niewielkiej liczbie stanów uznałem, że prostsza implementacja będzie wystarczająca dla tego zadania.

### Przypisywanie technika

Przypisanie technika zostało zaimplementowane jako osobna operacja API.

Do obsługi endpointu wykorzystałem DTO (`AssignTicketInput`) oraz dedykowany processor, dzięki czemu walidacja danych wejściowych i logika biznesowa pozostają oddzielone od warstwy HTTP.

W praktyce jest to akcja biznesowa różniąca się od zwykłej edycji ticketu, dlatego nie chciałem mieszać jej z klasycznym PATCH-em.

### Raport wydajności

Raport techników jest liczony po stronie bazy danych.

Zamiast pobierać dane do PHP i wykonywać agregacje w aplikacji, wykorzystałem jedno zapytanie zwracające gotowe statystyki potrzebne przez endpoint raportowy.

### Historia zmian

Każda istotna zmiana ticketu tworzy wpis w historii.

Dzięki temu można prześledzić przebieg obsługi zgłoszenia bez konieczności analizowania logów aplikacji.

### Uprawnienia

Dostęp do ticketów kontrolowany jest przez voter.

Administrator ma pełny dostęp do wszystkich zgłoszeń, natomiast technik może modyfikować wyłącznie tickety przypisane do niego.

### Messenger

Po zamknięciu ticketu publikowana jest wiadomość do Messengera.

Handler symuluje wysłanie powiadomienia e-mail. W środowisku deweloperskim wykorzystywany jest Redis, a w testach transport in-memory.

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

## Co zostało zrealizowane

- zarządzanie ticketami
- workflow statusów
- przypisywanie techników
- historia zmian
- raport wydajności techników
- JWT + role użytkowników
- obsługa zdarzeń przez Messenger + Redis
- testy jednostkowe i integracyjne
- Docker Compose + fixtures
