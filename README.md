# Affiliate Links Inserter

Wtyczka do WordPressa służąca do automatycznej zamiany określonych słów kluczowych w treści wpisów na linki partnerskie (afiliacyjne). Wtyczka oferuje statystyki kliknięć, import/eksport CSV oraz dwukierunkową integrację z Airtable.

## Funkcje

- **Automatyczne wstawianie linków** — wtyczka skanuje treść wpisów i zamienia zdefiniowane słowa kluczowe na linki afiliacyjne. Działa przez filtr `the_content`, omijając tagi HTML i istniejące linki `<a>`.
- **Zarządzanie linkami** — pełne CRUD przez panel admina: dodawanie, edycja, usuwanie, bulk delete.
- **Statystyki kliknięć** — każde kliknięcie jest rejestrowane (link, post, hash IP, User Agent). W panelu widać łączną liczbę kliknięć per link oraz szczegółową historię.
- **Import/Eksport CSV** — możliwość zaimportowania listy linków z pliku CSV lub wyeksportowania bieżącej bazy do CSV.
- **Integracja z Airtable** — synchronizacja linków z bazą Airtable w trybie ręcznym lub automatycznym (cron: co godzinę, dwa razy dziennie, raz dziennie).
- **Tryb `@słowo`** — opcja oznaczenia linku jako "wymagający prefiksu @". Wtedy zamiana zadziała tylko gdy w treści wpisu słowo kluczowe poprzedzone jest znakiem `@`, np. `@AmazonPrime`. Znak `@` nie pojawi się w wygenerowanym linku.
- **Cache** — aktywne linki są cache'owane przez WordPress Object Cache (5 minut), co minimalizuje zapytania do bazy danych.

---

## Pola linku

Każdy link posiada następujące pola:

| Pole | Opis |
|------|------|
| **Keywords** | Jedno lub więcej słów kluczowych oddzielonych przecinkami lub enterami. Każde wystąpienie w treści wpisu zostanie zastąpione linkiem. |
| **URL** | Docelowy adres URL linku afiliacyjnego. |
| **Label** | Opcjonalny tekst kotwicy (anchor text). Jeśli puste, jako tekst linku używane jest oryginalne słowo z treści wpisu (z zachowaniem oryginalnej wielkości liter). |
| **Nofollow** | Dodaje do linku atrybut `rel="nofollow sponsored"`. Domyślnie włączone. |
| **New Tab** | Otwiera link w nowej karcie (`target="_blank"`). Domyślnie włączone. |
| **Max per post** | Maksymalna liczba zamian danego linku na jeden wpis. `0` = bez limitu. Domyślnie `1`. |
| **Is Active** | Czy link jest aktywny. Nieaktywne linki są pomijane przez replacer. |
| **Require @** | Jeśli włączone, słowo kluczowe musi być poprzedzone znakiem `@` w treści wpisu, aby zamiana nastąpiła. |
| **Tooltip** | Tekst wyświetlany jako podpowiedź po najechaniu na link (atrybut `title`). |
| **Benefit** | Krótki opis korzyści dla czytelnika. Dołączany do tooltip w formacie: `TWOJA KORZYŚĆ: [benefit]`. Jeśli jest zarówno tooltip jak i benefit, są rozdzielone ` | `. |

---

## Opcje globalne

Panel **Settings** (`Affiliate Links → Settings`) zawiera dwie opcje:

| Opcja | Opis |
|-------|------|
| **Run on archive pages** | Włącz zamianę słów kluczowych również na stronach archiwum (kategorie, tagi itp.). Domyślnie wtyczka działa tylko na pojedynczych wpisach/stronach. |
| **Case sensitive** | Dopasowywanie słów kluczowych z uwzględnieniem wielkości liter. Domyślnie wyszukiwanie jest case-insensitive. |

---

## Dodawanie linków ręcznie

1. W panelu admina przejdź do **Affiliate Links → Add New**.
2. Wypełnij pola formularza (szczegółowy opis pól powyżej).
3. Kliknij **Save Link**.

Link jest natychmiast aktywny — cache jest czyszczony automatycznie po każdym zapisie.

---

## Dodawanie linków z Airtable

### Konfiguracja połączenia

1. Przejdź do **Affiliate Links → Airtable Sync**.
2. Wypełnij dane połączenia:

| Pole | Opis |
|------|------|
| **API Key** | Personal Access Token z Airtable (zaczyna się od `pat…`). |
| **Base ID** | ID bazy Airtable, np. `appXXXXXXXXXXXXXX`. |
| **Table Name** | Nazwa lub ID tabeli, np. `AffiliateLinks`. |
| **Sync Interval** | Częstotliwość automatycznej synchronizacji przez WP-Cron: `hourly`, `twicedaily`, `daily` lub wyłączona (`0`). |

3. Zmapuj kolumny Airtable na pola wtyczki:

| Pole w ustawieniach | Odpowiednik w linku |
|---------------------|---------------------|
| **Field: Keywords** | Keywords (wymagane) |
| **Field: URL** | URL (wymagane) |
| **Field: Label** | Label |
| **Field: Tooltip** | Tooltip |
| **Field: Benefit** | Benefit |
| **Field: Nofollow** | Nofollow (pole checkbox/boolean w Airtable) |
| **Field: New Tab** | New Tab (pole checkbox/boolean w Airtable) |
| **Field: Max per post** | Max per post (pole liczbowe w Airtable) |
| **Field: Active** | Is Active (pole checkbox/boolean w Airtable) |
| **Field: Require @** | Require @ (pole checkbox/boolean w Airtable) |

> Pola opcjonalne można zostawić puste — wtyczka użyje wartości domyślnych (nofollow=1, new\_tab=1, max\_per\_post=1, is\_active=1, require\_at=0).

### Uruchomienie synchronizacji

- **Ręczna synchronizacja** — kliknij przycisk **Sync Now** na stronie Airtable Sync. Dostępna jest też opcja **Purge before sync**, która usuwa wszystkie istniejące linki przed wczytaniem nowych danych z Airtable.
- **Automatyczna synchronizacja** — konfigurowana przez pole **Sync Interval**. WordPress Cron wywołuje synchronizację w tle zgodnie z wybranym interwałem.

### Logika synchronizacji (upsert)

Synchronizacja działa na zasadzie upsert — rekordy identyfikowane są po polu `airtable_id` (unikalny ID rekordu z Airtable):
- Jeśli rekord już istnieje lokalnie → zostaje **zaktualizowany**.
- Jeśli rekord jest nowy → zostaje **wstawiony**.

Rekordy bez wypełnionych pól Keywords i URL są pomijane.

---

## Import/Eksport CSV

Panel **Affiliate Links → Import/Export**:

- **Eksport** — pobiera plik CSV ze wszystkimi linkami w bazie.
- **Import** — wczytuje linki z pliku CSV. Wiersze ze zduplikowanymi danymi lub brakującymi wymaganymi polami są pomijane (zliczane jako `skipped`).

---

## Instalacja

W zależności od sposobu zarządzania Twoją stroną WordPress, wybierz jedną z poniższych metod instalacji.

---

### Metoda 1: Tradycyjny WordPress

#### Instalacja ręczna (FTP/SSH):
1. Pobierz repozytorium jako paczkę ZIP lub sklonuj je bezpośrednio.
2. Umieść katalog `WP-ALI-AffiliateLinksInserter` w folderze wtyczek WordPressa:
`wp-content/plugins/WP-ALI-AffiliateLinksInserter`
3. Przejdź do panelu admina WordPress (`Wtyczki -> Zainstalowane wtyczki`) i włącz **Affiliate Links Inserter**.

#### Instalacja przez panel admina:
1. Pobierz repozytorium i spakuj jego zawartość do pliku ZIP (nazwij go np. `wp-ali-affiliate-links-inserter.zip`).
2. W panelu admina przejdź do: `Wtyczki -> Dodaj nową -> Wyślij wtyczkę na serwer`.
3. Wybierz plik ZIP, zainstaluj i aktywuj wtyczkę.

---

### Metoda 2: WordPress Bedrock (Zalecana)

Wtyczka posiada plik `composer.json` typu `wordpress-plugin`, dzięki czemu może być zarządzana bezpośrednio przez Composera w ekosystemie Bedrock.

#### 1. Dodanie repozytorium do projektu Bedrock:
Otwórz plik `composer.json` w głównym katalogu swojej witryny Bedrock i dodaj repozytorium VCS (skierowane na Twoje prywatne lub publiczne repozytorium wtyczki na GitHubie):

```json
"repositories": [
    {
        "type": "composer",
        "url": "https://wpackagist.org"
    },
    {
        "type": "vcs",
        "url": "git@github.com:kpalik/WP-ALI-AffiliateLinksInserter.git"
    }
],
```

#### 2. Wymaganie wtyczki:
W katalogu głównym projektu Bedrock uruchom polecenie:
```bash
composer require kpalik/wp-ali-affiliate-links-inserter
```

Paczka `composer/installers` automatycznie wykryje typ wtyczki i zainstaluje ją w katalogu `web/app/plugins/WP-ALI-AffiliateLinksInserter/`.

---

### Metoda dla Programistów: Praca lokalna (Local Dev w Bedrock)

Jeśli pracujesz nad rozwojem wtyczki lokalnie i chcesz, aby zmiany w Twoim katalogu roboczym były od razu widoczne na stronie testowej bez ciągłego wypychania kodu na Git, użyj typu repozytorium `path` w pliku `composer.json` witryny Bedrock:

1. Zarejestruj lokalną ścieżkę do wtyczki w Bedrock `composer.json`:
   ```json
   "repositories": [
       {
           "type": "path",
           "url": "/home/palik/dev/wp-plugins/WP-ALI-AffiliateLinksInserter"
       }
   ]
   ```
2. Zainstaluj wtyczkę:
   ```bash
   composer require kpalik/wp-ali-affiliate-links-inserter
   ```
   *Composer automatycznie stworzy symlink do Twojego katalogu roboczego, dzięki czemu każda edycja kodu będzie natychmiast widoczna na stronie testowej.*
