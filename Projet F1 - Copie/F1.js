let questions = [];
let i = 0, score = 0, t, time;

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
  const all = document.querySelectorAll('.answer');
  all.forEach(a => a.onclick = null);
  all[questions[i].c].classList.add('good');
  if (k === questions[i].c) score++;
  else if (el) el.classList.add('bad');
  setTimeout(() => {
    i++;
    i < questions.length ? show() : end();
  }, 1200);
}

function end() {
  document.getElementById('bar').style.width = '100%';
  document.getElementById('quizBody').innerHTML = `<div id="result">
    <div class="score">${score}/${questions.length}</div>
    <p>${score >= 4 ? "🏆 Champion du monde !" : score >= 2 ? "🥈 Bon rythme, continue !" : "🔧 Retour au stand…"}</p><br>
    <button class="btn" onclick="location.reload()">Rejouer</button></div>`;
}

initQuiz();