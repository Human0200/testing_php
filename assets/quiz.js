(() => {
  const state = {
    index: 0,
    answered: false,
    selected: null,
  };

  const els = {
    counter: document.getElementById('counter'),
    bar: document.getElementById('bar'),
    question: document.getElementById('question'),
    options: document.getElementById('options'),
    feedback: document.getElementById('feedback'),
    feedbackTitle: document.getElementById('feedback-title'),
    feedbackText: document.getElementById('feedback-text'),
    checkBtn: document.getElementById('check-btn'),
    nextBtn: document.getElementById('next-btn'),
    error: document.getElementById('error'),
  };

  function appendInlineCode(parent, text) {
    const parts = String(text).split(/(`[^`]+`)/g);
    parts.forEach((part) => {
      if (part.startsWith('`') && part.endsWith('`') && part.length >= 2) {
        const code = document.createElement('code');
        code.className = 'inline-code';
        code.textContent = part.slice(1, -1);
        parent.appendChild(code);
      } else if (part !== '') {
        parent.appendChild(document.createTextNode(part));
      }
    });
  }

  function renderRichText(target, rawText) {
    target.innerHTML = '';
    const text = String(rawText ?? '');
    const blockRegex = /```(?:[a-zA-Z0-9_-]+)?\n([\s\S]*?)```/g;
    let lastIndex = 0;
    let match;

    while ((match = blockRegex.exec(text)) !== null) {
      if (match.index > lastIndex) {
        appendInlineCode(target, text.slice(lastIndex, match.index).replace(/\n+$/, ''));
      }
      const pre = document.createElement('pre');
      pre.className = 'code-block';
      const code = document.createElement('code');
      code.textContent = match[1].replace(/\n+$/, '');
      pre.appendChild(code);
      target.appendChild(pre);
      lastIndex = blockRegex.lastIndex;
    }

    if (lastIndex < text.length) {
      const rest = text.slice(lastIndex).replace(/^\n+/, '');
      if (rest !== '') {
        appendInlineCode(target, rest);
      }
    }
  }

  function currentQuestion() {
    return window.QUIZ.questions[state.index];
  }

  function render() {
    const q = currentQuestion();
    const n = state.index + 1;
    const total = window.QUIZ.total;

    els.counter.textContent = `Вопрос ${n} из ${total}`;
    els.bar.style.width = `${(n / total) * 100}%`;
    renderRichText(els.question, q.question);
    els.options.innerHTML = '';
    els.feedback.className = 'feedback';
    els.feedbackTitle.textContent = '';
    els.feedbackText.textContent = '';
    els.error.classList.remove('show');
    els.error.textContent = '';
    state.answered = false;
    state.selected = null;
    els.checkBtn.hidden = false;
    els.checkBtn.disabled = false;
    els.nextBtn.hidden = true;
    els.nextBtn.textContent = n === total ? 'К результатам' : 'Далее';

    q.options.forEach((opt) => {
      const label = document.createElement('label');
      label.className = 'option';
      label.dataset.optionId = opt.id;

      const input = document.createElement('input');
      input.type = 'radio';
      input.name = 'answer';
      input.value = opt.id;

      const text = document.createElement('span');
      appendInlineCode(text, opt.text);

      label.appendChild(input);
      label.appendChild(text);

      label.addEventListener('click', () => {
        if (state.answered) return;
        state.selected = opt.id;
        els.options.querySelectorAll('.option').forEach((el) => el.classList.remove('selected'));
        label.classList.add('selected');
        input.checked = true;
      });

      els.options.appendChild(label);
    });
  }

  async function checkAnswer() {
    if (state.answered) return;
    if (!state.selected) {
      els.error.textContent = 'Выберите вариант ответа';
      els.error.classList.add('show');
      return;
    }

    els.error.classList.remove('show');
    els.checkBtn.disabled = true;

    const q = currentQuestion();
    try {
      const res = await fetch('answer.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          question_id: q.id,
          selected_option_id: state.selected,
        }),
      });
      const data = await res.json();
      if (!data.ok) {
        throw new Error(data.error || 'Не удалось проверить ответ');
      }

      state.answered = true;
      els.checkBtn.hidden = true;
      els.nextBtn.hidden = false;

      els.options.querySelectorAll('.option').forEach((el) => {
        const id = el.dataset.optionId;
        if (id === data.correct_option_id) {
          el.classList.add('correct');
        }
        if (id === state.selected && !data.correct) {
          el.classList.add('wrong');
        }
      });

      if (data.correct) {
        els.feedback.className = 'feedback show ok';
        els.feedbackTitle.textContent = 'Верно';
        renderRichText(els.feedbackText, data.explanation || 'Можно переходить к следующему вопросу.');
      } else {
        els.feedback.className = 'feedback show bad';
        els.feedbackTitle.textContent = 'Неверно';
        renderRichText(els.feedbackText, data.explanation || 'Пояснение недоступно.');
      }
    } catch (err) {
      els.error.textContent = err.message || 'Ошибка проверки';
      els.error.classList.add('show');
      els.checkBtn.disabled = false;
    }
  }

  function next() {
    if (!state.answered) return;
    if (state.index >= window.QUIZ.total - 1) {
      window.location.href = 'result.php';
      return;
    }
    state.index += 1;
    render();
  }

  els.checkBtn.addEventListener('click', checkAnswer);
  els.nextBtn.addEventListener('click', next);
  render();
})();
