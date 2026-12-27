<?php
require_once 'config.php';

$elerheto_evszakok = ['tavasz', 'nyar', 'osz', 'tel'];
$kivalasztott_evszak = isset($_GET['evszak']) && in_array($_GET['evszak'], $elerheto_evszakok, true)
    ? $_GET['evszak']
    : 'mind';

if ($kivalasztott_evszak !== 'mind') {
    $stmt = $conn->prepare("SELECT id, cim, szerzo, evszak, husmentes, leiras, hozzavalok, elkeszites FROM receptek WHERE evszak = ? ORDER BY id ASC");
    $stmt->bind_param("s", $kivalasztott_evszak);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $sql = "SELECT id, cim, szerzo, evszak, husmentes, leiras, hozzavalok, elkeszites FROM receptek ORDER BY id ASC";
    $result = $conn->query($sql);
}

$receptek = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $row['id'] = (int)$row['id'];
        $row['husmentes'] = (int)$row['husmentes'];
        $receptek[] = $row;
    }
}

$kedvencIds = [];
if (isset($_SESSION['user_id'])) {
    $uid = (int)$_SESSION['user_id'];
    $favStmt = $conn->prepare("SELECT recept_id FROM kedvencek WHERE felhasznalo_id = ?");
    $favStmt->bind_param("i", $uid);
    $favStmt->execute();
    $favRes = $favStmt->get_result();
    while ($f = $favRes->fetch_assoc()) {
        $kedvencIds[(int)$f['recept_id']] = true;
    }
    $favStmt->close();
}
?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HűtőMágnes - Receptgyűjtemény</title>
    <link rel="stylesheet" href="style.css">
    <style>
        main.container {
            flex: 1;
            min-width: 0;
            padding: 32px 24px;
        }
        .season-filter {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin: 16px 0 24px;
        }
        .season-btn {
            display: inline-block;
            padding: 8px 14px;
            border-radius: 6px;
            text-decoration: none;
            background: #f0f0f0;
            color: #222;
            font-weight: 600;
            border: 1px solid #d5d5d5;
        }
        .season-btn.active {
            background: #2c6e49;
            color: #fff;
            border-color: #2c6e49;
        }
        .recipe-card {
            cursor: pointer;
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }
        .recipe-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        }
        .card-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 10px;
        }
        .open-recipe-btn,
        .fav-toggle-btn {
            padding: 8px 12px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.9rem;
        }
        .open-recipe-btn {
            background: #2c6e49;
            color: #fff;
        }
        .fav-toggle-btn {
            background: #f3ece4;
            color: #3d2c24;
            border: 1px solid #cbb9a8;
        }
        .fav-toggle-btn.is-fav {
            background: #d95d39;
            color: #fff;
            border-color: #d95d39;
        }
        .recipe-modal-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.55);
            z-index: 1000;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }
        .recipe-modal-backdrop.open {
            display: flex;
        }
        .recipe-modal {
            background: #fff;
            color: #222;
            max-width: 680px;
            width: 100%;
            max-height: 88vh;
            overflow-y: auto;
            border-radius: 10px;
            padding: 24px;
            box-shadow: 0 12px 32px rgba(0, 0, 0, 0.25);
            position: relative;
        }
        .recipe-modal-close {
            position: absolute;
            top: 14px;
            right: 16px;
            width: auto;
            padding: 4px 8px;
            background: transparent;
            border: none;
            font-size: 1.5rem;
            line-height: 1;
            cursor: pointer;
            color: #444;
        }
        .recipe-modal-close:hover {
            background: transparent;
            color: #000;
        }
        .recipe-modal-meta {
            font-size: 0.9rem;
            color: #555;
            margin-bottom: 14px;
        }
        .recipe-modal h4 {
            margin: 16px 0 6px;
        }
        .recipe-text-block {
            white-space: pre-line;
            line-height: 1.5;
        }

        @media (max-width: 768px) {
            body {
                flex-direction: column;
                overflow-x: hidden;
            }
            .sidebar {
                width: 100%;
            }
            .nav-links {
                display: flex;
                flex-direction: column;
                gap: 12px;
            }
            .nav-links li:last-child,
            .menu-kilepes {
                margin-top: 8px;
            }
            .nav-links li a:hover {
                transform: none;
            }
            main.container {
                padding: 20px 16px;
            }
            .recipe-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 420px) {
            .nav-links {
                gap: 10px;
            }
        }
    </style>
</head>
<body>
    <?php include 'nav.php'; ?>
    <main class="container">
        <h1>Kedvenc receptek</h1>
        <p>Üdvözöljük a Receptgyűjteményben! Kattints bármelyik receptre a hozzávalók és az elkészítés megtekintéséhez.</p>

        <div class="season-filter" aria-label="Évszak szerinti szűrés">
            <a class="season-btn <?php echo $kivalasztott_evszak === 'mind' ? 'active' : ''; ?>" href="?">Mind</a>
            <a class="season-btn <?php echo $kivalasztott_evszak === 'tavasz' ? 'active' : ''; ?>" href="?evszak=tavasz">Tavasz</a>
            <a class="season-btn <?php echo $kivalasztott_evszak === 'nyar' ? 'active' : ''; ?>" href="?evszak=nyar">Nyár</a>
            <a class="season-btn <?php echo $kivalasztott_evszak === 'osz' ? 'active' : ''; ?>" href="?evszak=osz">Ősz</a>
            <a class="season-btn <?php echo $kivalasztott_evszak === 'tel' ? 'active' : ''; ?>" href="?evszak=tel">Tél</a>
        </div>

        <div class="recipe-grid">
            <?php if (!empty($receptek)): ?>
                <?php foreach ($receptek as $index => $row): ?>
                    <?php $isFav = isset($kedvencIds[(int)$row['id']]); ?>
                    <div class="recipe-card" data-index="<?php echo (int)$index; ?>">
                        <h3><?php echo htmlspecialchars($row['cim'], ENT_QUOTES, 'UTF-8'); ?></h3>
                        <p><?php echo htmlspecialchars($row['leiras'], ENT_QUOTES, 'UTF-8'); ?></p>
                        <small>
                            Szerző: <?php echo htmlspecialchars($row['szerzo'], ENT_QUOTES, 'UTF-8'); ?> |
                            Évszak: <?php echo htmlspecialchars($row['evszak'], ENT_QUOTES, 'UTF-8'); ?> |
                            <?php echo ((int)$row['husmentes'] === 1) ? 'Húsmentes' : 'Húsos'; ?>
                        </small>
                        <div class="card-actions">
                            <button type="button" class="open-recipe-btn">Recept megnyitása</button>
                            <button
                                type="button"
                                class="fav-toggle-btn <?php echo $isFav ? 'is-fav' : ''; ?>"
                                data-id="<?php echo (int)$row['id']; ?>"
                                aria-pressed="<?php echo $isFav ? 'true' : 'false'; ?>"
                            >
                                <?php echo $isFav ? '♥ Kedvenc' : '♡ Kedvenc'; ?>
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p>Ebben az évszakban jelenleg nincs recept az adatbázisban.</p>
            <?php endif; ?>
        </div>
    </main>

    <div id="recipeModalBackdrop" class="recipe-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
        <div class="recipe-modal">
            <button type="button" id="closeModalBtn" class="recipe-modal-close" aria-label="Bezárás">&times;</button>
            <h2 id="modalTitle"></h2>
            <div id="modalMeta" class="recipe-modal-meta"></div>
            <p id="modalLeiras" class="recipe-text-block"></p>

            <h4>Hozzávalók</h4>
            <div id="modalHozzavalok" class="recipe-text-block"></div>

            <h4>Elkészítés</h4>
            <div id="modalElkeszites" class="recipe-text-block"></div>
        </div>
    </div>

    <script>
        const receptAdatok = <?php echo json_encode($receptek, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
        const backdrop = document.getElementById('recipeModalBackdrop');
        const closeBtn = document.getElementById('closeModalBtn');

        function receptMegnyitasa(idx) {
            const r = receptAdatok[idx];
            if (!r) return;

            document.getElementById('modalTitle').textContent = r.cim || '';
            const tipus = Number(r.husmentes) === 1 ? 'Húsmentes' : 'Húsos';
            document.getElementById('modalMeta').textContent =
                `Szerző: ${r.szerzo || '-'}  |  Évszak: ${r.evszak || '-'}  |  ${tipus}`;
            document.getElementById('modalLeiras').textContent = r.leiras || '';
            document.getElementById('modalHozzavalok').textContent = r.hozzavalok || 'Nincs megadva.';
            document.getElementById('modalElkeszites').textContent = r.elkeszites || 'Nincs megadva.';

            backdrop.classList.add('open');
        }

        function receptBezarasa() {
            backdrop.classList.remove('open');
        }

        document.querySelectorAll('.recipe-card').forEach((card) => {
            card.addEventListener('click', () => {
                receptMegnyitasa(Number(card.dataset.index));
            });
        });

        document.querySelectorAll('.fav-toggle-btn').forEach((btn) => {
            btn.addEventListener('click', async (e) => {
                e.stopPropagation();
                const receptId = Number(btn.dataset.id);
                if (!receptId) return;

                try {
                    const res = await fetch('api/kedvencek.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ recept_id: receptId })
                    });

                    if (res.status === 401) {
                        window.location.href = 'login.php';
                        return;
                    }

                    const data = await res.json();
                    if (!res.ok) {
                        alert(data.error || 'Nem sikerült frissíteni a kedvencet.');
                        return;
                    }

                    const isFav = Boolean(data.kedvenc);
                    btn.classList.toggle('is-fav', isFav);
                    btn.setAttribute('aria-pressed', isFav ? 'true' : 'false');
                    btn.textContent = isFav ? '♥ Kedvenc' : '♡ Kedvenc';
                } catch (err) {
                    alert('Hálózati hiba a kedvencek mentésekor.');
                }
            });
        });

        closeBtn.addEventListener('click', receptBezarasa);
        backdrop.addEventListener('click', (e) => {
            if (e.target === backdrop) {
                receptBezarasa();
            }
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && backdrop.classList.contains('open')) {
                receptBezarasa();
            }
        });
    </script>
</body>
</html>