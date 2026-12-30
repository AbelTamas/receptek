<?php
$mysqli = new mysqli('localhost', 'root', '');
if ($mysqli->connect_error) {
    die('Hiba a csatlakozáskor: ' . $mysqli->connect_error);
}
$mysqli->set_charset('utf8mb4');

$queries = [
    "CREATE DATABASE IF NOT EXISTS `hutomagnes` CHARACTER SET utf8mb4 COLLATE utf8mb4_hungarian_ci",
    "USE `hutomagnes`",
    "CREATE TABLE IF NOT EXISTS `felhasznalok` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `felhasznalonev` VARCHAR(50) COLLATE utf8mb4_hungarian_ci NOT NULL,
        `jelszo_hash` VARCHAR(255) COLLATE utf8mb4_hungarian_ci NOT NULL,
        `szerep` ENUM('admin', 'user') COLLATE utf8mb4_hungarian_ci NOT NULL DEFAULT 'user',
        `letrehozva` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uq_felhasznalonev` (`felhasznalonev`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_hungarian_ci",
    "CREATE TABLE IF NOT EXISTS `receptek` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `felhasznalo_id` INT UNSIGNED DEFAULT NULL,
        `cim` VARCHAR(180) COLLATE utf8mb4_hungarian_ci NOT NULL,
        `szerzo` VARCHAR(150) COLLATE utf8mb4_hungarian_ci NOT NULL,
        `evszak` ENUM('tavasz', 'nyar', 'osz', 'tel') COLLATE utf8mb4_hungarian_ci NOT NULL,
        `husmentes` TINYINT(1) NOT NULL DEFAULT 0,
        `leiras` TEXT COLLATE utf8mb4_hungarian_ci NOT NULL,
        `hozzavalok` TEXT COLLATE utf8mb4_hungarian_ci NOT NULL,
        `elkeszites` TEXT COLLATE utf8mb4_hungarian_ci NOT NULL,
        `letrehozva` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `idx_evszak` (`evszak`),
        KEY `idx_husmentes` (`husmentes`),
        KEY `idx_felhasznalo_id` (`felhasznalo_id`),
        CONSTRAINT `fk_receptek_felhasznalo`
            FOREIGN KEY (`felhasznalo_id`) REFERENCES `felhasznalok` (`id`)
            ON DELETE SET NULL ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_hungarian_ci",
    "CREATE TABLE IF NOT EXISTS `kedvencek` (
        `felhasznalo_id` INT UNSIGNED NOT NULL,
        `recept_id` INT UNSIGNED NOT NULL,
        `mentve` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`felhasznalo_id`, `recept_id`),
        KEY `idx_kedvencek_recept` (`recept_id`),
        CONSTRAINT `fk_kedvencek_felhasznalo`
            FOREIGN KEY (`felhasznalo_id`) REFERENCES `felhasznalok` (`id`)
            ON DELETE CASCADE ON UPDATE CASCADE,
        CONSTRAINT `fk_kedvencek_recept`
            FOREIGN KEY (`recept_id`) REFERENCES `receptek` (`id`)
            ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_hungarian_ci",
];

foreach ($queries as $sql) {
    if (!$mysqli->query($sql)) {
        die('SQL hiba: ' . $mysqli->error);
    }
}

// Alap admin felhasználó létrehozása, ha még nem létezik
$adminUser = 'admin';
$adminHash = password_hash('Hutomagnes123', PASSWORD_DEFAULT);

$stmt = $mysqli->prepare(
    "INSERT IGNORE INTO `felhasznalok` (`felhasznalonev`, `jelszo_hash`, `szerep`) VALUES (?, ?, 'admin')"
);
$stmt->bind_param('ss', $adminUser, $adminHash);
$stmt->execute();
$stmt->close();

echo "<h1 style='color: green;'>Siker! A hutomagnes adatbázis és a táblák készen állnak.</h1>";
echo "<p><a href='login.php'>Tovább a bejelentkezéshez</a></p>";
```[cite: 10]

---

### 2. `database/hutomagnes.sql` — a cserélendő `felhasznalok` rész

A dump többi része (a `kedvencek` és a 27 recept `INSERT` sora) változatlan marad; csak a `felhasznalok` alatti `INSERT` sort kell frissíteni a WampServer PHP-jával frissen legenerált `Hutomagnes123` hash-re[cite: 11]:

```bash
php -r "echo password_hash('Hutomagnes123', PASSWORD_DEFAULT) . PHP_EOL;"