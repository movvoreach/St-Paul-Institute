# Cambodia administrative divisions

Used by the address picker (`resources/views/partials/address-field.blade.php`).

- `admin.json` – provinces (`p`), districts by province code (`d`), communes by district code (`c`).
  Each row is `[code, Khmer name, English name]`.
- `villages/NN.json` – villages of province `NN`, grouped by commune code; loaded on demand.

Source: NCDD Cambodia Gazetteer (Oct 2024: 25 provinces, 210 districts, 1,652 communes,
14,570 villages) via Open Development Cambodia
<https://data.opendevelopmentmekong.net/dataset/cambodia-gazetteer>, packaged by
<https://github.com/SothiKhorn019/cambodia-gazetteer-js> (MIT). The upstream data publisher
lists its licence as "not specified".
