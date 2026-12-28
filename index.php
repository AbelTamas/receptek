<?php
require_once 'config.php';

$elerheto_evszakok = ['tavasz', 'nyar', 'osz', 'tel'];
$kivalasztott_evszak = isset($_GET['evszak']) && in_array($_GET['evszak'], $elerheto_evszakok, true)
    ? $_GET['evszak']
    : 'mind';

$isLoggedIn = isset($_SESSION['user_id']);
$currentUserId = $isLoggedIn ? (int)$_SESSION['user_id'] : 0;
$currentRole = $_SESSION['user_role'] ?? ($_SESSION['szerep'] ?? 'user');

$kedvencIds = [];
if ($isLoggedIn) {
    $favStmt = $conn->prepare("SELECT recept_id FROM kedvencek WHERE felhasznalo_id = ?");
    $favStmt->bind_param("i", $currentUserId);
    $favStmt->execute();
    $favRes = $favStmt->get_result();
    while ($f = $favRes->fetch_assoc()) {
        $kedvencIds[] = (int)$f['recept_id'];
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
        .page-header-row {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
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
            cursor: pointer;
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
        .fav-toggle-btn,
        .edit-recipe-btn,
        .delete-recipe-btn,
        .primary-btn,
        .secondary-btn {
            padding: 8px 12px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.9rem;
        }
        .open-recipe-btn,
        .primary-btn {
            background: #2c6e49;
            color: #fff;
        }
        .secondary-btn {
            background: #ececec;
            color: #222;
        }
        .edit-recipe-btn {
            background: #2b5b84;
            color: #fff;
        }
        .delete-recipe-btn {
            background: #a62626;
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
        .status-banner {
            margin: 0 0 16px;
            padding: 10px 14px;
            border-radius: 6px;
            display: none;
            font-size: 0.95rem;
        }
        .status-banner.error {
            display: block;
            background: #fde8e8;
            color: #8a1c1c;
            border: 1px solid #f5b5b5;
        }
        .status-banner.info {
            display: block;
            background: #e7f4ec;
            color: #1f5637;
            border: 1px solid #b5dcc4;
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
        .form-field {
            margin-bottom: 12px;
        }
        .form-field label {
            display: block;
            font-weight: 600;
            margin-bottom: 4px;
        }
        .form-field input,
        .form-field select,
        .form-field textarea {
            width: 100%;
            box-sizing: border-box;
            padding: 8px 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-family: inherit;
        }
        .form-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 16px;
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
            main.container {
                padding: 20px 16px;
            }
            .recipe-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php include 'nav.php'; ?>
    <main class="container">
        <div class="page-header-row">
            <div>
                <h1>Kedvenc receptek</h1>
                <p>Üdvözöljük a Receptgyűjteményben! Kattints bármelyik receptre a hozzávalók és az elkészítés megtekintéséhez.</p>
            </div>
            <?php if ($isLoggedIn): ?>
                <button type="button" id="openCreateModalBtn" class="primary-btn">+ Új recept</button>
            <?php endif; ?>
        </div>

        <div id="statusBanner" class="status-banner" role="alert"></div>

        <div class="season-filter" aria-label="Évszak szerinti szűrés">
            <?php foreach (['mind' => 'Mind', 'tavasz' => 'Tavasz', 'nyar' => 'Nyár', 'osz' => 'Ősz', 'tel' => 'Tél'] as $key => $label): ?>
                <button
                    type="button"
                    class="season-btn <?php echo $kivalasztott_evszak === $key ? 'active' : ''; ?>"
                    data-season="<?php echo $key; ?>"
                ><?php echo $label; ?></button>
            <?php endforeach; ?>
        </div>

        <div id="recipeGrid" class="recipe-grid">
            <p>Receptek betöltése...</p>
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

    <div id="formModalBackdrop" class="recipe-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="formModalTitle">
        <div class="recipe-modal">
            <button type="button" id="closeFormModalBtn" class="recipe-modal-close" aria-label="Bezárás">&times;</button>
            <h2 id="formModalTitle">Új recept</h2>
            <form id="recipeForm">
                <input type="hidden" id="recipeIdInput" name="id">
                <div class="form-field">
                    <label for="cimInput">Cím *</label>
                    <input type="text" id="cimInput" name="cim" required>
                </div>
                <div class="form-field">
                    <label for="szerzoInput">Szerző *</label>
                    <input type="text" id="szerzoInput" name="szerzo" required>
                </div>
                <div class="form-field">
                    <label for="evszakInput">Évszak *</label>
                    <select id="evszakInput" name="evszak" required>
                        <option value="tavasz">Tavasz</option>
                        <option value="nyar">Nyár</option>
                        <option value="osz">Ősz</option>
                        <option value="tel">Tél</option>
                    </select>
                </div>
                <div class="form-field">
                    <label>
                        <input type="checkbox" id="husmentesInput" name="husmentes"> Húsmentes
                    </label>
                </div>
                <div class="form-field">
                    <label for="leirasInput">Leírás</label>
                    <textarea id="leirasInput" name="leiras" rows="2"></textarea>
                </div>
                <div class="form-field">
                    <label for="hozzavalokInput">Hozzávalók *</label>
                    <textarea id="hozzavalokInput" name="hozzavalok" rows="4" required></textarea>
                </div>
                <div class="form-field">
                    <label for="elkeszitesInput">Elkészítés *</label>
                    <textarea id="elkeszitesInput" name="elkeszites" rows="4" required></textarea>
                </div>
                <div class="form-actions">
                    <button type="button" id="cancelFormBtn" class="secondary-btn">Mégse</button>
                    <button type="submit" id="saveRecipeBtn" class="primary-btn">Mentés</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const SESSION_STATE = {
            isLoggedIn: <?php echo $isLoggedIn ? 'true' : 'false'; ?>,
            userId: <?php echo $currentUserId; ?>,
            role: <?php echo json_encode($currentRole, JSON_UNESCAPED_UNICODE); ?>
        };

        let activeSeason = <?php echo json_encode($kivalasztott_evszak, JSON_UNESCAPED_UNICODE); ?>;
        let favIds = new Set(<?php echo json_encode($kedvencIds); ?>);
        let receptAdatok = [];

        const gridEl = document.getElementById('recipeGrid');
        const bannerEl = document.getElementById('statusBanner');

        const detailBackdrop = document.getElementById('recipeModalBackdrop');
        const closeDetailBtn = document.getElementById('closeModalBtn');

        const formBackdrop = document.getElementById('formModalBackdrop');
        const closeFormBtn = document.getElementById('closeFormModalBtn');
        const cancelFormBtn = document.getElementById('cancelFormBtn');
        const recipeForm = document.getElementById('recipeForm');

        function showBanner(type, message) {
            bannerEl.className = `status-banner ${type}`;
            bannerEl.textContent = message;
        }

        function clearBanner() {
            bannerEl.className = 'status-banner';
            bannerEl.textContent = '';
        }

        function canManageRecipe(recipe) {
            if (!SESSION_STATE.isLoggedIn) return false;
            if (SESSION_STATE.role === 'admin') return true;
            return recipe.felhasznalo_id !== null && Number(recipe.felhasznalo_id) === SESSION_STATE.userId;
        }

        async function loadRecipes() {
            clearBanner();
            const params = new URLSearchParams();
            if (activeSeason !== 'mind') {
                params.set('evszak', activeSeason);
            }
            const url = params.toString() ? `api/receptek.php?${params.toString()}` : 'api/receptek.php';

            try {
                const res = await fetch(url, { credentials: 'same-origin' });
                const payload = await res.json();
                if (!res.ok) {
                    showBanner('error', payload.error || 'Nem sikerült betölteni a recepteket.');
                    gridEl.innerHTML = '<p>Hiba a receptek betöltésekor.</p>';
                    return;
                }
                receptAdatok = Array.isArray(payload.data) ? payload.data : [];
                renderRecipes();
            } catch (err) {
                showBanner('error', 'Hálózati hiba a receptek betöltésekor.');
                gridEl.innerHTML = '<p>Hálózati hiba történt.</p>';
            }
        }

        function renderRecipes() {
            gridEl.innerHTML = '';
            if (receptAdatok.length === 0) {
                gridEl.innerHTML = '<p>Ebben az évszakban jelenleg nincs recept az adatbázisban.</p>';
                return;
            }

            receptAdatok.forEach((recipe, idx) => {
                const id = Number(recipe.id);
                const isFav = favIds.has(id);

                const card = document.createElement('div');
                card.className = 'recipe-card';
                card.addEventListener('click', () => openDetailModal(idx));

                const title = document.createElement('h3');
                title.textContent = recipe.cim || '';

                const desc = document.createElement('p');
                desc.textContent = recipe.leiras || '';

                const meta = document.createElement('small');
                const typeLabel = Number(recipe.husmentes) === 1 ? 'Húsmentes' : 'Húsos';
                meta.textContent = `Szerző: ${recipe.szerzo || '-'} | Évszak: ${recipe.evszak || '-'} | ${typeLabel}`;

                const actions = document.createElement('div');
                actions.className = 'card-actions';

                const openBtn = document.createElement('button');
                openBtn.type = 'button';
                openBtn.className = 'open-recipe-btn';
                openBtn.textContent = 'Recept megnyitása';
                openBtn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    openDetailModal(idx);
                });

                const favBtn = document.createElement('button');
                favBtn.type = 'button';
                favBtn.className = `fav-toggle-btn ${isFav ? 'is-fav' : ''}`;
                favBtn.setAttribute('aria-pressed', isFav ? 'true' : 'false');
                favBtn.textContent = isFav ? '♥ Kedvenc' : '♡ Kedvenc';
                favBtn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    toggleFavorite(id, favBtn);
                });

                actions.append(openBtn, favBtn);

                if (canManageRecipe(recipe)) {
                    const editBtn = document.createElement('button');
                    editBtn.type = 'button';
                    editBtn.className = 'edit-recipe-btn';
                    editBtn.textContent = 'Szerkesztés';
                    editBtn.addEventListener('click', (e) => {
                        e.stopPropagation();
                        openEditModal(recipe);
                    });

                    const delBtn = document.createElement('button');
                    delBtn.type = 'button';
                    delBtn.className = 'delete-recipe-btn';
                    delBtn.textContent = 'Törlés';
                    delBtn.addEventListener('click', (e) => {
                        e.stopPropagation();
                        deleteRecipe(id, recipe.cim || '');
                    });

                    actions.append(editBtn, delBtn);
                }

                card.append(title, desc, meta, actions);
                gridEl.appendChild(card);
            });
        }

        function openDetailModal(idx) {
            const r = receptAdatok[idx];
            if (!r) return;
            document.getElementById('modalTitle').textContent = r.cim || '';
            const tipus = Number(r.husmentes) === 1 ? 'Húsmentes' : 'Húsos';
            document.getElementById('modalMeta').textContent =
                `Szerző: ${r.szerzo || '-'}  |  Évszak: ${r.evszak || '-'}  |  ${tipus}`;
            document.getElementById('modalLeiras').textContent = r.leiras || '';
            document.getElementById('modalHozzavalok').textContent = r.hozzavalok || 'Nincs megadva.';
            document.getElementById('modalElkeszites').textContent = r.elkeszites || 'Nincs megadva.';
            detailBackdrop.classList.add('open');
        }

        function openCreateModal() {
            recipeForm.reset();
            document.getElementById('recipeIdInput').value = '';
            document.getElementById('formModalTitle').textContent = 'Új recept';
            formBackdrop.classList.add('open');
        }

        function openEditModal(recipe) {
            document.getElementById('recipeIdInput').value = String(recipe.id);
            document.getElementById('cimInput').value = recipe.cim || '';
            document.getElementById('szerzoInput').value = recipe.szerzo || '';
            document.getElementById('evszakInput').value = recipe.evszak || 'tavasz';
            document.getElementById('husmentesInput').checked = Number(recipe.husmentes) === 1;
            document.getElementById('leirasInput').value = recipe.leiras || '';
            document.getElementById('hozzavalokInput').value = recipe.hozzavalok || '';
            document.getElementById('elkeszitesInput').value = recipe.elkeszites || '';
            document.getElementById('formModalTitle').textContent = 'Recept szerkesztése';
            formBackdrop.classList.add('open');
        }

        function closeModals() {
            detailBackdrop.classList.remove('open');
            formBackdrop.classList.remove('open');
        }

        recipeForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const id = document.getElementById('recipeIdInput').value.trim();
            const payload = {
                cim: document.getElementById('cimInput').value.trim(),
                szerzo: document.getElementById('szerzoInput').value.trim(),
                evszak: document.getElementById('evszakInput').value,
                husmentes: document.getElementById('husmentesInput').checked ? 1 : 0,
                leiras: document.getElementById('leirasInput').value.trim(),
                hozzavalok: document.getElementById('hozzavalokInput').value.trim(),
                elkeszites: document.getElementById('elkeszitesInput').value.trim()
            };

            const isEdit = id !== '';
            const url = isEdit ? `api/receptek.php?id=${encodeURIComponent(id)}` : 'api/receptek.php';
            const method = isEdit ? 'PUT' : 'POST';

            try {
                const res = await fetch(url, {
                    method,
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });

                if (res.status === 401) {
                    window.location.href = 'login.php';
                    return;
                }

                const data = await res.json();
                if (!res.ok) {
                    showBanner('error', data.error || 'Nem sikerült menteni a receptet.');
                    closeModals();
                    return;
                }

                closeModals();
                showBanner('info', data.message || (isEdit ? 'Recept frissítve.' : 'Recept létrehozva.'));
                await loadRecipes();
            } catch (err) {
                showBanner('error', 'Hálózati hiba a mentés során.');
            }
        });

        async function deleteRecipe(id, title) {
            if (!confirm(`Biztosan törlöd ezt a receptet: "${title}"?`)) {
                return;
            }
            try {
                const res = await fetch(`api/receptek.php?id=${encodeURIComponent(id)}`, {
                    method: 'DELETE',
                    credentials: 'same-origin'
                });

                if (res.status === 401) {
                    window.location.href = 'login.php';
                    return;
                }

                const data = await res.json();
                if (!res.ok) {
                    showBanner('error', data.error || 'Nem sikerült törölni a receptet.');
                    return;
                }

                favIds.delete(id);
                showBanner('info', data.message || 'Recept törölve.');
                await loadRecipes();
            } catch (err) {
                showBanner('error', 'Hálózati hiba a törlés során.');
            }
        }

        async function toggleFavorite(receptId, btn) {
            try {
                const res = await fetch('api/kedvencek.php', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ recept_id: receptId })
                });

                if (res.status === 401) {
                    window.location.href = 'login.php';
                    return;
                }

                const data = await res.json();
                if (!res.ok) {
                    showBanner('error', data.error || 'Nem sikerült frissíteni a kedvencet.');
                    return;
                }

                const isFav = Boolean(data.kedvenc);
                if (isFav) {
                    favIds.add(receptId);
                } else {
                    favIds.delete(receptId);
                }
                btn.classList.toggle('is-fav', isFav);
                btn.setAttribute('aria-pressed', isFav ? 'true' : 'false');
                btn.textContent = isFav ? '♥ Kedvenc' : '♡ Kedvenc';
            } catch (err) {
                showBanner('error', 'Hálózati hiba a kedvencek mentésekor.');
            }
        }

        document.querySelectorAll('.season-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                activeSeason = btn.dataset.season;
                document.querySelectorAll('.season-btn').forEach((b) => b.classList.remove('active'));
                btn.classList.add('active');
                loadRecipes();
            });
        });

        const openCreateBtn = document.getElementById('openCreateModalBtn');
        if (openCreateBtn) {
            openCreateBtn.addEventListener('click', openCreateModal);
        }

        closeDetailBtn.addEventListener('click', closeModals);
        closeFormBtn.addEventListener('click', closeModals);
        cancelFormBtn.addEventListener('click', closeModals);
        [detailBackdrop, formBackdrop].forEach((backdrop) => {
            backdrop.addEventListener('click', (e) => {
                if (e.target === backdrop) closeModals();
            });
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closeModals();
        });

        loadRecipes();
    </script>
</body>
</html>