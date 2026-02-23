  <script>
    if (window.lucide) lucide.createIcons();

    const aiModal = document.getElementById('aiModal');
    const openAi = document.getElementById('openAi');
    const openAi2 = document.getElementById('openAi2');
    const aiClose = document.getElementById('aiClose');
    const aiBackdrop = document.getElementById('aiBackdrop');

    function openModal(){ aiModal.classList.add('open'); aiModal.setAttribute('aria-hidden','false'); }
    function closeModal(){ aiModal.classList.remove('open'); aiModal.setAttribute('aria-hidden','true'); }

    openAi?.addEventListener('click', openModal);
    openAi2?.addEventListener('click', openModal);
    aiClose?.addEventListener('click', closeModal);
    aiBackdrop?.addEventListener('click', closeModal);
    document.addEventListener('keydown', (e)=>{ if(e.key === 'Escape') closeModal(); });

    const currentPage = <?= json_encode($p, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

    function appendTerminalLine(terminal, role, text) {
      if (!terminal) return null;
      const line = document.createElement('div');
      line.className = 'line';

      const prompt = document.createElement('div');
      prompt.className = `prompt ${role}`;
      prompt.textContent = role === 'rep' ? 'REP' : (role === 'ai' ? 'AI' : 'SYS');

      const msg = document.createElement('div');
      msg.className = 'msg';
      msg.textContent = text;

      line.append(prompt, msg);
      const casting = terminal.querySelector('.casting');
      if (casting) terminal.insertBefore(line, casting);
      else terminal.appendChild(line);

      terminal.scrollTop = terminal.scrollHeight;
      return line;
    }

    async function sendToAi(row) {
      const input = row.querySelector('.input');
      const sendBtn = row.querySelector('.btn.primary');
      if (!input || !sendBtn) return;

      const message = input.value.trim();
      if (!message) return;

      const panel = row.closest('.pxcard');
      const terminal = panel ? panel.querySelector('.terminal') : null;
      if (!terminal) return;

      appendTerminalLine(terminal, 'rep', message);
      input.value = '';

      const pendingLine = appendTerminalLine(terminal, 'ai', 'Thinking...');
      const pendingMsg = pendingLine ? pendingLine.querySelector('.msg') : null;

      sendBtn.disabled = true;
      input.disabled = true;

      try {
        const res = await fetch(window.location.pathname + '?ai=chat', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ message, page: currentPage }),
        });

        let data = null;
        try { data = await res.json(); } catch (_) {}

        if (!res.ok || !data || !data.ok) {
          const errText = (data && data.error) ? data.error : `Request failed (${res.status})`;
          if (pendingLine) {
            pendingLine.querySelector('.prompt')?.classList.remove('ai');
            pendingLine.querySelector('.prompt')?.classList.add('sys');
          }
          if (pendingMsg) pendingMsg.textContent = `AI unavailable: ${errText}`;
          return;
        }

        if (pendingMsg) pendingMsg.textContent = data.reply || 'No response text received.';
      } catch (err) {
        if (pendingLine) {
          pendingLine.querySelector('.prompt')?.classList.remove('ai');
          pendingLine.querySelector('.prompt')?.classList.add('sys');
        }
        if (pendingMsg) pendingMsg.textContent = 'AI unavailable: Network error.';
      } finally {
        sendBtn.disabled = false;
        input.disabled = false;
        input.focus();
      }
    }

    document.querySelectorAll('.inputrow').forEach((row) => {
      const input = row.querySelector('.input');
      const sendBtn = row.querySelector('.btn.primary');
      if (!input || !sendBtn) return;

      sendBtn.addEventListener('click', () => sendToAi(row));
      input.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
          e.preventDefault();
          sendToAi(row);
        }
      });
    });
  </script>

