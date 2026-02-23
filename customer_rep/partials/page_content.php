      <?php if ($p === 'home'): ?>
        <!-- HOME -->
        <section class="pxcard">
          <div class="cardhead">
            <div>
              <h2>Home Dashboard</h2>
              <div class="sub">Today's appointments, pending payments, overdue accounts, and new inquiry tickets.</div>
            </div>
            <span class="tag alt"><i data-lucide="radar" style="width:14px;height:14px;"></i>QUEUE</span>
          </div>

          <div class="kpiGrid">
            <?php foreach($kpis as $k): ?>
              <?php
                $tag = strtolower($k['tag']);
                $cls = $tag === 'live' ? 'live' : ($tag === 'pay' ? 'pay' : ($tag === 'due' ? 'due' : 'new'));
              ?>
              <div class="kpi">
                <b><?= h((string)$k['value']) ?></b>
                <span><?= h($k['label']) ?></span>
                <span class="tinyTag <?= h($cls) ?>"><?= h($k['tag']) ?></span>
              </div>
            <?php endforeach; ?>
          </div>

          <div class="sparkBox">
            <div>
              <div class="val">Conversion Rate (7d)</div>
              <div class="sub" style="margin-top:4px;">Your quote->invoice conversion trend.</div>
            </div>
            <svg class="spark" viewBox="0 0 220 46" aria-hidden="true">
              <polyline class="glow" points="<?= h(sparkPoints($conversionSpark)) ?>"></polyline>
              <polyline points="<?= h(sparkPoints($conversionSpark)) ?>"></polyline>
            </svg>
          </div>

          <div class="divider"></div>

          <div class="grid">
            <section class="pxcard">
              <div class="cardhead">
                <div>
                  <h2>AI Window</h2>
                  <div class="sub">Ask for job card drafts, payment reminders, and quote follow-ups.</div>
                </div>
                <span class="tag"><i data-lucide="sparkles" style="width:14px;height:14px;"></i>AI</span>
              </div>

              <div class="terminal">
                <?php foreach($aiDemoChat as $c): ?>
                  <div class="line">
                    <div class="prompt <?= h($c['role']) ?>"><?= strtoupper(h($c['role'])) ?></div>
                    <div class="msg"><?= h($c['text']) ?></div>
                  </div>
                <?php endforeach; ?>
                <div class="casting">
                  AI is scanning...
                  <span class="dots" aria-hidden="true"><i></i><i></i><i></i></span>
                </div>
              </div>

              <div class="inputrow">
                <input class="input" placeholder="e.g. Draft quotation follow-up message for MTC Ltd..." />
                <button class="btn primary" type="button"><i data-lucide="send" style="width:16px;height:16px;"></i>Send</button>
                <button class="btn" type="button"><i data-lucide="lightbulb" style="width:16px;height:16px;"></i>Suggest</button>
              </div>
            </section>

            <section class="pxcard">
              <div class="cardhead">
                <div>
                  <h2>Today's Appointments</h2>
                  <div class="sub">Visits, callbacks, quotation reviews, and payment follow-ups.</div>
                </div>
                <span class="tag alt"><i data-lucide="calendar-clock" style="width:14px;height:14px;"></i>TODAY</span>
              </div>

              <div class="list">
                <?php foreach($todayAppointments as $a): ?>
                  <div class="row">
                    <div>
                      <b><?= h($a['time']) ?> - <?= h($a['customer']) ?></b>
                      <small><?= h($a['reason']) ?></small>
                    </div>
                    <span class="pill <?= h($a['status']) ?>"><?= h($a['status']) ?></span>
                  </div>
                <?php endforeach; ?>
              </div>

              <div class="divider"></div>

              <div class="cardhead">
                <div>
                  <h2>New Inquiry Tickets</h2>
                  <div class="sub">Convert inquiries to job cards or sales quotations.</div>
                </div>
                <span class="tag"><i data-lucide="inbox" style="width:14px;height:14px;"></i>INQUIRIES</span>
              </div>

              <div class="list">
                <?php foreach($newInquiries as $t): ?>
                  <?php $prio = $t['priority']; $prioCls = $prio === 'high' ? 'high' : ($prio === 'med' ? 'med' : 'low'); ?>
                  <div class="row">
                    <div>
                      <b><?= h($t['ticket']) ?> - <?= h($t['customer']) ?></b>
                      <small><?= h($t['summary']) ?> - state: <?= h($t['state']) ?></small>
                    </div>
                    <span class="pill <?= h($prioCls) ?>"><?= h($prio) ?></span>
                  </div>
                <?php endforeach; ?>
              </div>
            </section>
          </div>
        </section>

      <?php elseif ($p === 'job_cards'): ?>
        <!-- JOB CARDS -->
        <section class="pxcard">
          <div class="cardhead">
            <div>
              <h2>Job Cards</h2>
              <div class="sub">Create new, view status, convert customer complaints into specs + parts lists.</div>
            </div>
            <span class="tag alt"><i data-lucide="clipboard-list" style="width:14px;height:14px;"></i>JOBS</span>
          </div>

          <div class="grid">
            <section class="pxcard">
              <div class="cardhead">
                <div>
                  <h2>AI Window</h2>
                  <div class="sub">Draft job cards from customer messages and generate parts/material lists.</div>
                </div>
                <span class="tag"><i data-lucide="sparkles" style="width:14px;height:14px;"></i>AI</span>
              </div>

              <div class="terminal">
                <div class="line"><div class="prompt rep">REP</div><div class="msg">Create job card for Chikondi: "brake squeal + weak grip."</div></div>
                <div class="line"><div class="prompt ai">AI</div><div class="msg">Draft JC created. Suggested checks: pad wear, rotor alignment, cable tension. Parts list ready.</div></div>
                <div class="line"><div class="prompt sys">SYS</div><div class="msg">Once assigned to supervisor/technician, specifications become locked for rep edits.</div></div>
                <div class="casting">AI is preparing... <span class="dots" aria-hidden="true"><i></i><i></i><i></i></span></div>
              </div>

              <div class="inputrow">
                <input class="input" placeholder="e.g. Convert complaint to technical specs + checklist..." />
                <button class="btn primary" type="button"><i data-lucide="send" style="width:16px;height:16px;"></i>Send</button>
                <button class="btn" type="button"><i data-lucide="clipboard-plus" style="width:16px;height:16px;"></i>New Job Card</button>
              </div>
            </section>

            <section class="pxcard">
              <div class="cardhead">
                <div>
                  <h2>Job Card Queue</h2>
                  <div class="sub">Track status and customer feedback. (Demo)</div>
                </div>
                <span class="tag"><i data-lucide="list" style="width:14px;height:14px;"></i>QUEUE</span>
              </div>

              <div class="list">
                <?php foreach($jobCards as $j): ?>
                  <div class="row">
                    <div>
                      <b><?= h($j['jc']) ?> - <?= h($j['customer']) ?></b>
                      <small><?= h($j['issue']) ?> - ETA: <?= h($j['eta']) ?> - <?= h($j['note']) ?></small>
                    </div>
                    <span class="pill <?= h($j['stage']) ?>"><?= h($j['stage']) ?></span>
                  </div>
                <?php endforeach; ?>
              </div>
            </section>
          </div>
        </section>

      <?php elseif ($p === 'customers'): ?>
        <!-- CUSTOMERS -->
        <section class="pxcard">
          <div class="cardhead">
            <div>
              <h2>Customers</h2>
              <div class="sub">Full CRM: contact history, outstanding balances, and quick actions.</div>
            </div>
            <span class="tag alt"><i data-lucide="users" style="width:14px;height:14px;"></i>CRM</span>
          </div>

          <div class="grid">
            <section class="pxcard">
              <div class="cardhead">
                <div>
                  <h2>AI Window</h2>
                  <div class="sub">Summarize customer history and generate follow-up scripts.</div>
                </div>
                <span class="tag"><i data-lucide="sparkles" style="width:14px;height:14px;"></i>AI</span>
              </div>

              <div class="terminal">
                <div class="line"><div class="prompt rep">REP</div><div class="msg">Show ABC Inc outstanding + draft polite reminder.</div></div>
                <div class="line"><div class="prompt ai">AI</div><div class="msg">ABC Inc: INV-0192 USD 150.00, 2 days old. Draft reminder prepared.</div></div>
                <div class="casting">AI is drafting... <span class="dots" aria-hidden="true"><i></i><i></i><i></i></span></div>
              </div>

              <div class="inputrow">
                <input class="input" placeholder="e.g. Create new customer record for..." />
                <button class="btn primary" type="button"><i data-lucide="send" style="width:16px;height:16px;"></i>Send</button>
                <button class="btn" type="button"><i data-lucide="user-plus" style="width:16px;height:16px;"></i>New Customer</button>
              </div>
            </section>

            <section class="pxcard">
              <div class="cardhead">
                <div>
                  <h2>Customer List</h2>
                  <div class="sub">Balances and last contact. (Demo)</div>
                </div>
                <span class="tag"><i data-lucide="contact" style="width:14px;height:14px;"></i>LIST</span>
              </div>

              <div class="list">
                <?php foreach($customers as $c): ?>
                  <div class="row">
                    <div>
                      <b><?= h($c['name']) ?></b>
                      <small><?= h($c['phone']) ?> - balance: <?= h($c['balance']) ?> - last: <?= h($c['last']) ?></small>
                    </div>
                    <span class="pill low"><?= h($c['tier']) ?></span>
                  </div>
                <?php endforeach; ?>
              </div>
            </section>
          </div>
        </section>

      <?php elseif ($p === 'quotations'): ?>
        <!-- QUOTATIONS -->
        <section class="pxcard">
          <div class="cardhead">
            <div>
              <h2>Quotations</h2>
              <div class="sub">Create, send, and track approval status. Convert approved to invoices.</div>
            </div>
            <span class="tag alt"><i data-lucide="file-text" style="width:14px;height:14px;"></i>QTN</span>
          </div>

          <div class="grid">
            <section class="pxcard">
              <div class="cardhead">
                <div>
                  <h2>AI Window</h2>
                  <div class="sub">Draft quotations and generate follow-up sequences until approval.</div>
                </div>
                <span class="tag"><i data-lucide="sparkles" style="width:14px;height:14px;"></i>AI</span>
              </div>

              <div class="terminal">
                <div class="line"><div class="prompt rep">REP</div><div class="msg">Create quotation for MTC Ltd: brake service + cables.</div></div>
                <div class="line"><div class="prompt ai">AI</div><div class="msg">Draft QTN prepared with labor + parts. Want to send now?</div></div>
                <div class="line"><div class="prompt sys">SYS</div><div class="msg">Approval required from customer before invoice conversion.</div></div>
                <div class="casting">AI is assembling... <span class="dots" aria-hidden="true"><i></i><i></i><i></i></span></div>
              </div>

              <div class="inputrow">
                <input class="input" placeholder="e.g. Follow up QTN-0088 with a reminder..." />
                <button class="btn primary" type="button"><i data-lucide="send" style="width:16px;height:16px;"></i>Send</button>
                <button class="btn" type="button"><i data-lucide="file-plus-2" style="width:16px;height:16px;"></i>New Quote</button>
              </div>
            </section>

            <section class="pxcard">
              <div class="cardhead">
                <div>
                  <h2>Quotation Tracker</h2>
                  <div class="sub">Status and follow-up dates. (Demo)</div>
                </div>
                <span class="tag"><i data-lucide="route" style="width:14px;height:14px;"></i>TRACK</span>
              </div>

              <div class="list">
                <?php foreach($quotes as $q): ?>
                  <div class="row">
                    <div>
                      <b><?= h($q['qtn']) ?> - <?= h($q['customer']) ?></b>
                      <small><?= h($q['total']) ?> - follow-up: <?= h($q['follow']) ?></small>
                    </div>
                    <span class="pill <?= h($q['status']) ?>"><?= h($q['status']) ?></span>
                  </div>
                <?php endforeach; ?>
              </div>
            </section>
          </div>
        </section>

      <?php elseif ($p === 'invoices'): ?>
        <!-- INVOICES -->
        <section class="pxcard">
          <div class="cardhead">
            <div>
              <h2>Invoices</h2>
              <div class="sub">View-only invoices linked to approved quotations. Track payments and aging.</div>
            </div>
            <span class="tag alt"><i data-lucide="receipt" style="width:14px;height:14px;"></i>INV</span>
          </div>

          <div class="grid">
            <section class="pxcard">
              <div class="cardhead">
                <div>
                  <h2>AI Window</h2>
                  <div class="sub">Generate payment reminders and call scripts for invoices.</div>
                </div>
                <span class="tag"><i data-lucide="sparkles" style="width:14px;height:14px;"></i>AI</span>
              </div>

              <div class="terminal">
                <div class="line"><div class="prompt rep">REP</div><div class="msg">Draft reminder for INV-0177 (MTC Ltd).</div></div>
                <div class="line"><div class="prompt ai">AI</div><div class="msg">Reminder prepared: confirm transfer reference + deadline. Send via WhatsApp/email?</div></div>
                <div class="casting">AI is drafting... <span class="dots" aria-hidden="true"><i></i><i></i><i></i></span></div>
              </div>

              <div class="inputrow">
                <input class="input" placeholder="e.g. Summarize overdue invoices and priorities..." />
                <button class="btn primary" type="button"><i data-lucide="send" style="width:16px;height:16px;"></i>Send</button>
                <button class="btn warn" type="button"><i data-lucide="bell" style="width:16px;height:16px;"></i>Send Reminder</button>
              </div>
            </section>

            <section class="pxcard">
              <div class="cardhead">
                <div>
                  <h2>Invoice List</h2>
                  <div class="sub">Aging and status. (Demo)</div>
                </div>
                <span class="tag"><i data-lucide="list" style="width:14px;height:14px;"></i>LIST</span>
              </div>

              <div class="list">
                <?php foreach($invoices as $i): ?>
                  <div class="row">
                    <div>
                      <b><?= h($i['inv']) ?> - <?= h($i['customer']) ?></b>
                      <small><?= h($i['total']) ?> - age: <?= h($i['age']) ?></small>
                    </div>
                    <span class="pill <?= h($i['status']) ?>"><?= h($i['status']) ?></span>
                  </div>
                <?php endforeach; ?>
              </div>
            </section>
          </div>
        </section>

      <?php elseif ($p === 'kabaza'): ?>
        <!-- KABAZA -->
        <section class="pxcard">
          <div class="cardhead">
            <div>
              <h2>Kabaza Program</h2>
              <div class="sub">Rental tracking, payment schedules, defaulters list, and reminders.</div>
            </div>
            <span class="tag alt"><i data-lucide="bike" style="width:14px;height:14px;"></i>KABAZA</span>
          </div>

          <div class="grid">
            <section class="pxcard">
              <div class="cardhead">
                <div>
                  <h2>AI Window</h2>
                  <div class="sub">Generate defaulter messages and weekly collection plans.</div>
                </div>
                <span class="tag"><i data-lucide="sparkles" style="width:14px;height:14px;"></i>AI</span>
              </div>

              <div class="terminal">
                <div class="line"><div class="prompt rep">REP</div><div class="msg">List defaulters and draft 3 message templates.</div></div>
                <div class="line"><div class="prompt ai">AI</div><div class="msg">Defaulters found: KZ-014, KZ-003. Templates prepared: polite, firm, final notice.</div></div>
                <div class="casting">AI is composing... <span class="dots" aria-hidden="true"><i></i><i></i><i></i></span></div>
              </div>

              <div class="inputrow">
                <input class="input" placeholder="e.g. Create payment plan reminder for KZ-014..." />
                <button class="btn primary" type="button"><i data-lucide="send" style="width:16px;height:16px;"></i>Send</button>
                <button class="btn warn" type="button"><i data-lucide="message-square" style="width:16px;height:16px;"></i>WhatsApp</button>
              </div>
            </section>

            <section class="pxcard">
              <div class="cardhead">
                <div>
                  <h2>Rental Tracker</h2>
                  <div class="sub">Due dates and status. (Demo)</div>
                </div>
                <span class="tag"><i data-lucide="calendar" style="width:14px;height:14px;"></i>SCHEDULE</span>
              </div>

              <div class="list">
                <?php foreach($kabaza as $k): ?>
                  <div class="row">
                    <div>
                      <b><?= h($k['unit']) ?> - <?= h($k['renter']) ?></b>
                      <small><?= h($k['weekly']) ?> weekly - due: <?= h($k['due']) ?></small>
                    </div>
                    <span class="pill <?= h($k['state']) ?>"><?= h($k['state']) ?></span>
                  </div>
                <?php endforeach; ?>
              </div>
            </section>
          </div>
        </section>

      <?php elseif ($p === 'followups'): ?>
        <!-- FOLLOW-UPS -->
        <section class="pxcard">
          <div class="cardhead">
            <div>
              <h2>Follow-ups</h2>
              <div class="sub">Debt collection tasks, call logs, visit schedules, and reminders.</div>
            </div>
            <span class="tag alt"><i data-lucide="phone-call" style="width:14px;height:14px;"></i>CALLS</span>
          </div>

          <div class="grid">
            <section class="pxcard">
              <div class="cardhead">
                <div>
                  <h2>AI Window</h2>
                  <div class="sub">Generate call scripts, visit plans, and escalation notes.</div>
                </div>
                <span class="tag"><i data-lucide="sparkles" style="width:14px;height:14px;"></i>AI</span>
              </div>

              <div class="terminal">
                <div class="line"><div class="prompt rep">REP</div><div class="msg">Make a call script for MTC Ltd payment follow-up (INV-0177).</div></div>
                <div class="line"><div class="prompt ai">AI</div><div class="msg">Script ready: confirm invoice received, request reference, confirm expected date/time, offer options.</div></div>
                <div class="casting">AI is preparing... <span class="dots" aria-hidden="true"><i></i><i></i><i></i></span></div>
              </div>

              <div class="inputrow">
                <input class="input" placeholder="e.g. Log call result: customer promised payment Friday..." />
                <button class="btn primary" type="button"><i data-lucide="send" style="width:16px;height:16px;"></i>Send</button>
                <button class="btn" type="button"><i data-lucide="phone" style="width:16px;height:16px;"></i>Log Call</button>
              </div>
            </section>

            <section class="pxcard">
              <div class="cardhead">
                <div>
                  <h2>Task Board</h2>
                  <div class="sub">What to do next. (Demo)</div>
                </div>
                <span class="tag"><i data-lucide="check-square" style="width:14px;height:14px;"></i>TASKS</span>
              </div>

              <div class="list">
                <?php foreach($followups as $f): ?>
                  <?php $cls = $f['state'] === 'urgent' ? 'high' : ($f['state'] === 'scheduled' ? 'scheduled' : 'low'); ?>
                  <div class="row">
                    <div>
                      <b><?= h($f['task']) ?> - <?= h($f['when']) ?></b>
                      <small><?= h($f['why']) ?></small>
                    </div>
                    <span class="pill <?= h($cls) ?>"><?= h($f['state']) ?></span>
                  </div>
                <?php endforeach; ?>
              </div>
            </section>
          </div>
        </section>

      <?php elseif ($p === 'delivery'): ?>
        <!-- DELIVERY NOTES -->
        <section class="pxcard">
          <div class="cardhead">
            <div>
              <h2>Delivery Notes</h2>
              <div class="sub">Generate and track delivery confirmations. View-only until payment confirmed.</div>
            </div>
            <span class="tag alt"><i data-lucide="package" style="width:14px;height:14px;"></i>DN</span>
          </div>

          <div class="grid">
            <section class="pxcard">
              <div class="cardhead">
                <div>
                  <h2>AI Window</h2>
                  <div class="sub">Prepare delivery note text and customer pickup instructions.</div>
                </div>
                <span class="tag"><i data-lucide="sparkles" style="width:14px;height:14px;"></i>AI</span>
              </div>

              <div class="terminal">
                <div class="line"><div class="prompt rep">REP</div><div class="msg">Draft delivery note DN for ABC Inc linked to INV-0192.</div></div>
                <div class="line"><div class="prompt ai">AI</div><div class="msg">DN draft prepared. Note: hold release until payment confirmed.</div></div>
                <div class="casting">AI is compiling... <span class="dots" aria-hidden="true"><i></i><i></i><i></i></span></div>
              </div>

              <div class="inputrow">
                <input class="input" placeholder="e.g. Generate pickup instructions + checklist..." />
                <button class="btn primary" type="button"><i data-lucide="send" style="width:16px;height:16px;"></i>Send</button>
                <button class="btn" type="button"><i data-lucide="file" style="width:16px;height:16px;"></i>Generate DN</button>
              </div>
            </section>

            <section class="pxcard">
              <div class="cardhead">
                <div>
                  <h2>Delivery Notes</h2>
                  <div class="sub">Hold/release status. (Demo)</div>
                </div>
                <span class="tag"><i data-lucide="list" style="width:14px;height:14px;"></i>LIST</span>
              </div>

              <div class="list">
                <?php foreach($deliveryNotes as $d): ?>
                  <div class="row">
                    <div>
                      <b><?= h($d['dn']) ?> - <?= h($d['customer']) ?></b>
                      <small>ref: <?= h($d['ref']) ?> - <?= h($d['note']) ?></small>
                    </div>
                    <span class="pill <?= h($d['state']) ?>"><?= h($d['state']) ?></span>
                  </div>
                <?php endforeach; ?>
              </div>
            </section>
          </div>
        </section>

      <?php else: ?>
        <!-- REPORTS -->
        <section class="pxcard">
          <div class="cardhead">
            <div>
              <h2>Reports</h2>
              <div class="sub">Personal performance metrics and conversion rates (demo).</div>
            </div>
            <span class="tag alt"><i data-lucide="bar-chart-3" style="width:14px;height:14px;"></i>STATS</span>
          </div>

          <div class="kpiGrid" style="margin-top:12px;">
            <?php foreach($reportCards as $r): ?>
              <?php
                $tag = strtolower($r['tag']);
                $cls = $tag === 'grow' ? 'grow' : ($tag === 'fast' ? 'fast' : ($tag === 'win' ? 'win' : 'live'));
              ?>
              <div class="kpi">
                <b><?= h($r['value']) ?></b>
                <span><?= h($r['label']) ?></span>
                <span class="tinyTag <?= h($cls) ?>"><?= h($r['tag']) ?></span>
              </div>
            <?php endforeach; ?>
          </div>

          <div class="divider"></div>

          <div class="grid">
            <section class="pxcard">
              <div class="cardhead">
                <div>
                  <h2>AI Window</h2>
                  <div class="sub">Ask AI to summarize your week, propose targets, and list risky accounts.</div>
                </div>
                <span class="tag"><i data-lucide="sparkles" style="width:14px;height:14px;"></i>AI</span>
              </div>

              <div class="terminal">
                <div class="line"><div class="prompt rep">REP</div><div class="msg">Summarize my collections and biggest risks this week.</div></div>
                <div class="line"><div class="prompt ai">AI</div><div class="msg">Collections closed: 12. Main risks: INV-0169 (11d overdue), KZ-014 (late). Suggested plan prepared.</div></div>
                <div class="casting">AI is analyzing... <span class="dots" aria-hidden="true"><i></i><i></i><i></i></span></div>
              </div>

              <div class="inputrow">
                <input class="input" placeholder="e.g. Generate a weekly follow-up schedule..." />
                <button class="btn primary" type="button"><i data-lucide="send" style="width:16px;height:16px;"></i>Send</button>
                <button class="btn" type="button"><i data-lucide="download" style="width:16px;height:16px;"></i>Export</button>
              </div>
            </section>

            <section class="pxcard">
              <div class="cardhead">
                <div>
                  <h2>Role Permissions</h2>
                  <div class="sub">Customer Representative access boundaries.</div>
                </div>
                <span class="tag"><i data-lucide="shield" style="width:14px;height:14px;"></i>ACCESS</span>
              </div>

              <div class="permBox">
                <h3>OK CAN DO</h3>
                <ul class="permList">
                  <?php foreach($permissions_can as $x): ?><li><?= h($x) ?></li><?php endforeach; ?>
                </ul>
              </div>

              <div class="permBox">
                <h3>NO CANNOT DO</h3>
                <ul class="permList">
                  <?php foreach($permissions_cannot as $x): ?><li><?= h($x) ?></li><?php endforeach; ?>
                </ul>
              </div>
            </section>
          </div>
        </section>
      <?php endif; ?>

