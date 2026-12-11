# Modo VCard

[Polska wersja](README.md)

**Digital business cards for Modo CMS 3.x**: contact details, social links,
avatar and **vCard 3.0** download. No CDN, no external services and no sharing
data with third parties.

Repository: [ModoCMS-Plugins/plugin-modo-vcard](https://github.com/ModoCMS-Plugins/plugin-modo-vcard)

☕ Support: [ko-fi.com/multicolorplugins](https://ko-fi.com/multicolorplugins)

---

## 1. Installation

1. Download the repository (**Code → Download ZIP**) or clone it.
2. Copy the **contents** into `plugins/modo-vcard/`:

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

3. Enable **Modo VCard** in **Plugins → Plugins**.
4. Open **Plugins → Modo VCard** and add your first card.
5. Clear the page cache if caching is enabled.

Requirements: PHP 8.0+, Modo CMS 3.0+.

---

## 2. Features

- cards with name, job title, company, phone, e-mail, website, address, bio and avatar,
- social links in `Label|URL` format,
- responsive card layout,
- **vCard 3.0** download (`Add to contacts`),
- active/disabled status,
- admin CRUD with a download link,
- PL/EN, no CDN and no Composer.

---

## 3. Shortcode

```text
[modo_vcard id="jan-kowalski"]
[modo_vcard slug="jan-kowalski" class="my-card"]
```

Template function:

```php
<?php echo modo_vcard('jan-kowalski'); ?>
```

---

## 4. vCard download

The `Add to contacts` link points to:

```text
/?modo_vcard=jan-kowalski
```

The server returns a `.vcf` file with `FN`, `N`, `ORG`, `TITLE`, `TEL`, `EMAIL`,
`URL`, `ADR`, `NOTE`, `PHOTO` (when the avatar is an http/https URL) and
http(s) links.

---

## 5. Admin

- card list,
- edit every field,
- direct vCard download link,
- delete.

---

## 6. Data

```text
modo_vcards
```

Deactivation removes nothing. The plugin keeps no visitor logs and stores no IP
addresses.

---

## 7. Security

- CSRF in the admin,
- prepared statements,
- escaped output,
- URL validation (http/https, `/`, `uploads/`),
- the vCard file is escaped according to RFC 6350.

---

## 8. Credits

- **VCard Pro** — **risingisland**, [repo](https://github.com/GetSimpleCMS-CE-plugins/plugin-VCardPro). Functional inspiration only; the Modo CMS implementation was written independently and does not copy the original code.

---

## 9. License

MIT — see [LICENSE](LICENSE).
