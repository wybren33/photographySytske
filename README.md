# Sytske Puister Fotografie

Website met besloten online fotocollecties. Klanten openen hun collectie via een persoonlijke link en een wachtwoord; Sytske beheert collecties en foto's via het dashboard.

## Lokaal ontwikkelen

```sh
composer install
npm install && npm run build
cp .env.example .env && php artisan key:generate
php artisan migrate --seed
php artisan serve
```

De seeder maakt lokaal het testaccount **test@example.com** met wachtwoord **admin** aan (opnieuw draaien zet het wachtwoord terug). In productie doet de seeder niets: daar maak je een account aan met `php artisan admin:create`.

Na een `git pull` zijn steeds dezelfde stappen nodig:

```sh
composer install
npm install && npm run build
php artisan migrate
```

## Beveiligingsheaders

Elke pagina krijgt beveiligingsheaders uit `app/Http/Middleware/SecurityHeaders.php`. De browser voert daardoor alleen eigen scripts uit. Zet je zelf een `<script>` in een pagina, geef het dan `nonce="{{ Vite::cspNonce() }}"` mee. Attributen zoals `onclick="..."` werken niet, en een extern script, lettertype of ingesloten video moet eerst in dat bestand worden toegestaan.

## Productie publiceren

1. Zorg voor PHP met de extensies `fileinfo`, `gd`, `exif`, `pdo_mysql`, `mbstring`, `openssl` en `session`.
2. Gebruik PHP 8.3 of hoger.
3. Kopieer `.env.example` naar `.env` en vul `APP_URL` (met `https://`), `APP_KEY` en de productie-database in.
4. Zet `APP_ENV=production`, `APP_DEBUG=false` en `LOG_LEVEL=warning`; het voorbeeldbestand staat op lokale ontwikkeling.
5. Installeer dependencies met `composer install --no-dev --optimize-autoloader`.
6. Voer `php artisan migrate --force` uit.
7. Voer `php artisan optimize` en `npm run build` uit.
8. Zet de webserver-root op de map `public` en geef `storage` en `bootstrap/cache` schrijfrechten.
9. Foto's mogen maximaal 25 MB per bestand zijn. Zet `upload_max_filesize` en `post_max_size` in PHP minstens zo hoog (bij eigen hosting bijvoorbeeld via een `public/.user.ini`, die niet in Git staat).
   Uploads worden gecontroleerd op echte inhoud, verborgen programmacode, beschadiging en afmetingen (maximaal 100 megapixel). Dezelfde foto kan maar één keer in een collectie.
10. Maak een beheerdersaccount aan met `php artisan admin:create jouw@email.nl` (registreren via de site is uitgeschakeld).
11. Maak thumbnails voor foto's die al geüpload waren: `php artisan media:thumbnails`.

Klantcollecties worden niet publiek opgesomd. Deel vanuit het dashboard de persoonlijke collectie-link en stuur het wachtwoord via een apart kanaal.

## E-mail (wachtwoord vergeten)

Lokaal staat `MAIL_MAILER=log`: mails worden dan alleen in `storage/logs/laravel.log` gezet. In productie moet je een echte maildienst instellen, anders werkt "Wachtwoord vergeten" niet. Met een mailbox bij Strato zet je in de Cloud-environment variables bijvoorbeeld:

```
MAIL_MAILER=smtp
MAIL_HOST=smtp.strato.com
MAIL_PORT=465
MAIL_ENCRYPTION=ssl
MAIL_USERNAME=info@jouw-domein.nl
MAIL_PASSWORD=wachtwoord-van-die-mailbox
MAIL_FROM_ADDRESS=info@jouw-domein.nl
MAIL_FROM_NAME="Sytske Puister Fotografie"
```

Kom je toch niet meer binnen, dan zet je een nieuw wachtwoord met `php artisan admin:create jouw@email.nl --password="..."`.

## Laravel Cloud

Na het koppelen van deze GitHub-repository aan Laravel Cloud moeten de volgende eenmalige instellingen in de Cloud-environment worden gedaan:

1. Koppel een Laravel MySQL- of PostgreSQL-database. SQLite is op Laravel Cloud niet beschikbaar.
2. Koppel een object-storage bucket met zichtbaarheid **Private** (de foto's gaan altijd via de app met wachtwoordcontrole) en zet hem als default disk. Laravel Cloud injecteert dan `FILESYSTEM_DISK` en de bijbehorende S3-gegevens; uploads worden daardoor persistent opgeslagen.
3. Voeg deze build commands toe:

   ```sh
   composer install --no-dev
   npm ci --audit false
   npm run build
   php artisan optimize
   ```

4. Voeg dit deploy command toe:

   ```sh
   php artisan migrate --force
   ```

5. Stel in de environment variables minimaal `APP_KEY`, `APP_URL`, `APP_ENV=production`, `APP_DEBUG=false` en `LOG_LEVEL=warning` in. Cloud levert de database- en bucketvariabelen na het koppelen.

Na de eerste deploy: open in Cloud de Commands-console en voer `php artisan admin:create jouw@email.nl --password="een-sterk-wachtwoord"` uit (de console is niet interactief). Heb je al foto's geüpload, voer dan ook `php artisan media:thumbnails` uit.

De applicatie gebruikt lokaal de `local` filesystem-disk, maar gebruikt op Cloud automatisch de door de bucket ingestelde disk. De media-route blijft de toegangscontrole voor privécollecties toepassen.
