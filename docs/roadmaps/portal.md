# Roadmap für das OZ Plugin Portal

Die [Projektspezifikation](../../PROJECT_SPEC.md) führt die fachlichen
Anforderungen. Der [aktive Plan](../active/initialisierung.md) hält den aktuellen
Umfang und die Validierung fest. Das Portal ist vom Root-Checkout unabhängig.

| Meilenstein | Abhängigkeit | Arbeit und Akzeptanz |
| --- | --- | --- |
| M0 · Erkundung | Quellzugang, Hostingzugang, Plugin-Owner | Manager-Navigation und repräsentative Release-Konventionen prüfen. Produktions-Hosts, PHP-Webruntime, Schreibrechte, Rewrite und private Pfade bestätigen. Öffentliche Repository-Allowlist und Slugs mit Ownern festlegen. |
| M1 · Katalog | Gemeinsamer API-Vertrag | PHP liefert Liste und Detail als JSON. Vue zeigt Suche, PrimeVue-Navigation und Übersicht. Beispiele sind opt-in. Lade-, Leer-, Fehler- und 404-Zustände sowie direkte Routen funktionieren lokal. Lint, Typprüfung, Tests und Build bestehen. |
| M2 · Dokumentation | Bestätigte Allowlist und Inhaltsvertrag | Übersicht, Installation und README aus dem dynamisch ermittelten Default-Branch abrufen. Metadaten-Schema, Abhängigkeits-Slugs und Fallbacks validieren. Markdown und relative URLs sicher rendern. Fünf Unterseiten und mobile Navigation prüfen. |
| M3 · Releases und Patch Notes | Repository- und Tag-Konventionen aus M0, GitHub-Transport aus M2 | Publizierte Releases, Release Notes und ausschließlich echte Asset-Links paginieren. Stabile Version von Prereleases unterscheiden. Installation zeigt belegte Kompatibilität oder einen explizit unbekannten Stand. Patch Notes nach Tag-Grenzen ausgeben und Initialrelease, fehlende Tags, Merges sowie umfangreiche Historien mit Fixtures prüfen. |
| M4 · Cache und Refresh | Geprüfte Persistenz auf STRATO, M2/M3-Datenpfade | Normalisierte GitHub-Daten mit TTL, ETags und letztem gültigem Stand speichern. Parallele Aktualisierungen koordinieren. Projektbezogenen signierten Refresh mit Replay-Schutz und Limits prüfen. Workflow-Anpassungen separat delegieren. |
| M5 · Betriebsfreigabe | M0–M4, explizite Produktionsfreigabe | Artefakte lokal bauen, Schutz privater Pfade, HTTPS, Deep Links, Cache und Refresh testen. Barrierefreiheit, Sicherheitsfälle und Ausfallverhalten abnehmen. Backup, Upload-Vorschau, Integritätsprüfung und Rollback für Vue und PHP dokumentieren und erproben. |

M2 und M3 benötigen früh einen begrenzten und per Fixtures prüfbaren
GitHub-Transport. Der öffentliche Betrieb mit GitHub-Daten setzt M4 voraus.
Die Freigabe in M5 erfolgt nach einem eigenen Auftrag.
