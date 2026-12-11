# Modo VCard

[English version](README.en.md)

**Cyfrowe wizytówki dla Modo CMS 3.x**: dane kontaktowe, linki społecznościowe,
awatar i pobieranie pliku **vCard 3.0**. Bez CDN, bez zewnętrznych usług i bez
udostępniania danych osób trzecich.

Repozytorium: [ModoCMS-Plugins/plugin-modo-vcard](https://github.com/ModoCMS-Plugins/plugin-modo-vcard)

☕ Wsparcie: [ko-fi.com/multicolorplugins](https://ko-fi.com/multicolorplugins)

---

## 1. Instalacja

1. Pobierz repozytorium (**Code → Download ZIP**) albo sklonuj je.
2. Skopiuj **zawartość** do `plugins/modo-vcard/`:

   ```text
   plugins/
   └── modo-vcard/
       ├── modo-vcard.php
       ├── plugin.json
       ├── assets/
       │   ├── admin.css
       │   ├── admin.js
       │   ├── vcard.css
       │   └── lang/
       │       ├── pl.php
       │       └── en.php
       ├── README.md
       ├── README.en.md
       ├── CHANGELOG.md
       └── LICENSE
   ```

3. Włącz **Modo VCard** w **Wtyczki → Wtyczki**.
4. Otwórz **Wtyczki → Modo VCard** i dodaj pierwszą wizytówkę.
5. Wyczyść cache stron, jeśli jest włączony.

Wymagania: PHP 8.0+, Modo CMS 3.0+.

---

## 2. Funkcje

- wizytówki z imieniem, stanowiskiem, firmą, telefonem, e-mailem, stroną,
  adresem, bio i awatarem,
- linki społecznościowe w formacie `Etykieta|URL`,
- responsywny widok karty,
- pobieranie **vCard 3.0** (`Add to contacts`),
- status aktywna/wyłączona,
- panel CRUD z podglądem pobierania,
- PL/EN, zero CDN i Composera.

---

## 3. Shortcode

```text
[modo_vcard id="jan-kowalski"]
[modo_vcard slug="jan-kowalski" class="moja-wizytowka"]
```

Funkcja motywu:

```php
<?php echo modo_vcard('jan-kowalski'); ?>
```

---

## 4. Pobieranie vCard

Link `Add to contacts` prowadzi do:

```text
/?modo_vcard=jan-kowalski
```

Serwer zwraca plik `.vcf` z polami `FN`, `N`, `ORG`, `TITLE`, `TEL`, `EMAIL`,
`URL`, `ADR`, `NOTE`, `PHOTO` (jeśli awatar jest adresem http/https) oraz
linkami http(s).

---

## 5. Panel

- lista wizytówek,
- edycja wszystkich pól,
- bezpośredni link do pobrania vCard,
- usuwanie.

---

## 6. Dane

```text
modo_vcards
```

Dezaktywacja niczego nie usuwa. Wtyczka nie prowadzi logów odwiedzin ani nie
zapisuje adresów IP.

---

## 7. Bezpieczeństwo

- CSRF w panelu,
- prepared statements,
- escaping całego wyjścia,
- walidacja URL-i (http/https, `/`, `uploads/`),
- plik vCard jest escapowany zgodnie z RFC 6350.

---

## 8. Inspiracja

- **VCard Pro** — **risingisland**, [repo](https://github.com/GetSimpleCMS-CE-plugins/plugin-VCardPro). Inspiracja funkcjonalna; implementacja dla Modo CMS została napisana od zera i nie kopiuje kodu oryginału.

---

## 9. Licencja

MIT — szczegóły w pliku [LICENSE](LICENSE).
