# 🧲 HűtőMágnes — Receptgyűjtemény, szezonális ajánló és külső receptkereső

**Szoftverfejlesztő és -tesztelő szakmai vizsgaremek**

A **HűtőMágnes** egy webes receptkezelő és okos keresőalkalmazás, amely egy helyen egyesíti a személyes kedvenc receptek tárolását, az évszaknak megfelelő és húsmentes receptötleteket, valamint a legnépszerűbb magyar gasztroportálok (SóBors, NoSalty, Street Kitchen, Mindmegette) célzott elérését a hűtőben található alapanyagok alapján.

---

## 👥 Készítők és feladatmegosztás

* **Ábel Tamás** — Rendszerarchitektúra, adatbázis-tervezés (`database/hutomagnes.sql`, `telepito.php`), adatbázis-kapcsolat (`config.php`), hitelesítés (`login.php`, `logout.php`) és alap backend / API műveletek (`index.php`, `api/`).
* **Ábel-Antal Ágnes** — Frontend felület, egységes navigáció (`nav.php`, `style.css`), reszponzív (mobil és táblagépes) kialakítás, valamint a funkcionális és reszponzív tesztelés lebonyolítása és dokumentálása.
* **Visnyánszki Dalma** — Külső receptkereső modul (`kereso.php`), hónap alapú szezonális ajánlórendszer (`ajanlott_receptek.php`), névjegy oldal (`nevjegy.php`), valamint a felhasználói kézikönyv összeállítása.

---

## 🛠️ Használt technológiák

* **Frontend:** HTML5, CSS3 (Flexbox, Grid, reszponzív `@media` szabályok), natív JavaScript (`fetch` REST API)
* **Backend:** PHP 8.3.28 (munkamenet-kezelés, bemenet-normalizálás, URL-kódolás, XSS-védelem, `password_verify()`)
* **Adatbázis:** MySQL 8.4.7 (`utf8mb4_hungarian_ci` / `utf8mb4`), phpMyAdmin 5.2.3
* **Szerverkörnyezet és verziókezelés:** WampServer, Apache, Git / GitHub

---

## 🚀 Telepítés és indítás helyi környezetben (WampServer)

1. Indítsd el a **WampServer** alkalmazást, és ellenőrizd, hogy az Apache és a MySQL szolgáltatás is fut.
2. Nyisd meg a **phpMyAdmin** felületet (`http://localhost/phpmyadmin`), hozz létre egy `hutomagnes` nevű adatbázist (`utf8mb4_hungarian_ci` illesztéssel), majd importáld a **`database/hutomagnes.sql`** fájlt, amely az alap `admin` fiókot is tartalmazza (vagy futtasd a `telepito.php` szkriptet).
3. Másold a projekt mappáját a WampServer `www` könyvtárába (pl. `C:\wamp64\www\receptek`).
4. Nyisd meg a böngészőben a következő címet:
   `http://localhost/receptek/login.php`

### 🔑 Belépés
A belépés a `hutomagnes.felhasznalok` táblában tárolt, hash-elt jelszavakkal (`password_verify()`) történik; a teszteléshez használható alap **`admin`** fiók (`id = 1`) már benne van a `database/hutomagnes.sql` dumpban.

> **Megjegyzés az elnevezésekhez:** A projekt fejlesztése korai szakaszban `receptek` munkanéven indult, a kanonikus adatbázis-dump azonban a **`database/hutomagnes.sql`**, a régi duplikált dumpok (`receptek_db.sql`, `hutomagnes_v2.sql`, `receptek.sql`) pedig ki lettek vezetve. Az alkalmazás és a `config.php` a `hutomagnes` adatbázist használja (`felhasznalok`, 10 oszlopos `receptek` és `kedvencek` táblákkal).

---

## 📁 A projekt mappaszerkezete

```text
receptek/
├── README.md                                          # Projekt áttekintés és telepítési útmutató
├── index.php                                          # Főoldal / Kedvenc receptek + fetch-es CRUD és felugró részletes nézet
├── ajanlott_receptek.php                              # Szezonális és húsmentes receptajánló
├── kereso.php                                         # Külső receptkereső alapanyagok alapján
├── nevjegy.php                                        # Névjegy és projektinformációk
├── login.php                                          # Bejelentkezési felület
├── logout.php                                         # Kijelentkezés
├── config.php                                         # Munkamenet és MySQLi adatbázis-kapcsolat
├── nav.php                                            # Védett oldalsávos / mobil navigáció
├── style.css                                          # Központi reszponzív stíluslap
├── telepito.php                                       # Adatbázis-telepítő segédszkript
├── api/                                               # REST / CRUD végpontok (receptek.php: GET/POST/PUT/DELETE, kedvencek.php)
├── img/                                               # Alkalmazásban használt képek
├── database/
│   ├── hutomagnes.sql                                 # Kanonikus exportált MySQL adatbázis-dump (seedelt admin fiókkal)
│   ├── adatbazis_tervezo (1).png                      # Adatbázis-tervező ábra 1
│   └── adatbazis_tervezo (2).png                      # Adatbázis-tervező ábra 2
└── docs/
    ├── HutoMagnes_Vizsgaremek_Dokumentacio.docx       # Szakmai és felhasználói dokumentáció
    ├── HutoMagnes_Teljes_Tesztelesi_Dokumentacio.docx # Tesztelési dokumentáció és javító kódok
    ├── HutoMagnes_Reszponziv_Teszteles.docx           # Mobilnézeti tesztjegyzőkönyv
    └── screenshots/                                   # Asztali és mobil képernyőképek