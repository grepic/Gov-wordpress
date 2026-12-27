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
| gov-accessibility | Kontrola obsahu při uložení (alt texty, nadpisy, odkazy, tabulky, iframe, PDF), report celého webu s týdenním skenem, fokus, skip link, prohlášení o přístupnosti | ano |
| gov-security | XML-RPC vypnuto, bezpečnostní hlavičky, HSTS, ochrana proti výčtu uživatelů, limit přihlášení | ano |
| gov-news | Novinky, tiskové zprávy, příběhy, veřejné vyhlášky | |
| gov-events | Kalendář akcí, kalendáře odborů (`?department=`), iCal, budoucí/minulé akce, Event schema | |
| gov-departments | Odbory a katalog služeb („Chci…“), dlaždice s ikonami na úvodní stránce `[gov_quick_links]`, kalendář odboru | |
| gov-directory | Adresář zaměstnanců, zastupitelů, nájemců, partnerů | |
| gov-documents | Knihovna dokumentů se stavem přístupnosti | |
| gov-meetings | Zasedání, programy, podklady, zápisy, záznamy | |
| gov-alerts | Výstražný banner s expirací | |
| gov-bids | Veřejné zakázky / RFP, automatické uzavření po termínu | |
| gov-faq, gov-jobs | FAQ a volná místa se structured data | |
| gov-maps | Mapa Leaflet + textový seznam, vložení ArcGIS | |
| gov-forms | Přístupné formuláře místo PDF, přílohy (fotky, PDF, Word do 10 MB, mimo veřejný web), souhrn chyb, antispam bez CAPTCHA, export CSV; žádosti občanů (311) posílá podle odpovědi na správný odbor, referenční číslo a stránka `/request-status` se stavem žádosti a e-mailem při změně, rezervace zařízení bez dvojí rezervace, limit míst pro registrace, návrhy akcí, firem a příběhů od veřejnosti jako koncept ke schválení, JSON API (i multipart se soubory) pro headless | |
| gov-search | Vyhledávání přes všechny typy, synonyma, doporučené výsledky, JSON API pro chatbota, llms.txt se službami, odbory, FAQ a novinkami, přehled hledaných a nenalezených výrazů | |
| gov-seo | Automatic titles, descriptions, canonical links, Open Graph and X cards, a share image made from the title, breadcrumbs and schema.org per content type, clean XML sitemap, a "Search and sharing" box to override; GovernmentOrganization schema | |
| gov-media | Alt text, title and caption filled in on upload (photo data, page, file name, optional AI), Media → To check list for alt text and video captions | |
| gov-performance | WebP or AVIF uploads, card and share image sizes, responsive sizes, caching headers, inlined small CSS, deferred scripts, no emoji scripts | |
| gov-analytics | GA4 se souhlasem (Consent Mode v2), odchozí odkazy, stahování | |
| gov-redirects | Přesměrování ze starého webu, import CSV, API pro headless frontend | |
| gov-workflow | Role autor odboru / schvalovatel, e-mail ke schválení, revize obsahu, automatické stažení obsahu k datu | |
| gov-portal | Obsah jen pro členy (portál rady, partneři) včetně jeho souborů: soubory se přesunou do zavřené složky a otevřou se jen po přihlášení, bez nastavení serveru; soubor, který používá i veřejná stránka, zůstane veřejný | |
| gov-tourism | Turistika: místa, itineráře, obce | |
| gov-econdev | Ekonomický rozvoj: volné pozemky a budovy, site selector, pobídky | |
| gov-newsletter | Odběr novinek s tématy, potvrzením e-mailem, odhlášením jedním klikem, exportem CSV a webhookem do GovDelivery/Mailchimpu; „Notify me“: po zveřejnění novinky, akce, zasedání nebo výstrahy pošle e-mail odběratelům tématu nebo předá zprávu nástroji pro SMS | |
| gov-multilingual | Překlady všech typů obsahu přes Polylang nebo WPML, přepínač jazyků, tlačítko Google Translate pro další jazyky (načte se až po kliknutí) | |
| gov-sso | Přihlášení zaměstnanců přes OpenID Connect (Entra ID, Okta, Google, Keycloak), PKCE, povolené domény, mapování skupin na role | |
| gov-portfolio | Firemní weby: projekty a případové studie | |
| gov-testimonials | Reference klientů, zobrazí se jen se souhlasem dané osoby | |
| gov-pricing | Ceník a tarify, doporučený tarif | |
| gov-facilities | Zařízení k pronájmu (altány, sály, hřiště): kapacita, vybavení, sazby, přístupnost, virtuální prohlídka, rezervační balíček PDF, obsazené termíny na stránce a v API, rezervace ke schválení s potvrzením e-mailem, nebo odkaz na rezervační systém | |
| gov-programs | Kurzy, tábory a programy: termíny, věk, cena, registrace s limitem míst | |
| gov-boards | Komise a výbory: členové, termíny zasedání, volná místa, přihláška, propojení se zasedáními | |
| gov-donations | Sbírky a dary pro neziskovky: cíl, vybraná částka, odkaz na Classy/Givebutter/PayPal, měsíční dar, sponzoři podle úrovně `[gov_sponsors]` | |
| gov-timeline | Historie a milníky jako přístupná časová osa | |
| gov-slides | Bannery na úvodní stránce, přístupný slideshow bez samovolného pohybu | |
| gov-social | Odkazy na sociální sítě a sdílení stránky bez sledovacích skriptů | |
| gov-gallery | Fotogalerie, videa, audio, orální historie a příběhy s přepisem, sbírky; příběhy od veřejnosti se zveřejní až se souhlasem | |
| gov-business | Adresář firem a nájemců: kategorie, vlastnictví (místní, menšinové, ženské, veteránské), adresa a jednotka, otevírací doba, mapa | |
| gov-stats | „Čísla“ na úvodní stránce `[gov_stats]` (obyvatelé, hektary parků) a ukazatele výkonu: cíl, trend, období, strategický cíl | |
| gov-capital-projects | Investiční projekty (CIP): stav, rozpočet, financování, termíny, % hotovo, dodavatel, mapa, průběžné zprávy; `/capital-projects/` | |
| gov-engagement | Připomínkování a zapojení veřejnosti („Get involved“): otevřené konzultace, termíny, průzkum, veřejné setkání, výsledky; `[gov_engagement]` | |
| gov-closures | Uzavírky silnic a chodníků: od–do, rozsah, objížďka, mapa; archiv ukazuje jen aktuální | |
| gov-volunteer | Dobrovolnické příležitosti: kdy, kde, kolik lidí, věk, dovednosti, přihlášení | |
| gov-lookup | „Co platí pro mou adresu“: den odvozu odpadu, recyklace, obvod a zastupitel, volební místnost; `[gov_lookup]`, `GET /wp-json/gov/v1/lookup?address=` | |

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
# další profily: small-town, large-city, public-authority-nonprofit, full
wp gov profile apply full              # všechno zapnout, pak vypnout, co web nepotřebuje
wp gov profile apply company-website   # firemní web
```

Nová zakázka = nový JSON v `gov-core/profiles/` (profily pro konkrétní zakázky držíme mimo veřejné repo).

### Ukázkový obsah a převod starého webu

```bash
wp gov demo wp-content/plugins/gov-core/demo/riverton.json   # zapne funkce a naplní web ukázkou (smyšlené město)
wp gov demo wp-content/plugins/gov-core/demo/riverton.json --remove
wp gov import-site https://www.stare-mesto.gov --limit=200 --dry-run   # stránky ze sitemap.xml jako koncepty + přesměrování
```

Formát ukázkového souboru je popsaný v `gov-core/includes/Demo.php` a stejný soubor načte i Drupal (`drush gov:demo`) a Next.js (`GOV_DEMO_FILE`).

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

## Designy

Šablona má 4 designy se stejným HTML. Přepínají se ve WordPressu v Vzhled → Editor → Styly (výchozí je v theme.json, další v styles/). Barvy a písma odpovídají Next.js šabloně a každý design splňuje kontrast WCAG 2.1 AA (tests/unit/DesignsTest.php).

## English

Modular starter for US public-sector websites. Every capability is its own plugin; a JSON tender profile
switches on exactly what a solicitation asks for.

- `gov-core`: declarative content model, feature switchboard, tender profiles, WP-CLI (`wp gov …`).
- `gov-*`: one plugin per feature (table above). `gov-accessibility` and `gov-security` are required.
- `gov-base`: accessible block theme; re-skin per client in `theme.json`.

Switch features in **wp-admin → Gov Site**, or `wp gov features enable|disable <slug>` and
`wp gov profile apply <id>`. Add a tender by dropping a JSON file into `gov-core/profiles/` (keep tender-specific profiles out of the public repo).

Demo content: `wp gov demo <file.json>` (format in `gov-core/includes/Demo.php`, sample `gov-core/demo/riverton.json`). Old site import: `wp gov import-site <url>` reads its sitemap, copies the main text of each page as a draft and adds a redirect from the old address.

Run locally with `docker compose up -d` or `ddev start`. Tests: `composer test:unit` (no database) and
`composer test:integration` (MySQL).
