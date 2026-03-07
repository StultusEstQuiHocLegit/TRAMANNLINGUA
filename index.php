<?php
declare(strict_types=1);

require_once 'TranslationsUI.php';

$data = include 'TranslationsContent.php';
$words = is_array($data['words'] ?? null) ? $data['words'] : [];
$sentences = is_array($data['sentences'] ?? null) ? $data['sentences'] : [];

$supported = ['en', 'de', 'la', 'es', 'fr'];

function sanitizeSettings(array $raw, array $supported): array
{
    $own = in_array(($raw['own_language'] ?? ''), $supported, true)
        ? $raw['own_language']
        : 'en';

    $levels = [];
    $inputLevels = is_array($raw['levels'] ?? null) ? $raw['levels'] : [];

    foreach ($inputLevels as $lang => $level) {
        if (!in_array($lang, $supported, true) || $lang === $own) {
            continue;
        }
        $levels[$lang] = max(0, min(100, is_numeric($level) ? (int)$level : 0));
    }

    $activeTarget = null;
    if (isset($raw['active_target_language']) && is_string($raw['active_target_language'])) {
        $candidate = $raw['active_target_language'];
        if ($candidate !== $own && array_key_exists($candidate, $levels)) {
            $activeTarget = $candidate;
        }
    }

    if ($activeTarget === null && !empty($levels)) {
        $activeTarget = array_key_first($levels);
    }

    return [
        'own_language' => $own,
        'levels' => $levels,
        'darkmode' => (int)($raw['darkmode'] ?? 0) === 1 ? 1 : 0,
        'active_target_language' => $activeTarget,
    ];
}

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

$settings = ['own_language' => 'en', 'levels' => [], 'darkmode' => 0, 'active_target_language' => null];
if (isset($_COOKIE['settings'])) {
    $tmp = json_decode($_COOKIE['settings'], true);
    if (is_array($tmp)) {
        $settings = sanitizeSettings($tmp, $supported);
    }
}

$ownLanguage = $settings['own_language'];
$menuOpenByDefault = empty($settings['levels']);

include 'header.php';
?>
<div id="menu" class="<?php echo $menuOpenByDefault ? 'active' : ''; ?>" aria-label="settings menu">
    <div class="title" id="menuTitle"><?php echo h(getUIString('title', $ownLanguage)); ?></div>

    <div class="card">
        <label for="ownLanguageSelect" id="ownLanguageLabel"><?php echo h(getUIString('own_language', $ownLanguage)); ?></label>
        <select id="ownLanguageSelect">
            <?php foreach ($supported as $lang): ?>
                <option value="<?php echo h($lang); ?>"<?php echo $lang === $ownLanguage ? ' selected' : ''; ?>><?php echo strtoupper(h($lang)); ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <div id="learnLanguageCards"></div>

    <div class="card">
        <label for="activeLearningLanguageSelect" id="activeLearningLanguageLabel"><?php echo h(getUIString('active_learning_language', $ownLanguage)); ?></label>
        <select id="activeLearningLanguageSelect"></select>
    </div>

    <div class="darkmode-toggle card">
        <span id="darkModeLabel"><?php echo h(getUIString('darkmode', $ownLanguage)); ?></span>
        <input type="checkbox" id="darkModeToggle" <?php echo $settings['darkmode'] === 1 ? 'checked' : ''; ?>>
    </div>

    <button id="startGame"><?php echo h(getUIString('start', $ownLanguage)); ?></button>

    <div class="footer-links">
        <a id="contactLink" href="mailto:hi@tnxapi.com?subject=TRAMANN%20LINGUA%20-%20Hi&body=Hi,%0A%0AYOURMESSAGEHERE%0A%0ABest%20regards,%0AYOURNAME" target="_blank" rel="noopener noreferrer"><?php echo h(getUIString('contact', $ownLanguage)); ?></a>
        <a id="sourceLink" href="https://github.com/StultusEstQuiHocLegit/TRAMANNLINGUA/tree/main" target="_blank" rel="noopener noreferrer"><?php echo h(getUIString('open_source_code', $ownLanguage)); ?></a>
        <a id="imprintLink" href="../imprint.php" target="_blank" rel="noopener noreferrer"><?php echo h(getUIString('imprint', $ownLanguage)); ?></a>
        <a id="securityLink" href="../DataSecurity.php" target="_blank" rel="noopener noreferrer"><?php echo h(getUIString('data_security', $ownLanguage)); ?></a>
        <a id="termsLink" href="../GeneralTermsOfService.php" target="_blank" rel="noopener noreferrer"><?php echo h(getUIString('terms', $ownLanguage)); ?></a>
    </div>
</div>
<div id="menuBackdrop" aria-hidden="true"></div>

<div id="gameArea" style="<?php echo $menuOpenByDefault ? 'display:none;' : ''; ?>">
    <div class="top-bar">
        <button class="menu-icon" id="menuIcon" aria-label="menu">&#9776;</button>
        <button class="points-display" id="pointsDisplay" aria-label="points">0</button>
    </div>
    <div id="gameContent"></div>
</div>

<div id="chartOverlay" aria-hidden="true">
    <div class="chart-panel">
        <div class="chart-tabs" id="chartTabs"></div>
        <div class="chart-canvas-wrap">
            <canvas id="pointsChart"></canvas>
        </div>
        <button id="returnChart"><?php echo h(getUIString('return', $ownLanguage)); ?></button>
    </div>
</div>

<script>
const words = <?php echo json_encode($words, JSON_UNESCAPED_UNICODE); ?>;
const sentences = <?php echo json_encode($sentences, JSON_UNESCAPED_UNICODE); ?>;
const supportedLanguages = <?php echo json_encode($supported, JSON_UNESCAPED_UNICODE); ?>;

const ui = <?php
$uiKeys = [
    'title','own_language','language_to_learn','level_placeholder','darkmode','start',
    'contact','open_source_code','imprint','data_security','terms','menu','points',
    'return','all','level_up','score_today','from','to','choose_answer','type_translation',
    'arrange_words','match_pairs','guess_from_emoji','check','no_content','no_languages',
    'pick_languages','active_learning_language','lang_en','lang_de','lang_la','lang_es','lang_fr','translation','emoji_label'
];
$uiObj = [];
foreach ($supported as $lang) {
    $uiObj[$lang] = [];
    foreach ($uiKeys as $key) {
        $uiObj[$lang][$key] = getUIString($key, $lang);
    }
}
echo json_encode($uiObj, JSON_UNESCAPED_UNICODE);
?>;

const initialSettings = <?php echo json_encode($settings, JSON_UNESCAPED_UNICODE); ?>;
</script>

<script>
const LS_POINTS = 'tramann_points';
const LS_WRONG = 'tramann_wrong';
const MAX_WRONG_AGE = 30 * 24 * 60 * 60 * 1000;

let chartInstance = null;
let settings = sanitizeClientSettings(initialSettings);
let currentLang = settings.own_language;
let levelMap = { ...settings.levels };
let draftLevels = { ...settings.levels };
let activeLearningLang = settings.active_target_language || null;
let draftActiveLearningLang = settings.active_target_language || null;

function t(key, lang = currentLang) {
    const fallback = ui.en || {};
    const bundle = ui[lang] || fallback;
    return bundle[key] || fallback[key] || key;
}

function clampLevel(value) {
    const n = Number(value);
    if (!Number.isFinite(n)) return 0;
    return Math.max(0, Math.min(100, Math.round(n)));
}

function resolveActiveFromCandidates(candidates, preferred) {
    if (!Array.isArray(candidates) || candidates.length === 0) return null;
    if (preferred && candidates.includes(preferred)) return preferred;
    return candidates[0];
}

function resolveActiveTargetLanguage(ownLanguage, levelsMap, preferred) {
    const candidates = supportedLanguages.filter((lang) => (
        lang !== ownLanguage && Object.prototype.hasOwnProperty.call(levelsMap, lang)
    ));
    return resolveActiveFromCandidates(candidates, preferred);
}

function sanitizeClientSettings(raw) {
    const candidate = raw && typeof raw === 'object' ? raw : {};
    const own = supportedLanguages.includes(candidate.own_language) ? candidate.own_language : 'en';
    const incoming = candidate.levels && typeof candidate.levels === 'object' ? candidate.levels : {};
    const clean = {};

    for (const [lang, value] of Object.entries(incoming)) {
        if (supportedLanguages.includes(lang) && lang !== own) clean[lang] = clampLevel(value);
    }

    return {
        own_language: own,
        levels: clean,
        darkmode: candidate.darkmode === 1 || candidate.darkmode === '1' ? 1 : 0,
        active_target_language: resolveActiveTargetLanguage(own, clean, candidate.active_target_language),
    };
}

function saveSettingsCookie(nextSettings) {
    const expiry = new Date();
    expiry.setFullYear(expiry.getFullYear() + 10);
    document.cookie = `settings=${encodeURIComponent(JSON.stringify(nextSettings))}; expires=${expiry.toUTCString()}; path=/`;
}

function applyDarkMode(enabled) {
    document.body.classList.toggle('dark', enabled);
}

function toggleMenu(force) {
    const menu = document.getElementById('menu');
    const backdrop = document.getElementById('menuBackdrop');

    let shouldBeOpen = menu.classList.contains('active');
    if (force === true) shouldBeOpen = true;
    else if (force === false) shouldBeOpen = false;
    else shouldBeOpen = !shouldBeOpen;

    menu.classList.toggle('active', shouldBeOpen);
    backdrop.classList.toggle('active', shouldBeOpen);
    backdrop.setAttribute('aria-hidden', shouldBeOpen ? 'false' : 'true');
    document.body.classList.toggle('menu-open', shouldBeOpen);
}

function setGameVisible(visible) {
    document.getElementById('gameArea').style.display = visible ? 'flex' : 'none';
}

function hasTargetLanguages() {
    return Object.keys(levelMap).some((lang) => lang !== currentLang);
}

function languageLabel(code, langForTranslation = currentLang) {
    if (code === 'emoji') return t('emoji_label', langForTranslation);
    return t(`lang_${code}`, langForTranslation) || code.toUpperCase();
}

function renderMenuText() {
    const selectedOwn = document.getElementById('ownLanguageSelect').value;
    document.getElementById('menuTitle').textContent = t('title', selectedOwn);
    document.getElementById('ownLanguageLabel').textContent = t('own_language', selectedOwn);
    document.getElementById('activeLearningLanguageLabel').textContent = t('active_learning_language', selectedOwn);
    document.getElementById('darkModeLabel').textContent = t('darkmode', selectedOwn);
    document.getElementById('startGame').textContent = t('start', selectedOwn);
    document.getElementById('contactLink').textContent = t('contact', selectedOwn);
    document.getElementById('sourceLink').textContent = t('open_source_code', selectedOwn);
    document.getElementById('imprintLink').textContent = t('imprint', selectedOwn);
    document.getElementById('securityLink').textContent = t('data_security', selectedOwn);
    document.getElementById('termsLink').textContent = t('terms', selectedOwn);
    document.getElementById('returnChart').textContent = t('return', selectedOwn);
}

function captureDraftLevelsFromCards() {
    document.querySelectorAll('#learnLanguageCards input[type="number"]').forEach((input) => {
        draftLevels[input.dataset.lang] = clampLevel(input.value);
    });
}

function renderLearnLanguageCards() {
    const container = document.getElementById('learnLanguageCards');
    const selectedOwn = document.getElementById('ownLanguageSelect').value;
    const labelBase = t('language_to_learn', selectedOwn);

    container.innerHTML = '';
    supportedLanguages.filter((lang) => lang !== selectedOwn).forEach((lang) => {
        const card = document.createElement('div');
        card.className = 'card';

        const label = document.createElement('label');
        label.textContent = `${labelBase} (${languageLabel(lang, selectedOwn)})`;

        const input = document.createElement('input');
        input.type = 'number';
        input.min = '0';
        input.max = '100';
        input.step = '1';
        input.dataset.lang = lang;
        input.placeholder = t('level_placeholder', selectedOwn);
        input.value = String(clampLevel(draftLevels[lang] ?? levelMap[lang] ?? 0));
        input.addEventListener('change', () => {
            input.value = String(clampLevel(input.value));
            draftLevels[lang] = clampLevel(input.value);
        });

        card.appendChild(label);
        card.appendChild(input);
        container.appendChild(card);
    });
}

function renderActiveLearningLanguageSelect() {
    const own = document.getElementById('ownLanguageSelect').value;
    const select = document.getElementById('activeLearningLanguageSelect');
    const candidates = supportedLanguages.filter((lang) => lang !== own);
    const resolved = resolveActiveFromCandidates(candidates, draftActiveLearningLang ?? activeLearningLang);

    select.innerHTML = '';

    if (candidates.length === 0) {
        select.disabled = true;
        draftActiveLearningLang = null;
        return;
    }

    select.disabled = false;

    candidates.forEach((lang) => {
        const option = document.createElement('option');
        option.value = lang;
        option.textContent = languageLabel(lang, own);
        select.appendChild(option);
    });

    draftActiveLearningLang = resolved;
    select.value = resolved;
}

function buildSettingsFromMenu() {
    captureDraftLevelsFromCards();
    const own = document.getElementById('ownLanguageSelect').value;
    const nextLevels = {};

    for (const [lang, level] of Object.entries(draftLevels)) {
        if (supportedLanguages.includes(lang) && lang !== own) nextLevels[lang] = clampLevel(level);
    }

    return sanitizeClientSettings({
        own_language: own,
        levels: nextLevels,
        darkmode: document.getElementById('darkModeToggle').checked ? 1 : 0,
        active_target_language: document.getElementById('activeLearningLanguageSelect').value || null,
    });
}

function getPointsData() {
    try { return JSON.parse(localStorage.getItem(LS_POINTS)) || {}; }
    catch { return {}; }
}

function savePointsData(data) { localStorage.setItem(LS_POINTS, JSON.stringify(data)); }

function getWrongData() {
    try { return JSON.parse(localStorage.getItem(LS_WRONG)) || []; }
    catch { return []; }
}

function saveWrongData(data) { localStorage.setItem(LS_WRONG, JSON.stringify(data)); }

function cleanWrongData() {
    const now = Date.now();
    const cleaned = getWrongData().filter((item) => {
        if (!item || typeof item !== 'object') return false;
        const age = now - Number(item.timestamp || 0);
        return age >= 0 && age <= MAX_WRONG_AGE && Number(item.correctCount || 0) < 2;
    });
    saveWrongData(cleaned);
    return cleaned;
}

function registerWrongItem(type, id, lang) {
    const wrong = cleanWrongData();
    const key = `${type}:${id}:${lang}`;
    const idx = wrong.findIndex((item) => `${item.type}:${item.id}:${item.lang}` === key);

    if (idx >= 0) {
        wrong[idx].timestamp = Date.now();
        wrong[idx].correctCount = 0;
    } else {
        wrong.push({ type, id, lang, timestamp: Date.now(), correctCount: 0 });
    }

    saveWrongData(wrong);
}

function updateWrongItem(type, id, lang) {
    const wrong = cleanWrongData().map((item) => {
        if (item.type === type && Number(item.id) === Number(id) && item.lang === lang) {
            return { ...item, correctCount: Number(item.correctCount || 0) + 1 };
        }
        return item;
    });
    saveWrongData(wrong);
}

function getTotalPointsForLang(lang) {
    const points = getPointsData();
    if (!points[lang]) return 0;
    return Object.values(points[lang]).reduce((sum, value) => sum + Number(value || 0), 0);
}

function persistSettings() {
    settings = sanitizeClientSettings({
        own_language: currentLang,
        levels: levelMap,
        darkmode: document.body.classList.contains('dark') ? 1 : 0,
        active_target_language: activeLearningLang,
    });
    saveSettingsCookie(settings);
}

function playLevelUp() {
    const overlay = document.createElement('div');
    overlay.className = 'confetti-container';

    const message = document.createElement('div');
    message.className = 'levelup-message';
    message.textContent = t('level_up');

    document.body.appendChild(overlay);
    document.body.appendChild(message);

    for (let i = 0; i < 100; i += 1) {
        const piece = document.createElement('div');
        piece.className = 'confetti';
        piece.style.left = `${Math.random() * 100}%`;
        piece.style.backgroundColor = ['#f59e0b', '#0ea5e9', '#14b8a6', '#ef4444', '#2563eb'][Math.floor(Math.random() * 5)];
        piece.style.animationDelay = `${Math.random() * 0.4}s`;
        overlay.appendChild(piece);
    }

    const remove = () => { overlay.remove(); message.remove(); };
    setTimeout(remove, 2200);
    document.addEventListener('click', remove, { once: true });
}

function maybeLevelUp(lang) {
    const nextLevel = Math.min(100, Math.floor(getTotalPointsForLang(lang) / 100));
    if (nextLevel > (levelMap[lang] || 0)) {
        levelMap[lang] = nextLevel;
        draftLevels[lang] = nextLevel;
        persistSettings();
        renderLearnLanguageCards();
        playLevelUp();
    }
}

function addPoint(lang, amount = 1) {
    const points = getPointsData();
    const day = new Date().toISOString().slice(0, 10);

    if (!points[lang]) points[lang] = {};
    if (!points[lang][day]) points[lang][day] = 0;
    points[lang][day] += amount;

    savePointsData(points);
    maybeLevelUp(lang);
    updatePointsDisplay();
}

function updatePointsDisplay() {
    const day = new Date().toISOString().slice(0, 10);
    const points = getPointsData();
    let total = 0;

    Object.keys(points).forEach((lang) => { total += Number(points[lang][day] || 0); });
    document.getElementById('pointsDisplay').textContent = `${total} ${t('points')}`;
}

function flashResult(correct) {
    document.body.classList.remove('flash-correct', 'flash-wrong');
    document.body.classList.add(correct ? 'flash-correct' : 'flash-wrong');
    setTimeout(() => document.body.classList.remove('flash-correct', 'flash-wrong'), 250);
}

function normalizeValue(value) {
    return String(value || '')
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/[^a-z0-9]/g, '');
}

function levenshteinDistance(a, b) {
    const rows = a.length + 1;
    const cols = b.length + 1;
    const matrix = Array.from({ length: rows }, () => Array(cols).fill(0));

    for (let i = 0; i < rows; i += 1) matrix[i][0] = i;
    for (let j = 0; j < cols; j += 1) matrix[0][j] = j;

    for (let i = 1; i < rows; i += 1) {
        for (let j = 1; j < cols; j += 1) {
            const cost = a[i - 1] === b[j - 1] ? 0 : 1;
            matrix[i][j] = Math.min(
                matrix[i - 1][j] + 1,
                matrix[i][j - 1] + 1,
                matrix[i - 1][j - 1] + cost,
            );
        }
    }

    return matrix[rows - 1][cols - 1];
}

function isAnswerClose(answer, options) {
    const normalizedAnswer = normalizeValue(answer);
    if (!normalizedAnswer) return false;

    return options.some((option) => {
        const normalizedOption = normalizeValue(option);
        if (!normalizedOption) return false;
        if (normalizedAnswer === normalizedOption) return true;

        const distance = levenshteinDistance(normalizedAnswer, normalizedOption);
        const ratio = 1 - distance / Math.max(normalizedAnswer.length, normalizedOption.length);
        return ratio >= 0.8;
    });
}

function chooseGameType(level) {
    const weights = { A: 30, B: 10, C: 10, D: 20, E: 20, F: 10 };
    if (level < 20) {
        weights.A += 10;
        weights.D -= 5;
    }

    const total = Object.values(weights).reduce((sum, value) => sum + value, 0);
    let r = Math.random() * total;

    for (const [type, weight] of Object.entries(weights)) {
        if (r < weight) return type;
        r -= weight;
    }

    return 'A';
}

function chooseDirection(level) {
    let ratio = 0.7;
    if (level < 40) ratio = 0.6;
    if (level < 30) ratio = 0.5;
    return Math.random() < ratio ? 1 : 2;
}

function chooseTargetLang() {
    const resolved = resolveActiveTargetLanguage(currentLang, levelMap, activeLearningLang);
    if (!resolved) return null;

    if (resolved !== activeLearningLang) {
        activeLearningLang = resolved;
        draftActiveLearningLang = resolved;
        persistSettings();
    }

    return resolved;
}

function getWordPool(level, sourceLang, answerLang, requireEmoji = false) {
    return words.filter((item) => (
        item
        && Number(item.level || 0) <= level
        && Array.isArray(item[sourceLang])
        && item[sourceLang].length > 0
        && Array.isArray(item[answerLang])
        && item[answerLang].length > 0
        && (!requireEmoji || (Array.isArray(item.emojis) && item.emojis.length > 0))
    ));
}

function getSentencePool(level, sourceLang, answerLang) {
    return sentences.filter((item) => (
        item
        && Number(item.level || 0) <= level
        && typeof item[sourceLang] === 'string'
        && item[sourceLang].trim() !== ''
        && typeof item[answerLang] === 'string'
        && item[answerLang].trim() !== ''
    ));
}

function randomFromArray(list) {
    return list[Math.floor(Math.random() * list.length)];
}

function createPromptCard({ title, sourceLang, answerLang, prompt, emoji = false }) {
    const content = document.getElementById('gameContent');
    const card = document.createElement('section');
    card.className = 'translation-card';

    const titleEl = document.createElement('div');
    titleEl.className = 'exercise-title';
    titleEl.textContent = title;

    const row = document.createElement('div');
    row.className = 'translation-row';

    const fromChip = document.createElement('span');
    fromChip.className = 'lang-chip';
    fromChip.textContent = `${t('from')}: ${languageLabel(sourceLang)}`;

    const arrow = document.createElement('span');
    arrow.className = 'lang-arrow';
    arrow.textContent = '→';

    const toChip = document.createElement('span');
    toChip.className = 'lang-chip';
    toChip.textContent = `${t('to')}: ${languageLabel(answerLang)}`;

    row.appendChild(fromChip);
    row.appendChild(arrow);
    row.appendChild(toChip);

    const promptEl = document.createElement('div');
    promptEl.className = `exercise-prompt${emoji ? ' emoji' : ''}`;
    promptEl.textContent = prompt;

    card.appendChild(titleEl);
    card.appendChild(row);
    card.appendChild(promptEl);
    content.appendChild(card);
}

function createInputRow(placeholder) {
    const row = document.createElement('div');
    row.className = 'input-row';

    const input = document.createElement('input');
    input.type = 'text';
    input.placeholder = placeholder;
    input.autocomplete = 'off';

    const button = document.createElement('button');
    button.textContent = t('check');

    row.appendChild(input);
    row.appendChild(button);
    return { row, input, button };
}

function handleResult(correct, type, id, targetLang) {
    flashResult(correct);
    if (correct) {
        addPoint(targetLang, 1);
        updateWrongItem(type, id, targetLang);
    } else {
        registerWrongItem(type, id, targetLang);
    }
    setTimeout(nextExercise, 420);
}

function chooseWrongItemForTarget(targetLang) {
    const wrong = cleanWrongData().filter((item) => item.lang === targetLang);
    if (wrong.length === 0 || Math.random() >= 0.45) return null;
    return randomFromArray(wrong);
}

function chooseRepeatType(type) {
    if (type === 'sentence') return Math.random() < 0.5 ? 'B' : 'E';
    return randomFromArray(['A', 'C', 'D']);
}

function renderEmptyState(message) {
    const content = document.getElementById('gameContent');
    content.innerHTML = '';
    const card = document.createElement('div');
    card.className = 'empty-state';
    card.textContent = message;
    content.appendChild(card);
}

function buildExerciseContext(targetLang) {
    const level = clampLevel(levelMap[targetLang] || 0);
    const direction = chooseDirection(level);
    const sourceLang = direction === 1 ? currentLang : targetLang;
    const answerLang = direction === 1 ? targetLang : currentLang;

    if (sourceLang === answerLang) return null;
    return { targetLang, level, sourceLang, answerLang };
}

function renderModeA(context, forcedItem) {
    const pool = getWordPool(context.level, context.sourceLang, context.answerLang, false);
    if (pool.length < 3) return false;

    let word = forcedItem && forcedItem.type === 'word'
        ? pool.find((item) => Number(item.id) === Number(forcedItem.id))
        : null;
    if (!word) word = randomFromArray(pool);

    const prompt = randomFromArray(word[context.sourceLang]);
    const correctAnswers = word[context.answerLang];

    createPromptCard({
        title: t('choose_answer'),
        sourceLang: context.sourceLang,
        answerLang: context.answerLang,
        prompt,
    });

    const options = [randomFromArray(correctAnswers)];
    const used = new Set([Number(word.id)]);

    while (options.length < 4 && used.size < pool.length) {
        const candidate = randomFromArray(pool);
        if (used.has(Number(candidate.id))) continue;
        used.add(Number(candidate.id));
        options.push(randomFromArray(candidate[context.answerLang]));
    }

    options.sort(() => Math.random() - 0.5);

    const wrapper = document.createElement('div');
    wrapper.className = 'option-buttons';

    options.forEach((option) => {
        const button = document.createElement('button');
        button.textContent = option;
        button.addEventListener('click', () => {
            const correct = correctAnswers.some((candidate) => normalizeValue(candidate) === normalizeValue(option));
            handleResult(correct, 'word', word.id, context.targetLang);
        });
        wrapper.appendChild(button);
    });

    document.getElementById('gameContent').appendChild(wrapper);
    return true;
}

function renderModeC(context, forcedItem) {
    const pool = getWordPool(context.level, context.sourceLang, context.answerLang, true);
    if (pool.length < 3) return false;

    let word = forcedItem && forcedItem.type === 'word'
        ? pool.find((item) => Number(item.id) === Number(forcedItem.id))
        : null;
    if (!word) word = randomFromArray(pool);

    const emoji = randomFromArray(word.emojis);
    const correctAnswers = word[context.answerLang];

    createPromptCard({
        title: t('guess_from_emoji'),
        sourceLang: 'emoji',
        answerLang: context.answerLang,
        prompt: emoji,
        emoji: true,
    });

    const options = [randomFromArray(correctAnswers)];
    const used = new Set([Number(word.id)]);

    while (options.length < 4 && used.size < pool.length) {
        const candidate = randomFromArray(pool);
        if (used.has(Number(candidate.id))) continue;
        used.add(Number(candidate.id));
        options.push(randomFromArray(candidate[context.answerLang]));
    }

    options.sort(() => Math.random() - 0.5);

    const wrapper = document.createElement('div');
    wrapper.className = 'option-buttons';

    options.forEach((option) => {
        const button = document.createElement('button');
        button.textContent = option;
        button.addEventListener('click', () => {
            const correct = correctAnswers.some((candidate) => normalizeValue(candidate) === normalizeValue(option));
            handleResult(correct, 'word', word.id, context.targetLang);
        });
        wrapper.appendChild(button);
    });

    document.getElementById('gameContent').appendChild(wrapper);
    return true;
}

function renderModeD(context, forcedItem) {
    const pool = getWordPool(context.level, context.sourceLang, context.answerLang, false);
    if (pool.length === 0) return false;

    let word = forcedItem && forcedItem.type === 'word'
        ? pool.find((item) => Number(item.id) === Number(forcedItem.id))
        : null;
    if (!word) word = randomFromArray(pool);

    createPromptCard({
        title: t('type_translation'),
        sourceLang: context.sourceLang,
        answerLang: context.answerLang,
        prompt: randomFromArray(word[context.sourceLang]),
    });

    const { row, input, button } = createInputRow(t('type_translation'));
    const submit = () => {
        const correct = isAnswerClose(input.value, word[context.answerLang]);
        handleResult(correct, 'word', word.id, context.targetLang);
    };

    button.addEventListener('click', submit);
    input.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') submit();
    });

    document.getElementById('gameContent').appendChild(row);
    input.focus();
    return true;
}

function renderModeB(context, forcedItem) {
    const pool = getSentencePool(context.level, context.sourceLang, context.answerLang);
    if (pool.length === 0) return false;

    let sentence = forcedItem && forcedItem.type === 'sentence'
        ? pool.find((item) => Number(item.id) === Number(forcedItem.id))
        : null;
    if (!sentence) sentence = randomFromArray(pool);

    createPromptCard({
        title: t('type_translation'),
        sourceLang: context.sourceLang,
        answerLang: context.answerLang,
        prompt: sentence[context.sourceLang],
    });

    const { row, input, button } = createInputRow(t('type_translation'));
    const submit = () => {
        const correct = isAnswerClose(input.value, [sentence[context.answerLang]]);
        handleResult(correct, 'sentence', sentence.id, context.targetLang);
    };

    button.addEventListener('click', submit);
    input.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') submit();
    });

    document.getElementById('gameContent').appendChild(row);
    input.focus();
    return true;
}

function renderModeE(context, forcedItem) {
    const pool = getSentencePool(context.level, context.sourceLang, context.answerLang);
    if (pool.length === 0) return false;

    let sentence = forcedItem && forcedItem.type === 'sentence'
        ? pool.find((item) => Number(item.id) === Number(forcedItem.id))
        : null;
    if (!sentence) sentence = randomFromArray(pool);

    const target = sentence[context.answerLang];
    const tokens = target.split(' ').filter(Boolean);
    if (tokens.length < 2) return false;

    createPromptCard({
        title: t('arrange_words'),
        sourceLang: context.sourceLang,
        answerLang: context.answerLang,
        prompt: sentence[context.sourceLang],
    });

    const selected = document.createElement('div');
    selected.className = 'word-selected';

    const bank = document.createElement('div');
    bank.className = 'word-bank';

    tokens.sort(() => Math.random() - 0.5).forEach((token) => {
        const card = document.createElement('button');
        card.type = 'button';
        card.className = 'word-card';
        card.textContent = token;

        card.addEventListener('click', () => {
            const active = card.classList.contains('selected');
            card.classList.toggle('selected', !active);
            if (active) bank.appendChild(card);
            else selected.appendChild(card);
        });

        bank.appendChild(card);
    });

    const action = document.createElement('div');
    action.className = 'action-row';

    const submit = document.createElement('button');
    submit.textContent = t('check');
    submit.addEventListener('click', () => {
        const answer = Array.from(selected.querySelectorAll('.word-card')).map((el) => el.textContent).join(' ');
        const correct = normalizeValue(answer) === normalizeValue(target);
        handleResult(correct, 'sentence', sentence.id, context.targetLang);
    });

    action.appendChild(submit);

    const content = document.getElementById('gameContent');
    content.appendChild(selected);
    content.appendChild(bank);
    content.appendChild(action);
    return true;
}

function renderModeF(context) {
    const pool = getWordPool(context.level, context.sourceLang, context.answerLang, false);
    if (pool.length < 4) return false;

    const chosen = [];
    while (chosen.length < Math.min(5, pool.length)) {
        const candidate = randomFromArray(pool);
        if (!chosen.some((item) => Number(item.id) === Number(candidate.id))) chosen.push(candidate);
    }

    createPromptCard({
        title: t('match_pairs'),
        sourceLang: context.sourceLang,
        answerLang: context.answerLang,
        prompt: t('translation'),
    });

    const grid = document.createElement('div');
    grid.className = 'match-grid';

    const left = document.createElement('div');
    left.className = 'match-column';

    const right = document.createElement('div');
    right.className = 'match-column';

    const rightCards = [];

    chosen.forEach((word) => {
        const leftCard = document.createElement('button');
        leftCard.type = 'button';
        leftCard.className = 'word-card';
        leftCard.dataset.id = String(word.id);
        leftCard.textContent = randomFromArray(word[context.sourceLang]);
        left.appendChild(leftCard);

        const rightCard = document.createElement('button');
        rightCard.type = 'button';
        rightCard.className = 'word-card';
        rightCard.dataset.id = String(word.id);
        rightCard.textContent = randomFromArray(word[context.answerLang]);
        rightCards.push(rightCard);
    });

    rightCards.sort(() => Math.random() - 0.5).forEach((card) => right.appendChild(card));

    grid.appendChild(left);
    grid.appendChild(right);
    document.getElementById('gameContent').appendChild(grid);

    let selectedLeft = null;

    function clearSelection() {
        grid.querySelectorAll('.word-card').forEach((card) => card.classList.remove('selected'));
    }

    function markMatched(id) {
        grid.querySelectorAll(`.word-card[data-id="${id}"]`).forEach((card) => {
            card.classList.add('matched');
            card.disabled = true;
        });
    }

    function remaining() {
        return grid.querySelectorAll('.word-card:not(.matched)').length;
    }

    left.addEventListener('click', (event) => {
        const target = event.target;
        if (!(target instanceof HTMLElement) || !target.classList.contains('word-card') || target.classList.contains('matched')) return;
        clearSelection();
        target.classList.add('selected');
        selectedLeft = target;
    });

    right.addEventListener('click', (event) => {
        const target = event.target;
        if (!(target instanceof HTMLElement) || !target.classList.contains('word-card') || target.classList.contains('matched')) return;
        if (!selectedLeft) return;

        const leftId = Number(selectedLeft.dataset.id);
        const rightId = Number(target.dataset.id);

        if (leftId === rightId) {
            markMatched(String(leftId));
            addPoint(context.targetLang, 1);
            updateWrongItem('word', leftId, context.targetLang);
            flashResult(true);
            if (remaining() === 0) setTimeout(nextExercise, 400);
        } else {
            flashResult(false);
            registerWrongItem('word', leftId, context.targetLang);
            registerWrongItem('word', rightId, context.targetLang);
        }

        selectedLeft = null;
        clearSelection();
    });

    return true;
}

const renderers = { A: renderModeA, B: renderModeB, C: renderModeC, D: renderModeD, E: renderModeE, F: renderModeF };
const fallbackModes = {
    A: ['D', 'B'],
    B: ['E', 'A'],
    C: ['A', 'D', 'B'],
    D: ['A', 'B'],
    E: ['B', 'A'],
    F: ['A', 'D', 'B'],
};

function nextExercise() {
    cleanWrongData();
    updatePointsDisplay();

    const gameContent = document.getElementById('gameContent');
    gameContent.innerHTML = '';

    if (!hasTargetLanguages()) {
        renderEmptyState(t('pick_languages'));
        toggleMenu(true);
        setGameVisible(false);
        return;
    }

    const targetLang = chooseTargetLang();
    if (!targetLang) {
        renderEmptyState(t('no_languages'));
        return;
    }

    const context = buildExerciseContext(targetLang);
    if (!context) {
        renderEmptyState(t('no_content'));
        return;
    }

    const wrongItem = chooseWrongItemForTarget(targetLang);
    const firstMode = wrongItem ? chooseRepeatType(wrongItem.type) : chooseGameType(context.level);
    const sequence = [firstMode, ...(fallbackModes[firstMode] || [])];

    for (const mode of sequence) {
        const renderer = renderers[mode];
        if (!renderer) continue;

        const forced = wrongItem && mode === firstMode ? wrongItem : null;
        if (renderer(context, forced)) return;
    }

    renderEmptyState(t('no_content'));
}

function showChart() {
    const overlay = document.getElementById('chartOverlay');
    const tabs = document.getElementById('chartTabs');

    toggleMenu(false);
    overlay.classList.add('active');
    overlay.setAttribute('aria-hidden', 'false');
    document.body.classList.add('no-scroll');
    tabs.innerHTML = '';

    const points = getPointsData();
    const now = Date.now();

    const activeLangs = Object.keys(points).filter((lang) => {
        const perDay = points[lang] || {};
        return Object.entries(perDay).some(([date, value]) => {
            if (Number(value || 0) <= 0) return false;
            const age = now - new Date(date).getTime();
            return age >= 0 && age <= 30 * 24 * 60 * 60 * 1000;
        });
    });

    const allLabel = t('all').toUpperCase();
    const tabItems = [allLabel, ...activeLangs];

    tabItems.forEach((item, index) => {
        const tab = document.createElement('button');
        tab.type = 'button';
        tab.className = `tab${index === 0 ? ' active' : ''}`;
        tab.textContent = item === allLabel ? allLabel : languageLabel(item);
        tab.addEventListener('click', () => {
            tabs.querySelectorAll('.tab').forEach((element) => element.classList.remove('active'));
            tab.classList.add('active');
            buildChart(item === allLabel ? allLabel : item);
        });
        tabs.appendChild(tab);
    });

    buildChart(allLabel);
}

function hideChart() {
    const overlay = document.getElementById('chartOverlay');
    overlay.classList.remove('active');
    overlay.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('no-scroll');

    if (chartInstance) {
        chartInstance.destroy();
        chartInstance = null;
    }
}

function buildChart(lang) {
    if (typeof Chart === 'undefined') return;

    const allLabel = t('all').toUpperCase();
    const ctx = document.getElementById('pointsChart').getContext('2d');
    const points = getPointsData();

    const labels = [];
    const values = [];
    const now = new Date();

    for (let i = 29; i >= 0; i -= 1) {
        const day = new Date(now.getTime() - i * 24 * 60 * 60 * 1000);
        const key = day.toISOString().slice(0, 10);
        labels.push(key.slice(5));

        let total = 0;
        if (lang === allLabel) {
            Object.keys(points).forEach((itemLang) => {
                total += Number((points[itemLang] || {})[key] || 0);
            });
        } else {
            total = Number((points[lang] || {})[key] || 0);
        }
        values.push(total);
    }

    if (chartInstance) chartInstance.destroy();

    const styles = getComputedStyle(document.body);
    const accent = styles.getPropertyValue('--primary-color').trim() || '#0ea5e9';
    const labelColor = styles.getPropertyValue('--text-color').trim() || '#0f172a';
    const gridColor = styles.getPropertyValue('--muted-border').trim() || '#cbd5e1';

    chartInstance = new Chart(ctx, {
        type: 'line',
        data: {
            labels,
            datasets: [{
                data: values,
                borderColor: accent,
                borderWidth: 3,
                pointRadius: 2,
                pointHoverRadius: 5,
                fill: false,
                tension: 0.28,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                x: { ticks: { color: labelColor }, grid: { color: `${gridColor}55` } },
                y: { beginAtZero: true, ticks: { precision: 0, color: labelColor }, grid: { color: `${gridColor}55` } },
            },
        },
    });
}

function startGameFromMenu() {
    settings = buildSettingsFromMenu();
    currentLang = settings.own_language;
    levelMap = { ...settings.levels };
    draftLevels = { ...settings.levels };
    activeLearningLang = settings.active_target_language;
    draftActiveLearningLang = settings.active_target_language;

    applyDarkMode(settings.darkmode === 1);
    saveSettingsCookie(settings);

    renderMenuText();
    renderLearnLanguageCards();
    renderActiveLearningLanguageSelect();
    updatePointsDisplay();

    if (!hasTargetLanguages()) {
        setGameVisible(false);
        toggleMenu(true);
        renderEmptyState(t('pick_languages'));
        return;
    }

    setGameVisible(true);
    toggleMenu(false);
    nextExercise();
}

function bindEvents() {
    const ownSelect = document.getElementById('ownLanguageSelect');
    const darkToggle = document.getElementById('darkModeToggle');
    const activeLearningSelect = document.getElementById('activeLearningLanguageSelect');
    const menu = document.getElementById('menu');
    const menuBackdrop = document.getElementById('menuBackdrop');

    ownSelect.addEventListener('change', () => {
        captureDraftLevelsFromCards();
        delete draftLevels[ownSelect.value];
        if (draftActiveLearningLang === ownSelect.value) {
            draftActiveLearningLang = null;
        }
        renderMenuText();
        renderLearnLanguageCards();
        renderActiveLearningLanguageSelect();
    });

    darkToggle.addEventListener('change', () => {
        applyDarkMode(darkToggle.checked);
        saveSettingsCookie(sanitizeClientSettings({
            own_language: document.getElementById('ownLanguageSelect').value,
            levels: draftLevels,
            darkmode: darkToggle.checked ? 1 : 0,
            active_target_language: draftActiveLearningLang,
        }));
    });

    activeLearningSelect.addEventListener('change', () => {
        draftActiveLearningLang = activeLearningSelect.value || null;
    });

    document.getElementById('startGame').addEventListener('click', startGameFromMenu);
    document.getElementById('menuIcon').addEventListener('click', () => {
        captureDraftLevelsFromCards();
        renderLearnLanguageCards();
        renderActiveLearningLanguageSelect();
        toggleMenu();
    });

    menuBackdrop.addEventListener('click', () => {
        toggleMenu(false);
    });

    document.getElementById('pointsDisplay').addEventListener('click', showChart);
    document.getElementById('returnChart').addEventListener('click', hideChart);

    document.getElementById('chartOverlay').addEventListener('click', (event) => {
        if (event.target === event.currentTarget) hideChart();
    });

    document.addEventListener('click', (event) => {
        if (!menu.classList.contains('active')) return;

        const target = event.target;
        if (!(target instanceof Node)) return;
        if (menu.contains(target) || target === document.getElementById('menuIcon')) return;

        toggleMenu(false);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        hideChart();
        toggleMenu(false);
    });
}

function initialize() {
    settings = sanitizeClientSettings(initialSettings || { own_language: 'en', levels: {}, darkmode: 0, active_target_language: null });
    currentLang = settings.own_language;
    levelMap = { ...settings.levels };
    draftLevels = { ...settings.levels };
    activeLearningLang = settings.active_target_language;
    draftActiveLearningLang = settings.active_target_language;

    document.getElementById('ownLanguageSelect').value = currentLang;
    document.getElementById('darkModeToggle').checked = settings.darkmode === 1;

    applyDarkMode(settings.darkmode === 1);
    renderMenuText();
    renderLearnLanguageCards();
    renderActiveLearningLanguageSelect();
    updatePointsDisplay();
    cleanWrongData();
    bindEvents();

    if (hasTargetLanguages()) {
        setGameVisible(true);
        nextExercise();
    } else {
        setGameVisible(false);
        toggleMenu(true);
        renderEmptyState(t('pick_languages'));
    }
}

document.addEventListener('DOMContentLoaded', initialize);
</script>
</body>
</html>
