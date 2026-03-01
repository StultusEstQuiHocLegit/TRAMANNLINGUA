<?php
// -----------------------------------------------------------------------------
//  index.php
//
//  Main application entry point for TRAMANN LINGUA. This file builds the
//  configuration menu, displays the game area and embeds all client‑side
//  JavaScript that implements the exercise logic, persistence and user
//  interface interactions. See README.md for an overview of the rules and
//  probabilities.
// -----------------------------------------------------------------------------

require_once 'TranslationsUI.php';
$data = include 'TranslationsContent.php';
$words     = $data['words'];
$sentences = $data['sentences'];

// Read settings from cookie (JSON encoded). The cookie stores the learner’s
// native language, the levels for each target language and dark mode.
$settings = [];
if (isset($_COOKIE['settings'])) {
    $tmp = json_decode($_COOKIE['settings'], true);
    if (is_array($tmp)) {
        $settings = $tmp;
    }
}

// Determine own language or fallback to English
$ownLanguage = $settings['own_language'] ?? 'en';

include 'header.php';
?>
<!-- Side menu for selecting languages, levels and dark mode -->
<div id="menu" class="<?php echo empty($settings) ? 'active' : ''; ?>">
    <div class="title"><?php echo htmlspecialchars(getUIString('title', $ownLanguage)); ?></div>
    <div class="card">
        <label><?php echo htmlspecialchars(getUIString('own_language', $ownLanguage)); ?></label>
        <select id="ownLanguageSelect">
            <?php
            $supported = ['en','de','la','es','fr'];
            foreach ($supported as $lang) {
                echo '<option value="' . $lang . '"' . ($lang === $ownLanguage ? ' selected' : '') . '>' . strtoupper($lang) . '</option>';
            }
            ?>
        </select>
    </div>
    <?php
    foreach (['en','de','la','es','fr'] as $lang) {
        if ($lang === $ownLanguage) continue;
        $lvl = $settings['levels'][$lang] ?? 0;
        ?>
        <div class="card">
            <label><?php echo htmlspecialchars(getUIString('language_to_learn', $ownLanguage)); ?> (<?php echo strtoupper($lang); ?>)</label>
            <input type="number" min="0" max="100" step="1" value="<?php echo (int)$lvl; ?>" data-lang="<?php echo $lang; ?>" placeholder="<?php echo htmlspecialchars(getUIString('level_placeholder', $ownLanguage)); ?>">
        </div>
    <?php } ?>
    <div class="darkmode-toggle">
        <span><?php echo htmlspecialchars(getUIString('darkmode', $ownLanguage)); ?></span>
        <input type="checkbox" id="darkModeToggle">
    </div>
    <button id="startGame"><?php echo htmlspecialchars(getUIString('start', $ownLanguage)); ?></button>
    <div class="footer-links">
        <a href="mailto:hi@tnxapi.com?subject=TRAMANN%20LINGUA%20-%20Hi&body=Hi,%0A%0AYOURMESSAGEHERE%0A%0ABest%20regards,%0AYOURNAME" style="opacity:0.5;" target="_blank"><?php echo htmlspecialchars(getUIString('contact', $ownLanguage)); ?></a>
        <a href="https://github.com/StultusEstQuiHocLegit/TRAMANNLINGUA/tree/main" target="_blank" style="opacity:0.5;">
            <?php echo htmlspecialchars(getUIString('open_source_code', $ownLanguage)); ?>
        </a>
        <br><br>
        <a href="../imprint.php" target="_blank" class="low-opacity"><?php echo htmlspecialchars(getUIString('imprint', $ownLanguage)); ?></a>
        <a href="../DataSecurity.php" target="_blank" class="low-opacity"><?php echo htmlspecialchars(getUIString('data_security', $ownLanguage)); ?></a>
        <a href="../GeneralTermsOfService.php" target="_blank" class="low-opacity"><?php echo htmlspecialchars(getUIString('terms', $ownLanguage)); ?></a>
    </div>
</div>

<!-- Game area displayed once settings have been chosen -->
<div id="gameArea" style="<?php echo empty($settings) ? 'display:none;' : ''; ?>">
    <div class="top-bar">
        <span class="menu-icon" id="menuIcon">&#9776;</span>
        <span class="points-display" id="pointsDisplay">0</span>
    </div>
    <div id="gameContent"></div>
</div>

<!-- Chart overlay for progress -->
<div id="chartOverlay">
    <div class="chart-tabs" id="chartTabs"></div>
    <canvas id="pointsChart"></canvas>
    <button id="returnChart"><?php echo htmlspecialchars(getUIString('return', $ownLanguage)); ?></button>
</div>

<script>
// Data from PHP
const words = <?php echo json_encode($words, JSON_UNESCAPED_UNICODE); ?>;
const sentences = <?php echo json_encode($sentences, JSON_UNESCAPED_UNICODE); ?>;
// UI strings for specific keys used in JavaScript
const ui = <?php
    $uiLangs = ['en','de','la','es','fr'];
    $uiKeys  = ['menu','points','return','all','level_up','score_today'];
    $uiObj = [];
    foreach ($uiLangs as $lang) {
        $uiObj[$lang] = [];
        foreach ($uiKeys as $key) {
            $uiObj[$lang][$key] = getUIString($key, $lang);
        }
    }
    echo json_encode($uiObj, JSON_UNESCAPED_UNICODE);
?>;
// Current settings from cookie
let settings = <?php echo json_encode(!empty($settings) ? $settings : null, JSON_UNESCAPED_UNICODE); ?>;
</script>

<script>
// Save settings cookie for 10 years
function saveSettingsCookie(s) {
    const expiry = new Date();
    expiry.setFullYear(expiry.getFullYear() + 10);
    document.cookie = 'settings=' + encodeURIComponent(JSON.stringify(s)) + '; expires=' + expiry.toUTCString() + '; path=/';
}

// Populate form from settings
function populateSettings() {
    const ownLangSelect = document.getElementById('ownLanguageSelect');
    const darkToggle   = document.getElementById('darkModeToggle');
    if (settings) {
        if (settings.own_language) ownLangSelect.value = settings.own_language;
        darkToggle.checked = settings.darkmode === 1;
        document.querySelectorAll('#menu input[type="number"]').forEach((input) => {
            const lang = input.dataset.lang;
            if (settings.levels && settings.levels[lang] !== undefined) {
                input.value = settings.levels[lang];
            }
        });
    } else {
        darkToggle.checked = false;
    }
}

// Toggle menu visibility
function toggleMenu(force) {
    const menu = document.getElementById('menu');
    if (force === true) menu.classList.add('active');
    else if (force === false) menu.classList.remove('active');
    else menu.classList.toggle('active');
}

// Apply dark mode CSS class
function applyDarkMode(dark) {
    document.body.classList.toggle('dark', dark);
}

document.addEventListener('DOMContentLoaded', () => {
    populateSettings();
    if (settings && settings.darkmode) applyDarkMode(true);
    document.getElementById('startGame').addEventListener('click', () => {
        const ownLang = document.getElementById('ownLanguageSelect').value;
        const levels = {};
        document.querySelectorAll('#menu input[type="number"]').forEach((input) => {
            const lang = input.dataset.lang;
            levels[lang] = parseInt(input.value) || 0;
        });
        const dark = document.getElementById('darkModeToggle').checked ? 1 : 0;
        settings = {own_language: ownLang, levels: levels, darkmode: dark};
        saveSettingsCookie(settings);
        window.location.reload();
    });
    document.getElementById('menuIcon').addEventListener('click', () => toggleMenu());
    document.getElementById('pointsDisplay').addEventListener('click', () => showChart());
    document.getElementById('returnChart').addEventListener('click', hideChart);
});
</script>

<script>
// Local storage keys and utilities
const LS_POINTS = 'tramann_points';
const LS_WRONG  = 'tramann_wrong';
const MAX_WRONG_AGE = 30 * 24 * 60 * 60 * 1000;

function getPointsData() {
    try { return JSON.parse(localStorage.getItem(LS_POINTS)) || {}; } catch { return {}; }
}
function savePointsData(d) { localStorage.setItem(LS_POINTS, JSON.stringify(d)); }
function getWrongData() {
    try { return JSON.parse(localStorage.getItem(LS_WRONG)) || []; } catch { return []; }
}
function saveWrongData(d) { localStorage.setItem(LS_WRONG, JSON.stringify(d)); }
function cleanWrongData() {
    let wrong = getWrongData();
    const now = Date.now();
    wrong = wrong.filter(item => (now - item.timestamp) <= MAX_WRONG_AGE && item.correctCount < 2);
    saveWrongData(wrong);
    return wrong;
}
function addWrongItem(item) {
    const wrong = getWrongData();
    wrong.push(item);
    saveWrongData(wrong);
}
function updateWrongItem(type, id, lang) {
    let wrong = getWrongData();
    wrong = wrong.map(item => {
        if (item.type === type && item.id === id && item.lang === lang) {
            item.correctCount = (item.correctCount || 0) + 1;
        }
        return item;
    });
    saveWrongData(wrong);
}
function addPoint(lang) {
    const points = getPointsData();
    const now = new Date();
    const dateKey = now.toISOString().slice(0,10);
    if (!points[lang]) points[lang] = {};
    if (!points[lang][dateKey]) points[lang][dateKey] = 0;
    points[lang][dateKey] += 1;
    savePointsData(points);
}

function chooseGameType(level) {
    let weights = {A:30, B:10, C:10, D:20, E:20, F:10};
    if (level < 20) {
        weights.A += 10;
        weights.D -= 5;
    }
    const sum = Object.values(weights).reduce((a,b) => a + b, 0);
    let r = Math.random() * sum;
    for (const t in weights) {
        if (r < weights[t]) return t;
        r -= weights[t];
    }
    return 'A';
}
function chooseDirection(level) {
    let ratio = 0.7;
    if (level < 40) ratio = 0.6;
    if (level < 30) ratio = 0.5;
    return Math.random() < ratio ? 1 : 2;
}
function getAvailableWords(lang, level) {
    return words.filter(w => w.level <= level && w[lang]);
}
function getAvailableSentences(lang, level) {
    return sentences.filter(s => s.level <= level && s[lang]);
}
function normalise(str) {
    return str.toLowerCase().normalize('NFD').replace(/\p{Diacritic}/gu, '').replace(/[^a-z]/g, '');
}
function isAnswerClose(answer, options) {
    const normAns = normalise(answer.trim());
    for (const opt of options) {
        const normOpt = normalise(opt);
        const maxLen = Math.max(normOpt.length, normAns.length);
        let mismatches = 0;
        for (let i = 0; i < Math.min(normOpt.length, normAns.length); i++) {
            if (normOpt[i] !== normAns[i]) mismatches++;
        }
        mismatches += Math.abs(normOpt.length - normAns.length);
        if ((maxLen - mismatches) / maxLen >= 0.8) return true;
    }
    return false;
}

// State variables
let currentLang = settings ? settings.own_language : 'en';
let levelMap = settings ? (settings.levels || {}) : {};
function updatePointsDisplay() {
    const points = getPointsData();
    const dateKey = new Date().toISOString().slice(0,10);
    let total = 0;
    for (const l in points) {
        total += (points[l][dateKey] || 0);
    }
    const display = document.getElementById('pointsDisplay');
    const label = ui[currentLang] ? ui[currentLang].points : 'points';
    display.textContent = total + ' ' + label;
}

function getTotalPointsForLang(lang) {
    const points = getPointsData();
    let tot = 0;
    if (points[lang]) {
        for (const d in points[lang]) tot += points[lang][d];
    }
    return tot;
}

function varPrimaryColor() {
    return getComputedStyle(document.body).getPropertyValue('--primary-color') || '#5a67d8';
}
function randomConfettiColor() {
    const colours = ['#fcd34d','#60a5fa','#f87171','#34d399','#a78bfa'];
    return colours[Math.floor(Math.random() * colours.length)];
}

function playLevelUp() {
    const overlay = document.createElement('div');
    overlay.className = 'confetti-container';
    const msg = document.createElement('div');
    msg.textContent = ui[currentLang] ? ui[currentLang].level_up : 'LEVEL UP!';
    msg.style.position = 'fixed';
    msg.style.top = '50%';
    msg.style.left = '50%';
    msg.style.transform = 'translate(-50%, -50%)';
    msg.style.fontSize = '3em';
    msg.style.fontWeight = 'bold';
    msg.style.color = varPrimaryColor();
    msg.style.zIndex = '3100';
    document.body.appendChild(overlay);
    document.body.appendChild(msg);
    for (let i = 0; i < 100; i++) {
        const conf = document.createElement('div');
        conf.className = 'confetti';
        conf.style.left = Math.random() * 100 + '%';
        conf.style.backgroundColor = randomConfettiColor();
        overlay.appendChild(conf);
    }
    function remove() {
        overlay.remove();
        msg.remove();
    }
    setTimeout(remove, 2000);
    document.addEventListener('click', remove, { once: true });
}

function handleResult(correct, type, id, lang) {
    document.body.style.transition = 'box-shadow 0.3s';
    document.body.style.boxShadow = correct ? '0 0 10px 2px #4CAF50' : '0 0 10px 2px #f44336';
    setTimeout(() => { document.body.style.boxShadow = 'none'; }, 300);
    if (correct) {
        addPoint(lang);
        updateWrongItem(type, id, lang);
        const total = getTotalPointsForLang(lang);
        const newLevel = Math.min(100, Math.floor(total / 100));
        if (newLevel > (levelMap[lang] || 0)) {
            levelMap[lang] = newLevel;
            playLevelUp();
        }
    } else {
        addWrongItem({ type: type, id: id, lang: lang, timestamp: Date.now(), correctCount: 0 });
    }
    setTimeout(() => nextExercise(), 400);
}

function chooseTargetLang() {
    const langs = Object.keys(levelMap).filter(l => levelMap[l] >= 0);
    if (langs.length === 0) return null;
    return langs[Math.floor(Math.random() * langs.length)];
}

function nextExercise() {
    cleanWrongData();
    updatePointsDisplay();
    const gameContent = document.getElementById('gameContent');
    gameContent.innerHTML = '';
    const targetLang = chooseTargetLang();
    if (!targetLang) return;
    const userLevel = levelMap[targetLang] || 0;
    // pick a wrong item with 50% chance
    const wrong = cleanWrongData();
    let exercise = null;
    if (wrong.length > 0 && Math.random() < 0.5) {
        const w = wrong[Math.floor(Math.random() * wrong.length)];
        exercise = { type: w.type === 'sentence' ? (Math.random() < 0.5 ? 'B' : 'E') : 'A', id: w.id, repeat: true, lang: w.lang };
    }
    if (!exercise) {
        const gameType = chooseGameType(userLevel);
        exercise = { type: gameType };
    }
    const direction = chooseDirection(userLevel);
    let ownLang = currentLang;
    let learnLang = targetLang;
    if (direction === 2) {
        [ownLang, learnLang] = [learnLang, ownLang];
    }
    // Define helper to ensure available items
    function fallbackToSentence() {
        exercise.type = 'B';
    }
    if (exercise.type === 'A' || exercise.type === 'C' || exercise.type === 'D') {
        const avail = getAvailableWords(learnLang, userLevel);
        if (avail.length === 0) { fallbackToSentence(); }
        else {
            const word = exercise.repeat ? words.find(w => w.id === exercise.id) : avail[Math.floor(Math.random() * avail.length)];
            const correctTranslations = word[learnLang];
            const questionText = direction === 1 ? word[ownLang][0] : word[learnLang][0];
            if (exercise.type === 'A') {
                // Multiple choice
                const opts = [];
                opts.push(correctTranslations[0]);
                while (opts.length < 3) {
                    const candidate = avail[Math.floor(Math.random() * avail.length)][learnLang][0];
                    if (!opts.includes(candidate)) opts.push(candidate);
                }
                opts.sort(() => Math.random() - 0.5);
                const qElem = document.createElement('div');
                qElem.textContent = questionText;
                qElem.style.fontSize = '1.5em';
                gameContent.appendChild(qElem);
                const btnWrap = document.createElement('div');
                btnWrap.className = 'option-buttons';
                opts.forEach(opt => {
                    const btn = document.createElement('button');
                    btn.textContent = opt;
                    btn.addEventListener('click', () => {
                        const correct = correctTranslations.some(t => normalise(t) === normalise(opt));
                        handleResult(correct, 'word', word.id, targetLang);
                    });
                    btnWrap.appendChild(btn);
                });
                gameContent.appendChild(btnWrap);
                return;
            }
            if (exercise.type === 'C') {
                const emoji = word.emojis[0];
                const qElem = document.createElement('div');
                qElem.textContent = emoji;
                qElem.style.fontSize = '4em';
                gameContent.appendChild(qElem);
                const opts = [];
                opts.push(correctTranslations[0]);
                while (opts.length < 3) {
                    const candidate = avail[Math.floor(Math.random() * avail.length)][learnLang][0];
                    if (!opts.includes(candidate)) opts.push(candidate);
                }
                opts.sort(() => Math.random() - 0.5);
                const btnWrap = document.createElement('div');
                btnWrap.className = 'option-buttons';
                opts.forEach(opt => {
                    const btn = document.createElement('button');
                    btn.textContent = opt;
                    btn.addEventListener('click', () => {
                        const correct = correctTranslations.some(t => normalise(t) === normalise(opt));
                        handleResult(correct, 'word', word.id, targetLang);
                    });
                    btnWrap.appendChild(btn);
                });
                gameContent.appendChild(btnWrap);
                return;
            }
            if (exercise.type === 'D') {
                const qElem = document.createElement('div');
                qElem.textContent = questionText;
                qElem.style.fontSize = '1.5em';
                gameContent.appendChild(qElem);
                const input = document.createElement('input');
                input.type = 'text';
                input.style.padding = '10px';
                input.style.marginTop = '10px';
                input.style.width = '80%';
                const submit = document.createElement('button');
                submit.textContent = 'OK';
                submit.style.marginTop = '10px';
                submit.addEventListener('click', () => {
                    const ans = input.value;
                    const correct = isAnswerClose(ans, correctTranslations);
                    handleResult(correct, 'word', word.id, targetLang);
                });
                input.addEventListener('keypress', (e) => { if (e.key === 'Enter') submit.click(); });
                gameContent.appendChild(input);
                gameContent.appendChild(submit);
                return;
            }
        }
    }
    if (exercise.type === 'B') {
        const availS = getAvailableSentences(learnLang, userLevel);
        if (availS.length === 0) return;
        const sentence = exercise.repeat ? sentences.find(s => s.id === exercise.id) : availS[Math.floor(Math.random() * availS.length)];
        const correctAns = sentence[learnLang];
        const qText = direction === 1 ? sentence[ownLang] : sentence[learnLang];
        const qElem = document.createElement('div');
        qElem.textContent = qText;
        qElem.style.fontSize = '1.2em';
        gameContent.appendChild(qElem);
        const input = document.createElement('input');
        input.type = 'text';
        input.style.padding = '10px';
        input.style.marginTop = '10px';
        input.style.width = '80%';
        const submit = document.createElement('button');
        submit.textContent = 'OK';
        submit.style.marginTop = '10px';
        submit.addEventListener('click', () => {
            const ans = input.value;
            const correct = isAnswerClose(ans, [correctAns]);
            handleResult(correct, 'sentence', sentence.id, targetLang);
        });
        input.addEventListener('keypress', (e) => { if (e.key === 'Enter') submit.click(); });
        gameContent.appendChild(input);
        gameContent.appendChild(submit);
        return;
    }
    if (exercise.type === 'E') {
        const availS = getAvailableSentences(learnLang, userLevel);
        if (availS.length === 0) return;
        const sentence = exercise.repeat ? sentences.find(s => s.id === exercise.id) : availS[Math.floor(Math.random() * availS.length)];
        const source = direction === 1 ? sentence[ownLang] : sentence[learnLang];
        const target = direction === 1 ? sentence[learnLang] : sentence[ownLang];
        const wordsArr = target.split(' ');
        const shuffled = wordsArr.slice().sort(() => Math.random() - 0.5);
        const qElem = document.createElement('div');
        qElem.textContent = source;
        qElem.style.fontSize = '1.2em';
        gameContent.appendChild(qElem);
        const selected = document.createElement('div');
        selected.className = 'word-selected';
        const bank = document.createElement('div');
        bank.className = 'word-bank';
        shuffled.forEach(w => {
            const card = document.createElement('div');
            card.className = 'word-card';
            card.textContent = w;
            card.addEventListener('click', () => {
                if (card.classList.contains('selected')) {
                    card.classList.remove('selected');
                    bank.appendChild(card);
                } else {
                    card.classList.add('selected');
                    selected.appendChild(card);
                }
            });
            bank.appendChild(card);
        });
        gameContent.appendChild(selected);
        gameContent.appendChild(bank);
        const submit = document.createElement('button');
        submit.textContent = 'OK';
        submit.style.marginTop = '10px';
        submit.addEventListener('click', () => {
            const constructed = Array.from(selected.children).map(c => c.textContent).join(' ');
            const correct = normalise(constructed) === normalise(target);
            handleResult(correct, 'sentence', sentence.id, targetLang);
        });
        gameContent.appendChild(submit);
        return;
    }
    if (exercise.type === 'F') {
        const avail = getAvailableWords(learnLang, userLevel);
        if (avail.length < 5) return;
        const chosen = [];
        while (chosen.length < 5) {
            const candidate = avail[Math.floor(Math.random() * avail.length)];
            if (!chosen.includes(candidate)) chosen.push(candidate);
        }
        const left = document.createElement('div');
        left.className = 'word-bank';
        const right = document.createElement('div');
        right.className = 'word-bank';
        chosen.forEach(word => {
            const leftCard = document.createElement('div');
            leftCard.className = 'word-card';
            leftCard.textContent = direction === 1 ? word[ownLang][0] : word[learnLang][0];
            leftCard.dataset.id = word.id;
            left.appendChild(leftCard);
            const rightCard = document.createElement('div');
            rightCard.className = 'word-card';
            rightCard.textContent = direction === 1 ? word[learnLang][0] : word[ownLang][0];
            rightCard.dataset.id = word.id;
            right.appendChild(rightCard);
        });
        // shuffle right
        for (let i = right.children.length - 1; i >= 0; i--) {
            right.appendChild(right.children[Math.random() * right.children.length | 0]);
        }
        gameContent.appendChild(left);
        gameContent.appendChild(right);
        let selectedLeft = null;
        function clearSel() {
            document.querySelectorAll('.word-card').forEach(c => c.classList.remove('selected'));
        }
        function removePair(id) {
            [left, right].forEach(container => {
                const card = Array.from(container.children).find(c => c.dataset.id === id.toString());
                if (card) {
                    const placeholder = document.createElement('div');
                    placeholder.className = 'word-card';
                    placeholder.style.visibility = 'hidden';
                    placeholder.textContent = card.textContent;
                    container.replaceChild(placeholder, card);
                }
            });
        }
        left.addEventListener('click', (e) => {
            const el = e.target;
            if (!el.classList.contains('word-card')) return;
            if (el.style.visibility === 'hidden') return;
            clearSel();
            el.classList.add('selected');
            selectedLeft = el;
        });
        right.addEventListener('click', (e) => {
            const el = e.target;
            if (!el.classList.contains('word-card')) return;
            if (el.style.visibility === 'hidden') return;
            if (!selectedLeft) return;
            if (selectedLeft.dataset.id === el.dataset.id) {
                removePair(selectedLeft.dataset.id);
                addPoint(targetLang);
                updateWrongItem('word', parseInt(selectedLeft.dataset.id), targetLang);
            } else {
                addWrongItem({ type:'word', id: parseInt(selectedLeft.dataset.id), lang: targetLang, timestamp: Date.now(), correctCount: 0 });
                addWrongItem({ type:'word', id: parseInt(el.dataset.id), lang: targetLang, timestamp: Date.now(), correctCount: 0 });
            }
            selectedLeft = null;
            clearSel();
            const remaining = Array.from(left.children).filter(c => c.style.visibility !== 'hidden');
            if (remaining.length === 0) nextExercise();
        });
        return;
    }
}

// Chart display functions
let chartInstance = null;
function showChart() {
    const overlay = document.getElementById('chartOverlay');
    overlay.classList.add('active');
    const tabs = document.getElementById('chartTabs');
    tabs.innerHTML = '';
    const points = getPointsData();
    const languages = Object.keys(points);
    const now = new Date();
    function hasRecentPoints(lang) {
        const data = points[lang];
        return Object.keys(data).some(date => {
            const d = new Date(date);
            return (now - d) <= 30 * 24 * 60 * 60 * 1000 && data[date] > 0;
        });
    }
    const list = ['ALL', ...languages.filter(l => hasRecentPoints(l))];
    list.forEach(l => {
        const tab = document.createElement('div');
        tab.className = 'tab';
        tab.textContent = l;
        if (l === 'ALL') tab.classList.add('active');
        tab.addEventListener('click', () => {
            tabs.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
            tab.classList.add('active');
            buildChart(l);
        });
        tabs.appendChild(tab);
    });
    buildChart('ALL');
}
function hideChart() {
    const overlay = document.getElementById('chartOverlay');
    overlay.classList.remove('active');
    if (chartInstance) { chartInstance.destroy(); chartInstance = null; }
}
function buildChart(lang) {
    const ctx = document.getElementById('pointsChart').getContext('2d');
    const points = getPointsData();
    const now = new Date();
    const labels = [];
    const data = [];
    for (let i = 29; i >= 0; i--) {
        const date = new Date(now.getTime() - i * 24 * 60 * 60 * 1000);
        const key = date.toISOString().slice(0,10);
        labels.push(key.substring(5));
        let cnt = 0;
        if (lang === 'ALL') {
            for (const l in points) {
                cnt += (points[l][key] || 0);
            }
        } else {
            cnt = (points[lang] && points[lang][key]) || 0;
        }
        data.push(cnt);
    }
    if (chartInstance) chartInstance.destroy();
    chartInstance = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: ui[currentLang] ? ui[currentLang].points : 'points',
                data: data,
                fill: false,
                borderColor: varPrimaryColor(),
                tension: 0.2
            }]
        },
        options: {
            scales: {
                y: { beginAtZero: true, ticks: { precision: 0 } }
            },
            plugins: { legend: { display: false } },
            responsive: true,
            maintainAspectRatio: false
        }
    });
}

// Initialise first exercise if settings exist
if (settings) {
    document.addEventListener('DOMContentLoaded', () => {
        nextExercise();
    });
}
</script>
</body>
</html>