# Gov Site – WordPress (Grepic)

Univerzální modulární šablona pro weby amerických měst, okresů a veřejných institucí.
Každá funkce je samostatný plugin a pro každou zakázku se zapne jen to, co zadání chce.

*English version below.*

## Jak to funguje

- **`gov-core`** – jádro: deklarativní model obsahu (typy obsahu, taxonomie, pole), přepínač funkcí, profily zakázek, WP-CLI.
- **`gov-*`** – jedna funkce = jeden plugin. Každý plugin si v `gov_core_init` nadeklaruje své typy obsahu a pole; jádro je zaregistruje s jednotnými, přístupnými a REST výchozími hodnotami.
- **`gov-base`** – přístupné blokové téma (barvy WCAG AA, viditelný fokus, skip link). Pro klienta se přebarví v `theme.json`.
- **Profily zakázek** – `wp-content/plugins/gov-core/profiles/*.json` říkají, které funkce daná zakázka potřebuje.

## Funkce

| Plugin | Co dělá | Povinný |
|---|---|---|
| gov-accessibility | Kontrola obsahu při uložení (alt texty, nadpisy, odkazy, tabulky, iframe, PDF), fokus, skip link, prohlášení o přístupnosti | ano |
| gov-security | XML-RPC vypnuto, bezpečnostní hlavičky, HSTS, ochrana proti výčtu uživatelů, limit přihlášení | ano |
| gov-news | Novinky, tiskové zprávy, příběhy, veřejné vyhlášky | |
| gov-events | Kalendář akcí, iCal, budoucí/minulé akce, Event schema | |
| gov-departments | Odbory a katalog služeb („Chci…“) | |
| gov-directory | Adresář zaměstnanců, zastupitelů, nájemců, partnerů | |
| gov-documents | Knihovna dokumentů se stavem přístupnosti | |
| gov-meetings | Zasedání, programy, podklady, zápisy, záznamy | |
| gov-alerts | Výstražný banner s expirací | |
| gov-bids | Veřejné zakázky / RFP, automatické uzavření po termínu | |
| gov-faq, gov-jobs | FAQ a volná místa se structured data | |
| gov-maps | Mapa Leaflet + textový seznam, vložení ArcGIS | |
| gov-forms | Přístupné formuláře místo PDF, souhrn chyb, antispam bez CAPTCHA, export CSV; žádosti občanů (311) posílá podle odpovědi na správný odbor, limit míst pro registrace, návrhy akcí a výpisů od veřejnosti jako koncept ke schválení, JSON API pro headless | |
| gov-search | Vyhledávání přes všechny typy, synonyma, doporučené výsledky, JSON API pro chatbota, llms.txt, přehled hledaných a nenalezených výrazů | |
| gov-seo | Meta, Open Graph, GovernmentOrganization schema | |
| gov-analytics | GA4 se souhlasem (Consent Mode v2), odchozí odkazy, stahování | |
| gov-redirects | Přesměrování ze starého webu, import CSV, API pro headless frontend | |
| gov-workflow | Role autor odboru / schvalovatel, e-mail ke schválení, revize obsahu, automatické stažení obsahu k datu | |
| gov-portal | Obsah jen pro členy (portál rady, partneři) | |
| gov-tourism | Turistika: místa, itineráře, obce | |
| gov-econdev | Ekonomický rozvoj: volné pozemky a budovy, site selector, pobídky | |
| gov-newsletter | Odběr novinek s tématy, potvrzením e-mailem, odhlášením jedním klikem, exportem CSV a webhookem do GovDelivery/Mailchimpu; „Notify me“: po zveřejnění novinky, akce, zasedání nebo výstrahy pošle e-mail odběratelům tématu nebo předá zprávu nástroji pro SMS | |
| gov-multilingual | Překlady všech typů obsahu přes Polylang nebo WPML, přepínač jazyků, tlačítko Google Translate pro další jazyky (načte se až po kliknutí) | |
| gov-sso | Přihlášení zaměstnanců přes OpenID Connect (Entra ID, Okta, Google, Keycloak), PKCE, povolené domény, mapování skupin na role | |
| gov-portfolio | Firemní weby: projekty a případové studie | |
| gov-testimonials | Reference klientů, zobrazí se jen se souhlasem dané osoby | |
| gov-pricing | Ceník a tarify, doporučený tarif | |
| gov-facilities | Zařízení k pronájmu (altány, sály, hřiště): kapacita, vybavení, sazby, přístupnost, rezervační formulář nebo odkaz na rezervační systém | |
| gov-programs | Kurzy, tábory a programy: termíny, věk, cena, registrace s limitem míst | |
| gov-boards | Komise a výbory: členové, termíny zasedání, volná místa, přihláška, propojení se zasedáními | |
| gov-donations | Sbírky a dary pro neziskovky: cíl, vybraná částka, odkaz na Classy/Givebutter/PayPal | |
| gov-timeline | Historie a milníky jako přístupná časová osa | |
| gov-slides | Bannery na úvodní stránce, přístupný slideshow bez samovolného pohybu | |
| gov-social | Odkazy na sociální sítě a sdílení stránky bez sledovacích skriptů | |

Seznam funkcí vychází z četnosti požadavků v aktuálních amerických zakázkách na weby měst a institucí.

## Zapnutí a vypnutí funkcí

V administraci: **Gov Site** → zapnout/vypnout funkci nebo „Apply profile“.

Přes WP-CLI:

```bash
wp gov features list
wp gov features enable gov-events gov-meetings
wp gov features disable gov-jobs
wp gov profile list
wp gov profile apply municipal-standard --dry-run
wp gov profile apply municipal-standard
wp gov profile apply full              # všechno zapnout, pak vypnout, co web nepotřebuje
wp gov profile apply company-website   # firemní web
```

Nová zakázka = nový JSON v `gov-core/profiles/` (profily pro konkrétní zakázky držíme mimo veřejné repo).

## Lokální vývoj

```bash
docker compose up -d                 # http://localhost:8080
docker compose run --rm cli wp core install --url=localhost:8080 --title="Gov Site" --admin_user=admin --admin_password=change-me --admin_email=you@example.com
docker compose run --rm cli wp plugin activate gov-core
docker compose run --rm cli wp gov profile apply municipal-default
```

Nebo `ddev start`.

## Testy

```bash
composer install
composer test:unit                   # bez databáze
composer test:integration            # potřebuje MySQL/MariaDB (viz tests/wp-tests-config.php)
```

CI (GitHub Actions) spouští lint na PHP 8.1–8.3, unit testy, integrační testy s MySQL a WordPress Coding Standards.

---

## English

Modular starter for US public-sector websites. Every capability is its own plugin; a JSON tender profile
switches on exactly what a solicitation asks for.

- `gov-core`: declarative content model, feature switchboard, tender profiles, WP-CLI (`wp gov …`).
- `gov-*`: one plugin per feature (table above). `gov-accessibility` and `gov-security` are required.
- `gov-base`: accessible block theme; re-skin per client in `theme.json`.

Switch features in **wp-admin → Gov Site**, or `wp gov features enable|disable <slug>` and
`wp gov profile apply <id>`. Add a tender by dropping a JSON file into `gov-core/profiles/` (keep tender-specific profiles out of the public repo).

Run locally with `docker compose up -d` or `ddev start`. Tests: `composer test:unit` (no database) and
`composer test:integration` (MySQL).
