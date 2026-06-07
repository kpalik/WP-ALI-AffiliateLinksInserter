# Affiliate Links Inserter

Wtyczka do WordPressa służąca do automatycznej zamiany określonych słów kluczowych w treści wpisów na linki partnerskie (afiliacyjne). Wtyczka oferuje statystyki kliknięć, import/eksport CSV oraz dwukierunkową integrację z Airtable.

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
