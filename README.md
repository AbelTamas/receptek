# 🧲 HűtőMágnes — Receptgyűjtemény, szezonális ajánló és külső receptkereső

**Szoftverfejlesztő és -tesztelő szakmai vizsgaremek**

A **HűtőMágnes** egy webes receptkezelő és okos keresőalkalmazás, amely egy helyen egyesíti a személyes kedvenc receptek tárolását, az évszaknak megfelelő és húsmentes receptötleteket, valamint a legnépszerűbb magyar gasztroportálok (SóBors, NoSalty, Street Kitchen, Mindmegette) célzott elérését a hűtőben található alapanyagok alapján.

---

## 👥 Készítők és feladatmegosztás

* **Ábel Tamás** — Rendszerarchitektúra, adatbázis-tervezés (`receptek_db.sql`, `telepito.php`), adatbázis-kapcsolat (`config.php`), hitelesítés (`login.php`, `logout.php`) és alap backend műveletek (`index.php`).
* **Ábel-Antal Ágnes** — Frontend felület, egységes navigáció (`nav.php`, `style.css`), reszponzív (mobil és táblagépes) kialakítás, valamint a funkcionális és reszponzív tesztelés lebonyolítása és dokumentálása.
* **Visnyánszki Dalma** — Külső receptkereső modul (`kereso.php`), hónap alapú szezonális ajánlórendszer (`ajanlott_receptek.php`), névjegy oldal (`nevjegy.php`), valamint a felhasználói kézikönyv összeállítása.

---

## 🛠️ Használt technológiák

* **Frontend:** HTML5, CSS3 (Flexbox, Grid, reszponzív `@media` szabályok), natív JavaScript
* **Backend:** PHP 8.3.28 (munkamenet-kezelés, bemenet-normalizálás, URL-kódolás, XSS-védelem)
* **Adatbázis:** MySQL 8.4.7 (`utf8mb4_unicode_ci`), phpMyAdmin 5.2.3
* **Szerverkörnyezet és verziókezelés:** WampServer, Apache, Git / GitHub

---

## 🚀 Telepítés és indítás helyi környezetben (WampServer)

1. Indítsd el a **WampServer** alkalmazást, és ellenőrizd, hogy az Apache és a MySQL szolgáltatás is fut.
2. Nyisd meg a **phpMyAdmin** felületet (`http://localhost/phpmyadmin`), hozz létre egy `hutomagnes` nevű adatbázist (`utf8mb4_unicode_ci` illesztéssel), majd importáld a `database/receptek_db.sql` fájlt (vagy futtasd a `telepito.php` szkriptet).
3. Másold a projekt mappáját a WampServer `www` könyvtárába (pl. `C:\wamp64\www\hutomagnes`).
4. Nyisd meg a böngészőben a következő címet:
   `http://localhost/hutomagnes/login.php`

### 🔑 Teszt belépési adatok
* **Felhasználónév:** `admin`
* **Jelszó:** `admin123`

> **Megjegyzés az elnevezésekhez:** A projekt fejlesztése `receptek` munkanéven (`receptek_db` adatbázissal) indult, majd a funkciók bővülésével kapta meg a végleges **HűtőMágnes** (`hutomagnes`) elnevezést. Emiatt a projektmappa neve `receptek`, az adatbázis-export fájl neve pedig `database/receptek_db.sql`, míg az adatbázis-kapcsolat (`config.php`) már a `hutomagnes` adatbázisnévre hivatkozik.
---

## 📁 A projekt mappaszerkezete

```text
hutomagnes/
├── README.md                                          # Projekt áttekintés és telepítési útmutató
├── index.php                                          # Főoldal / Kedvenc receptek + felugró részletes nézet
├── ajanlott_receptek.php                              # Szezonális és húsmentes receptajánló
├── kereso.php                                         # Külső receptkereső alapanyagok alapján
├── nevjegy.php                                        # Névjegy és projektinformációk
├── login.php                                          # Bejelentkezési felület
├── logout.php                                         # Kijelentkezés
├── config.php                                         # Munkamenet és MySQLi adatbázis-kapcsolat
├── nav.php                                            # Védett oldalsávos / mobil navigáció
├── style.css                                          # Központi reszponzív stíluslap
├── telepito.php                                       # Adatbázis-telepítő segédszkript
├── img/                                               # Alkalmazásban használt képek
├── database/
│   ├── receptek_db.sql                                # Exportált MySQL adatbázis (dump)
│   └── adatbazis_tervezo.png                          # phpMyAdmin Tervező (Designer) ábra
└── docs/
    ├── HutoMagnes_Vizsgaremek_Dokumentacio.docx       # Szakmai és felhasználói dokumentáció
    ├── HutoMagnes_Teljes_Tesztelesi_Dokumentacio.docx # Tesztelési dokumentáció és javító kódok
    ├── HutoMagnes_Reszponziv_Teszteles.docx           # Mobilnézeti tesztjegyzőkönyv
    └── screenshots/                                   # Asztali és mobil képernyőképek