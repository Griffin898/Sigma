# KnowledgeFeed 📚

> Platforma społecznościowa z treściami edukacyjnymi – nieskończony scroll, AI posty, dark/light mode, PWA.

## Szybka instalacja (2 min)

### Wymagania
- PHP 8.0+
- MySQL 8.0+
- Serwer HTTP (Apache/Nginx/XAMPP)

### Kroki

1. **Wgraj pliki** na serwer (folder `knowledgefeed/`)

2. **Utwórz bazę danych i importuj schemat:**
   ```sql
   CREATE DATABASE knowledgefeed CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   USE knowledgefeed;
   SOURCE db.sql;
   ```
   Lub przez phpMyAdmin: utwórz bazę `knowledgefeed` → Import → wybierz `db.sql`

3. **Skonfiguruj połączenie** – edytuj `config.php`:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'knowledgefeed');
   define('DB_USER', 'twój_użytkownik');
   define('DB_PASS', 'twoje_hasło');
   define('APP_URL', 'https://twoja-domena.pl/knowledgefeed');
   ```

4. **Gotowe!** Otwórz `http://localhost/knowledgefeed/`

### Konta testowe

| Email                  | Hasło        | Opis                  |
|------------------------|--------------|-----------------------|
| anna@example.com       | TestUser123  | Programistka          |
| marek@example.com      | TestUser123  | Przedsiębiorca        |
| julia@example.com      | TestUser123  | Psycholog i coach     |

---

## Funkcjonalności

- ✅ **Rejestracja/logowanie** z walidacją (email, hasło min 8 znaków, wielka litera + cyfra)
- ✅ **Nieskończony scroll** – automatyczne ładowanie postów przy scrollowaniu
- ✅ **Filtrowanie kategorii** – Technologia, Produktywność, Biznes, Nauka, Rozwój
- ✅ **Tworzenie postów** z obsługą Markdown
- ✅ **Like/unlike** – przełączalne polubienia
- ✅ **Follow/unfollow** – obserwowanie autorów
- ✅ **Profile użytkowników** ze statystykami
- ✅ **Edycja profilu** (bio + avatar)
- ✅ **AI posty** – 5 przykładowych postów wygenerowanych automatycznie
- ✅ **Dark/Light mode** – persystentny motyw
- ✅ **PWA** – instalowalna jako aplikacja mobilna, tryb offline
- ✅ **Responsive** – działa na mobile i desktop
- ✅ **Bezpieczeństwo** – prepared statements, CSRF tokens, bcrypt

---

## Auto-generowanie postów AI

### Przez cron (zalecane)
```bash
# Edytuj crontab:
crontab -e

# Dodaj (codziennie o 9:00 i 18:00):
0 9,18 * * * curl -s -X POST \
  -H "X-Cron-Secret: change-me-in-production" \
  https://twoja-domena.pl/knowledgefeed/api.php?path=generate-ai-post
```

### Przez AJAX (development)
Możesz wywołać endpoint ręcznie:
```bash
curl -X POST \
  -H "X-Cron-Secret: change-me-in-production" \
  http://localhost/knowledgefeed/api.php?path=generate-ai-post
```

Zmień secret w `api.php` (linia z `CRON_SECRET`) lub ustaw zmienną środowiskową `CRON_SECRET`.

---

## Struktura plików

```
knowledgefeed/
├── index.php          – Główna aplikacja (feed + layouty)
├── auth.php           – Logowanie i rejestracja
├── api.php            – REST API (posty, like, follow, profile)
├── config.php         – Konfiguracja DB + helpery
├── db.sql             – Schemat bazy + dane przykładowe
├── style.css          – Wszystkie style (dark/light, glassmorphism)
├── script.js          – JavaScript (infinite scroll, API, UI)
├── manifest.json      – PWA manifest
├── sw.js              – Service Worker (offline support)
└── README.md          – Ta dokumentacja
```

---

## API Endpoints

| Metoda | Endpoint                     | Opis                          |
|--------|------------------------------|-------------------------------|
| GET    | `/api.php?path=posts`        | Lista postów (paginacja)      |
| GET    | `/api.php?path=profile/{user}` | Profil użytkownika           |
| GET    | `/api.php?path=categories`   | Lista kategorii               |
| POST   | `/api.php?path=posts`        | Utwórz post (auth required)   |
| POST   | `/api.php?path=like/{id}`    | Toggle like (auth required)   |
| POST   | `/api.php?path=follow/{id}`  | Toggle follow (auth required) |
| POST   | `/api.php?path=profile/update` | Edytuj profil (auth required) |

Parametry dla GET posts:
- `offset` – przesunięcie (domyślnie 0)
- `limit` – liczba postów (max 20, domyślnie 10)
- `category` – slug kategorii lub `all`

---

## Bezpieczeństwo

- Wszystkie zapytania SQL przez **PDO prepared statements**
- **CSRF tokens** na każdym formularzu i żądaniu mutującym
- Hasła hashowane przez **bcrypt** (cost 12)
- Walidacja danych wejściowych po stronie serwera
- `htmlspecialchars()` na każdym wyjściu HTML
- `httponly` cookies, SameSite=Lax
- Limity długości pól (tytuł, bio, treść)
- Walidacja rozszerzenia i rozmiaru pliku avatar

---

## Technologie

- **Backend**: PHP 8.0+ z PDO/MySQL
- **Frontend**: Vanilla HTML5 + CSS3 + JavaScript (zero dependencies)
- **Baza danych**: MySQL 8.0
- **UI**: Glassmorphism + CSS Variables (dark/light)
- **PWA**: Service Worker + Web App Manifest

---

*KnowledgeFeed v1.0.0 – Made with ❤️ in Poland*
