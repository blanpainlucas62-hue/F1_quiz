let questions = [];
let i = 0, score = 0, t, time;
let maxTime = 0;  // durée accordée par question
let bonus = 0;    // secondes restantes cumulées sur les bonnes réponses (bonus de rapidité)
let duree = 0;    // temps total passé à répondre

// Racine du site, déduite de l'adresse de ce script (F1.js est à la racine) : fonctionne depuis n'importe quel dossier
const RACINE = (document.currentScript && document.currentScript.src)
  ? document.currentScript.src.replace(/F1\.js.*$/, '') : '../';
// Identifiant du quiz : écrit dans la page (data-quiz) ; à défaut, on prend le nom du dossier
const dossier = decodeURIComponent(location.pathname.split('/').slice(-2, -1)[0] || '');
const quizEl = document.getElementById('quiz');
const categorie = (quizEl && quizEl.dataset.quiz) || dossier;

async function initQuiz() {
  try {
    const res = await fetch('get_questions.php');// récupére les données du php
    questions = await res.json();

    if (questions.error || questions.length === 0) {
      document.getElementById('question').textContent = "Erreur lors du chargement des questions.";
      return;
    }

    show();
  } catch (err) {
    document.getElementById('question').textContent = "Impossible de joindre la base de données.";
    console.error(err);
  }
}

function show() {
  const q = questions[i];
  document.getElementById('qnum').textContent = `Question ${i + 1}/${questions.length}`;
  document.getElementById('bar').style.width = (i / questions.length * 100) + '%';
  document.getElementById('question').textContent = q.q;
  const box = document.getElementById('answers');
  box.innerHTML = '';
  q.a.forEach((txt, k) => {
    const d = document.createElement('div');
    d.className = 'answer';
    d.textContent = txt;
    d.onclick = () => pick(k, d);
    box.appendChild(d);
  });
  time = questions.length*5;
  maxTime = time;
  document.getElementById('time').textContent = time;
  clearInterval(t);
  t = setInterval(() => {
    time--;
    document.getElementById('time').textContent = time;
    if (time <= 0) pick(-1);
  }, 1000);
}

function pick(k, el) {
  clearInterval(t);
  const restant = Math.max(time, 0);
  duree += maxTime - restant;
  const all = document.querySelectorAll('.answer');
  all.forEach(a => a.onclick = null);
  all[questions[i].c].classList.add('good');
  if (k === questions[i].c) { score++; bonus += restant; }
  else if (el) el.classList.add('bad');
  setTimeout(() => {
    i++;
    i < questions.length ? show() : end();
  }, 1200);
}

async function end() {
  document.getElementById('bar').style.width = '100%';
  const points = score * 100 + bonus;
  document.getElementById('quizBody').innerHTML = `<div id="result">
    <div class="score">${score}/${questions.length}</div>
    <p>${score >= 4 ? "🏆 Champion du monde !" : score >= 2 ? "🥈 Bon rythme, continue !" : "🔧 Retour au stand…"}</p>
    <p><strong>${points} points</strong> (${score} × 100 + ${bonus} de bonus rapidité)</p>
    <p id="saveInfo">Enregistrement du score…</p><br>
    <button class="btn" onclick="location.reload()">Rejouer</button>
    <a class="btn" href="${RACINE}quiz.php">Autres quiz</a>
    <a class="btn" href="${RACINE}classement.php">Classement</a></div>`;

  // Envoi du résultat : le serveur recalcule le score et l'enregistre si le joueur est connecté
  const info = document.getElementById('saveInfo');
  try {
    const res = await fetch(RACINE + 'save_score.php', {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ categorie: categorie, bonnes: score, total: questions.length, bonus: bonus, duree: duree })
    });
    let data = null;
    try { data = await res.json(); } catch (e) { /* réponse non JSON */ }

    if (res.status === 401) {
      info.innerHTML = `⚠ Tu n'es pas connecté : score <strong>non enregistré</strong>. <a href="${RACINE}login.php">Connecte-toi</a> ou <a href="${RACINE}register.php">crée un compte</a> pour apparaître au classement.`;
    } else if (data && data.ok) {
      info.innerHTML = `✅ Score enregistré ! Tu es n°${Number(data.rang)} au <a href="${RACINE}classement.php">classement</a> (${Number(data.total_points)} pts).`;
    } else if (data && data.error) {
      info.textContent = `⚠ Score non enregistré : ${data.error} (code ${res.status}).`;
    } else if (res.status === 404) {
      info.textContent = "⚠ Score non enregistré : save_score.php est introuvable (il doit être à la racine du site).";
    } else {
      info.textContent = `⚠ Score non enregistré : réponse inattendue du serveur (code ${res.status}). Ouvre diagnostic.php pour en savoir plus.`;
    }
  } catch (err) {
    info.textContent = "⚠ Score non enregistré : serveur injoignable.";
    console.error(err);
  }
}

initQuiz();