# Maho China Administrative Regions

Four-level Chinese address cascade for Maho: **province > city > district/county > town/street**.

Version 1.0.0. The module is a local Maho module. It stores the tree by national administrative division code (`adcode`), supports variable depth (municipalities, cities without districts, province-administered counties), and validates the address chain on the server.

## What it does

- Adds **System > Manage Directory > China Administrative Regions** with a grid and edit form.
- Imports a JSON tree or list, or CSV, with dry-run and update options.
- Creates or updates the core province row in `directory_country_region` for each level 1 node, so `region_id` stays a real Maho region.
- Adds the address fields:
  - `district` on customer address EAV, quote address and order address.
  - `town` on customer address EAV, quote address and order address.
  - `cn_region_id` on customer address EAV, quote address and order address, pointing to the selected leaf node.
- Replaces the country/state/city inputs with a four-level cascade when the country is CN on:
  - checkout billing and shipping forms.
  - customer address new/edit forms.
- Keeps the original `region_id` and `city` fields, and adds `district`, `town` and `cn_region_id`. With `require_cn_region` off, a form without JavaScript still submits its text fields.
- Validates the address on the server through `customer_address_validation_after`:
  - the leaf node exists;
  - it has no children;
  - the province matches `region_id`;
  - city, district and town match the node names.
- Supports a free-text fallback for non-CN countries. Nothing changes outside the configured country.

## Data model

`directory_cn_region`:

| Column | Purpose |
| --- | --- |
| `region_node_id` | Tree node primary key |
| `parent_id` | Parent node, self foreign key, `ON DELETE CASCADE` |
| `region_id` | Core `directory_country_region.region_id` for a level 1 province |
| `level` | 1 province, 2 prefecture, 3 county/district, 4 township/street |
| `adcode` | National administrative division code, unique, 6 to 12 digits |
| `name` | Full name |
| `short_name` | Optional short name |
| `status` | 1 enabled, 0 disabled |
| `sort_order` | Display order within the same parent |
| `created_at`, `updated_at` | UTC timestamps |

## Install

1. Enable the module in `app/etc/modules/Maho_ChinaRegions.xml`.
2. Run:

```bash
composer dump-autoload
./maho migrate
./maho cache:flush
```

3. Import real data:

```bash
./maho china-regions:import /path/to/china_regions.json
./maho china-regions:import /path/to/china_regions.csv --dry-run
./maho china-regions:import /path/to/china_regions.csv --update
```

A sample file is at `app/code/local/Maho/ChinaRegions/data/sample/china_regions.json`.

## Import formats

JSON: a list of rows or a nested tree with `children`.

```json
[
  {
    "adcode": "440000",
    "name": "广东省",
    "level": 1,
    "children": [
      {
        "adcode": "440300",
        "name": "深圳市",
        "level": 2,
        "children": [
          {
            "adcode": "440305",
            "name": "南山区",
            "level": 3,
            "children": [
              { "adcode": "440305001", "name": "南头街道", "level": 4 }
            ]
          }
        ]
      }
    ]
  }
]
```

CSV header:

```text
adcode,name,parent_adcode,level,short_name,status,sort_order
```

Rows are processed by level, so a child must follow its parent or exist already. Existing rows are skipped unless `--update` or the admin "Update existing regions" checkbox is used.

## Configuration

Under **Stores > Configuration > City & Region Manager** or the module's config section `chinaregions/general`:

- `enabled`: turn the front-end cascade on or off.
- `country_id`: country that uses the cascade, default `CN`.
- `require_cn_region`: require a valid leaf for CN addresses, default 1.

## Tests

```bash
vendor/bin/pest tests/Backend/Integration/ChinaRegions/RegionServiceTest.php
```

The test covers import, path lookup, idempotent import, update mode, duplicate and parent validation, delete protection, core region mapping and address validation.

## Limits

- The import does not ship the full national dataset. Use the annual data of the National Bureau of Statistics or a licensed dataset and import it with `china-regions:import`.
- The front-end cascade enhances the standard checkout and customer address forms. A custom theme that replaces those templates must keep the `country`, `region_id` and `city` field IDs, or adjust `public/js/maho/chinaregions/cascade.js`.
- Province names are mirrored to `directory_country_region` with a two-digit code. The rest of the hierarchy lives in `directory_cn_region`.
- A node with children cannot be deleted. Delete or move the children first.
- Data is global; there is no per-store city list.
