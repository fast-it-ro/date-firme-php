# Date firme după CUI din ANAF, client PHP

Bibliotecă PHP fără dependențe pentru **datele unei firme după CUI**: denumire, Reg. Com., sediu social, cod CAEN, formă juridică, plătitor de TVA, TVA la încasare, split TVA, înregistrare în e-Factura, firmă inactivă sau radiată. Datele vin din serviciul public ANAF, prin [API-ul MentorSync](https://mentorsync.ro/date-firme) (cache de o zi, copie păstrată când ANAF nu răspunde).

Include și **verificarea cifrei de control a CUI-ului**, care merge fără cheie și fără internet.

*English: a dependency-free PHP client for Romanian company data by CUI (fiscal code) from ANAF, plus an offline CUI checksum validator. Needs a MentorSync API key for lookups.*

## Instalare

```bash
composer require mentorsync/date-firme
```

Necesită PHP 8.1+ cu extensiile curl și json.

## Folosire

```php
use MentorSync\DateFirme\{Client, Cui, DateFirmeException};

Cui::isValid('RO14399840');   // true, fără cheie și fără apel la rețea
Cui::normalize('RO 14.399.840'); // "14399840"

$firme = new Client('ms_...'); // cheia ta MentorSync

try {
    $firma = $firme->lookup('RO14399840');
    echo $firma['name'];            // DANTE INTERNATIONAL SA
    echo $firma['trade_register'];  // J2002000372404
    echo $firma['vat_code'];        // RO14399840 (cu RO doar pentru plătitorii de TVA)
    echo $firma['address']['city'];
    if ($firma['deleted'] || $firma['inactive']) { /* refuză factura */ }
    echo $firme->remainingThisMonth(); // căutări rămase luna aceasta
} catch (DateFirmeException $e) {
    // $e->error: invalid_cui, not_found, invalid_key, quota_exceeded, anaf_unavailable, too_many_requests, network_error
    echo $e->getMessage();
}
```

Un CUI cu cifra de control greșită este refuzat local, fără să consume o căutare. Câmpul `stale` este `true` când ANAF nu răspunde și primești ultima copie păstrată.

## Cheie API

Cheia se ia gratuit pe e-mail, de pe https://mentorsync.ro/date-firme#cheie: scrii adresa, deschizi linkul, copiezi cheia. O cheie are 100 de căutări pe lună.

## Alte variante

- Plugin WooCommerce care completează firma la checkout: [facturare-firma-cui-anaf](https://github.com/gondas33/facturare-firma-cui-anaf)
- Server MCP pentru asistenți AI: `https://api.mentorsync.ro/mcp`, în registrul MCP ca `ro.mentorsync/date-firme`

## Teste

```bash
composer test
```

Licență MIT.
