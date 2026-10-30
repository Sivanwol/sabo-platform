#!/usr/bin/env python3
"""Regenerate israel-cities-coords.csv from CBS national codes + public WGS84 lookup.

ponytail: WGS84 comes from arikw/israeli-localities (CBS ITM converted once upstream).
~80 rows in israel-cities.csv have no match (mostly Bedouin localities without public coords).
"""

from __future__ import annotations

import csv
import io
import urllib.request
from pathlib import Path

ARIKW_CSV = "https://raw.githubusercontent.com/arikw/israeli-localities/master/dist/localities.csv"
ROOT = Path(__file__).resolve().parents[1]
CITIES_CSV = ROOT / "database/seeders/data/israel-cities.csv"
OUT_CSV = ROOT / "database/seeders/data/israel-cities-coords.csv"


def main() -> None:
    with urllib.request.urlopen(ARIKW_CSV) as response:
        external = response.read().decode("utf-8-sig")
    by_id: dict[str, tuple[str, str, str]] = {}
    for row in csv.DictReader(external.splitlines()):
        code = row["id"].strip()
        lat = row["coordinates_wgs84_latitude"].strip()
        lng = row["coordinates_wgs84_longitude"].strip()
        name = row["name"].strip().strip('"')
        if lat and lng:
            by_id[code] = (name, lat, lng)

    text = CITIES_CSV.read_bytes().decode("cp1255", errors="replace")
    rows: list[dict[str, str]] = []
    for row in csv.DictReader(io.StringIO(text)):
        code = (row.get("סמל_ישוב") or "").strip()
        name = (row.get("שם_ישוב") or "").strip()
        if code not in by_id:
            continue
        _, lat, lng = by_id[code]
        rows.append({"name": name, "latitude": lat, "longitude": lng})

    with OUT_CSV.open("w", encoding="utf-8", newline="") as handle:
        writer = csv.DictWriter(handle, fieldnames=["name", "latitude", "longitude"])
        writer.writeheader()
        writer.writerows(rows)

    print(f"wrote {len(rows)} rows to {OUT_CSV}")


if __name__ == "__main__":
    main()
