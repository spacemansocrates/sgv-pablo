  <!-- AI CONSOLE MODAL -->
  <div class="modal" id="aiModal" aria-hidden="true">
    <div class="backdrop" id="aiBackdrop"></div>
    <div class="sheet">
      <section class="pxcard glow">
        <div class="cardhead" style="margin-bottom:0;">
          <div>
            <h2>AI Console</h2>
            <div class="sub">Use the AI to draft job cards, quotations, reminders, and follow-up plans. (UI demo)</div>
          </div>
          <div style="display:flex; gap:10px; align-items:center;">
            <button class="btn" id="aiClose" type="button"><i data-lucide="x" style="width:16px;height:16px;"></i>Close</button>
            <button class="btn good" type="button"><i data-lucide="check" style="width:16px;height:16px;"></i>Use Draft</button>
          </div>
        </div>

        <div class="divider"></div>

        <div class="terminal">
          <div class="line"><div class="prompt rep">REP</div><div class="msg">Draft WhatsApp reminder for Kabaza #14 late payment.</div></div>
          <div class="line"><div class="prompt ai">AI</div><div class="msg">Template prepared (polite + firm). Want it in Chichewa + English?</div></div>
          <div class="line"><div class="prompt sys">SYS</div><div class="msg">Guardrails: no inventory release, no pricing edits, no approvals without customer confirmation.</div></div>
          <div class="casting">AI is ready... <span class="dots" aria-hidden="true"><i></i><i></i><i></i></span></div>
        </div>

        <div class="inputrow">
          <input class="input" placeholder="Ask the AI to draft something..." />
          <button class="btn primary" type="button"><i data-lucide="send" style="width:16px;height:16px;"></i>Send</button>
          <button class="btn" type="button"><i data-lucide="lightbulb" style="width:16px;height:16px;"></i>Suggest</button>
        </div>
      </section>
    </div>
  </div>


