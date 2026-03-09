<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($appName ?? 'TeleNote', ENT_QUOTES, 'UTF-8') ?> — Setup</title>
    <meta name="description" content="Configure your TeleNote bot token to get started. Channels and groups are auto-detected.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --bg: #0b0f19;
            --surface: rgba(255,255,255,0.04);
            --surface-hover: rgba(255,255,255,0.07);
            --border: rgba(255,255,255,0.09);
            --border-focus: #3b82f6;
            --text: #f1f5f9;
            --muted: #94a3b8;
            --accent: #3b82f6;
            --accent-hover: #2563eb;
            --success: #10b981;
            --error: #ef4444;
            --radius: 16px;
        }

        body {
            font-family: 'Inter', system-ui, sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-start;
            padding: 48px 16px 80px;
            -webkit-font-smoothing: antialiased;
        }

        body::before {
            content: '';
            position: fixed;
            top: -200px;
            left: 50%;
            transform: translateX(-50%);
            width: 700px;
            height: 500px;
            background: radial-gradient(ellipse at center, rgba(59,130,246,0.13) 0%, transparent 70%);
            pointer-events: none;
            z-index: 0;
        }

        .page-wrap {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 480px;
        }

        /* Brand */
        .brand {
            text-align: center;
            margin-bottom: 36px;
        }
        .brand-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 56px;
            height: 56px;
            border-radius: 16px;
            background: linear-gradient(135deg, #1d4ed8 0%, #3b82f6 100%);
            box-shadow: 0 8px 32px rgba(59,130,246,0.35);
            margin-bottom: 14px;
        }
        .brand-icon svg { width: 28px; height: 28px; fill: #fff; }
        .brand h1 {
            font-size: 26px;
            font-weight: 800;
            letter-spacing: -0.5px;
            color: #fff;
        }
        .brand p {
            margin-top: 6px;
            font-size: 14px;
            color: var(--muted);
        }

        /* Progress stepper */
        .stepper {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0;
            margin-bottom: 28px;
        }
        .step {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 6px;
            flex: 1;
            position: relative;
        }
        .step:not(:last-child)::after {
            content: '';
            position: absolute;
            top: 17px;
            left: calc(50% + 18px);
            right: calc(-50% + 18px);
            height: 2px;
            background: var(--border);
            transition: background 0.4s;
        }
        .step.done:not(:last-child)::after, .step.active:not(:last-child)::after {
            background: var(--accent);
        }
        .step-num {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            border: 2px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 13px;
            font-weight: 700;
            color: var(--muted);
            background: rgba(0,0,0,0.3);
            transition: all 0.3s;
            position: relative;
            z-index: 1;
        }
        .step.active .step-num {
            border-color: var(--accent);
            color: var(--accent);
            background: rgba(59,130,246,0.12);
            box-shadow: 0 0 0 4px rgba(59,130,246,0.12);
        }
        .step.done .step-num {
            border-color: var(--success);
            background: var(--success);
            color: #fff;
        }
        .step-label {
            font-size: 11px;
            font-weight: 500;
            color: var(--muted);
            white-space: nowrap;
        }
        .step.active .step-label { color: var(--accent); }
        .step.done .step-label { color: var(--success); }

        /* Card */
        .card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 32px;
            backdrop-filter: blur(20px);
        }

        .card-title {
            font-size: 15px;
            font-weight: 600;
            color: var(--text);
            margin-bottom: 6px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .card-title span.dot {
            width: 8px; height: 8px;
            border-radius: 50%;
            background: var(--accent);
            display: inline-block;
        }
        .card-subtitle {
            font-size: 13px;
            color: var(--muted);
            margin-bottom: 22px;
            line-height: 1.6;
        }

        /* Form fields */
        .field { margin-bottom: 18px; }
        .field label {
            display: block;
            font-size: 13px;
            font-weight: 500;
            color: var(--muted);
            margin-bottom: 7px;
        }
        .field input, .field select {
            width: 100%;
            background: rgba(0,0,0,0.35);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 11px 14px;
            font-size: 14px;
            font-family: inherit;
            color: var(--text);
            transition: border-color 0.2s, box-shadow 0.2s;
            outline: none;
            appearance: none;
        }
        .field select {
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%2394a3b8' stroke-width='2'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 12px center;
            background-size: 16px;
            padding-right: 36px;
            cursor: pointer;
        }
        .field select option { background: #1e2535; color: var(--text); }
        .field input::placeholder { color: #475569; }
        .field input:focus, .field select:focus {
            border-color: var(--border-focus);
            box-shadow: 0 0 0 3px rgba(59,130,246,0.18);
        }
        .field .hint {
            margin-top: 5px;
            font-size: 12px;
            color: #475569;
        }

        /* Token row with detect button inline */
        .token-row {
            display: flex;
            gap: 8px;
            align-items: flex-end;
        }
        .token-row .field { flex: 1; margin-bottom: 0; }

        /* Status */
        .status-box {
            font-size: 13px;
            padding: 11px 14px;
            border-radius: 10px;
            margin-bottom: 16px;
            display: none;
            line-height: 1.5;
        }
        .status-box.success {
            display: block;
            background: rgba(16,185,129,0.1);
            border: 1px solid rgba(16,185,129,0.25);
            color: #6ee7b7;
        }
        .status-box.error {
            display: block;
            background: rgba(239,68,68,0.1);
            border: 1px solid rgba(239,68,68,0.25);
            color: #fca5a5;
        }
        .status-box.loading {
            display: block;
            background: rgba(59,130,246,0.08);
            border: 1px solid rgba(59,130,246,0.18);
            color: #93c5fd;
        }
        .status-box.info {
            display: block;
            background: rgba(245,158,11,0.08);
            border: 1px solid rgba(245,158,11,0.2);
            color: #fcd34d;
        }

        /* Detected bot info stripe */
        .bot-stripe {
            display: none;
            align-items: center;
            gap: 10px;
            padding: 10px 14px;
            background: rgba(59,130,246,0.07);
            border: 1px solid rgba(59,130,246,0.18);
            border-radius: 10px;
            margin-bottom: 18px;
            font-size: 13px;
            color: #93c5fd;
        }
        .bot-stripe .pulse {
            width: 8px; height: 8px;
            border-radius: 50%;
            background: var(--accent);
            box-shadow: 0 0 0 0 rgba(59,130,246,0.5);
            animation: pulse 1.6s infinite;
            flex-shrink: 0;
        }
        @keyframes pulse {
            0%   { box-shadow: 0 0 0 0   rgba(59,130,246,0.5); }
            70%  { box-shadow: 0 0 0 6px rgba(59,130,246,0);   }
            100% { box-shadow: 0 0 0 0   rgba(59,130,246,0);   }
        }

        /* Chat type badge */
        .chat-badge {
            display: inline-block;
            padding: 2px 7px;
            border-radius: 99px;
            font-size: 10px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: .04em;
            margin-left: 6px;
            vertical-align: middle;
        }
        .chat-badge.channel  { background: rgba(139,92,246,.15); color: #c4b5fd; }
        .chat-badge.group    { background: rgba(59,130,246,.15);  color: #93c5fd; }
        .chat-badge.supergroup { background: rgba(16,185,129,.15); color: #6ee7b7; }

        /* Buttons */
        .btn-primary {
            width: 100%;
            padding: 13px;
            background: var(--accent);
            color: #fff;
            font-size: 15px;
            font-weight: 600;
            font-family: inherit;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            transition: background 0.18s, transform 0.12s, opacity 0.18s;
            letter-spacing: 0.01em;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        .btn-primary:hover:not(:disabled) { background: var(--accent-hover); }
        .btn-primary:active:not(:disabled) { transform: scale(0.98); }
        .btn-primary:disabled { opacity: 0.45; cursor: not-allowed; }

        .btn-detect {
            flex-shrink: 0;
            padding: 11px 16px;
            background: rgba(59,130,246,0.12);
            color: var(--accent);
            border: 1px solid rgba(59,130,246,0.25);
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
            transition: all 0.18s;
            white-space: nowrap;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .btn-detect:hover:not(:disabled) { background: rgba(59,130,246,0.2); border-color: rgba(59,130,246,0.4); }
        .btn-detect:disabled { opacity: 0.45; cursor: not-allowed; }

        /* Spin animation for loading icon */
        .spin { animation: spin 0.9s linear infinite; }
        @keyframes spin { to { transform: rotate(360deg); } }

        /* Wizard steps */
        .wizard-step { display: none; }
        .wizard-step.active { display: block; }

        /* Chat list preview */
        .chat-list-preview {
            display: flex;
            flex-direction: column;
            gap: 6px;
            margin-bottom: 4px;
        }
        .chat-list-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 12px;
            border-radius: 10px;
            border: 1px solid transparent;
            cursor: pointer;
            transition: all 0.15s;
            background: rgba(0,0,0,.25);
        }
        .chat-list-item:hover { border-color: var(--accent); background: rgba(59,130,246,.06); }
        .chat-list-item.selected { border-color: var(--accent); background: rgba(59,130,246,.10); }
        .chat-icon {
            width: 36px; height: 36px;
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 16px;
            flex-shrink: 0;
        }
        .chat-icon.channel   { background: rgba(139,92,246,.15); }
        .chat-icon.group     { background: rgba(59,130,246,.15);  }
        .chat-icon.supergroup { background: rgba(16,185,129,.15); }
        .chat-info { flex: 1; min-width: 0; }
        .chat-name { font-size: 14px; font-weight: 600; color: var(--text); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .chat-meta { font-size: 12px; color: var(--muted); margin-top: 1px; }
        .chat-check {
            width: 20px; height: 20px;
            border-radius: 50%;
            border: 2px solid var(--border);
            flex-shrink: 0;
            background: transparent;
            transition: all .15s;
            display: flex; align-items: center; justify-content: center;
        }
        .chat-list-item.selected .chat-check {
            border-color: var(--accent);
            background: var(--accent);
        }

        /* Confirm card in step 3 */
        .confirm-row {
            display: grid;
            grid-template-columns: auto 1fr;
            gap: 6px 12px;
            font-size: 13px;
            margin-bottom: 20px;
        }
        .confirm-key { color: var(--muted); font-weight: 500; }
        .confirm-val { color: var(--text); font-weight: 600; word-break: break-all; }

        /* Dashboard link */
        .dashboard-link {
            display: block;
            text-align: center;
            margin-top: 14px;
            font-size: 13px;
            color: var(--muted);
        }
        .dashboard-link a {
            color: var(--accent);
            text-decoration: none;
            font-weight: 500;
        }
        .dashboard-link a:hover { text-decoration: underline; }

        /* FAQ */
        .faq-section { margin-top: 40px; }
        .faq-title {
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: var(--muted);
            margin-bottom: 12px;
            text-align: center;
        }
        .faq-item {
            border: 1px solid var(--border);
            border-radius: 12px;
            margin-bottom: 8px;
            overflow: hidden;
            background: var(--surface);
        }
        .faq-q {
            width: 100%;
            background: none;
            border: none;
            padding: 16px 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            cursor: pointer;
            font-family: inherit;
            font-size: 14px;
            font-weight: 500;
            color: var(--text);
            text-align: left;
            transition: background 0.15s;
        }
        .faq-q:hover { background: var(--surface-hover); }
        .faq-q .chevron {
            width: 18px; height: 18px;
            flex-shrink: 0;
            fill: none;
            stroke: var(--muted);
            stroke-width: 2;
            stroke-linecap: round;
            stroke-linejoin: round;
            transition: transform 0.25s;
        }
        .faq-item.open .chevron { transform: rotate(180deg); }
        .faq-a {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease, padding 0.3s ease;
        }
        .faq-item.open .faq-a { max-height: 400px; }
        .faq-a-inner {
            padding: 0 18px 16px;
            font-size: 13px;
            line-height: 1.7;
            color: var(--muted);
        }
        .faq-a-inner code {
            font-family: 'Courier New', monospace;
            background: rgba(255,255,255,0.06);
            padding: 1px 5px;
            border-radius: 4px;
            font-size: 12px;
            color: #93c5fd;
        }
        .faq-a-inner ul { padding-left: 18px; margin-top: 6px; }
        .faq-a-inner li { margin-bottom: 4px; }
        .faq-a-inner a { color: var(--accent); text-decoration: none; }
        .faq-a-inner a:hover { text-decoration: underline; }

        @media (max-width: 500px) {
            .card { padding: 24px 18px; }
            .token-row { flex-direction: column; }
            .btn-detect { width: 100%; justify-content: center; }
        }
    </style>
</head>
<body>
    <div class="page-wrap">

        <!-- Brand -->
        <div class="brand">
            <div class="brand-icon">
                <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path d="M22.265 2.428a1.5 1.5 0 0 0-1.566-.32L2.264 9.355a1.5 1.5 0 0 0 .1 2.843l4.514 1.384 2.139 6.418a1 1 0 0 0 1.737.29l2.695-3.234 4.962 3.747a1.5 1.5 0 0 0 2.337-1.05l2-15a1.5 1.5 0 0 0-.483-1.325zm-12.17 11.3-1.262 3.79-1.44-4.32 8.9-5.34zm8.382 3.627-4.797-3.622 3.665-5.496z"/>
                </svg>
            </div>
            <h1>TeleNote</h1>
            <p>Telegram-backed workspace for notes &amp; files</p>
        </div>

        <!-- Stepper -->
        <div class="stepper" id="stepper">
            <div class="step active" id="stepEl-1">
                <div class="step-num" id="stepNum-1">1</div>
                <div class="step-label">Bot Token</div>
            </div>
            <div class="step" id="stepEl-2">
                <div class="step-num" id="stepNum-2">2</div>
                <div class="step-label">Select Chat</div>
            </div>
        </div>

        <!-- Setup card -->
        <div class="card">

            <!-- ─── STEP 1: Bot Token ─── -->
            <div class="wizard-step active" id="wizStep1">
                <div class="card-title"><span class="dot"></span> Bot Configuration</div>
                <p class="card-subtitle">Paste your Telegram Bot Token below. We'll automatically detect all channels and groups your bot is connected to.</p>

                <div id="step1Status" class="status-box"></div>

                <div class="field">
                    <label for="botToken">Bot API Key</label>
                    <input id="botToken" name="botToken" type="text"
                           placeholder="123456789:ABCDefGhIJKlmNoPQRstuVWXyz"
                           spellcheck="false" autocomplete="off">
                    <div class="hint">Get this from <a href="https://t.me/BotFather" target="_blank" rel="noopener" style="color:#3b82f6">@BotFather</a> on Telegram.</div>
                </div>

                <button id="detectBtn" class="btn-primary" type="button">
                    <svg id="detectIcon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                    </svg>
                    Detect Chats
                </button>
            </div>

            <!-- ─── STEP 2: Select Chat ─── -->
            <div class="wizard-step" id="wizStep2">
                <div class="card-title"><span class="dot"></span> Select Storage Chat</div>
                <div id="step2Subtitle" class="card-subtitle">Your bot was found! Choose a channel or group below, or enter a Chat ID manually.</div>

                <div id="botStripe" class="bot-stripe">
                    <span class="pulse"></span>
                    <span id="botStripeLabel">Bot connected</span>
                </div>

                <div id="step2Status" class="status-box"></div>

                <!-- Auto-detected list -->
                <div class="field" id="chatListWrap" style="display:none;">
                    <label>Detected Chats</label>
                    <div class="chat-list-preview" id="chatListPreview"></div>
                </div>

                <!-- Manual lookup field — always visible -->
                <div class="field" style="margin-top:14px;">
                    <label for="manualChatId">Enter Chat ID or @username manually</label>
                    <div style="display:flex;gap:8px;">
                        <input id="manualChatId" type="text" placeholder="-1001234567890 or @mychannel"
                               spellcheck="false" autocomplete="off"
                               style="flex:1;background:rgba(0,0,0,.35);border:1px solid var(--border);border-radius:10px;padding:11px 14px;font-size:14px;font-family:inherit;color:var(--text);outline:none;transition:border-color .2s,box-shadow .2s;">
                        <button id="lookupChatBtn" type="button"
                                style="flex-shrink:0;padding:11px 16px;background:rgba(59,130,246,.12);color:var(--accent);border:1px solid rgba(59,130,246,.25);border-radius:10px;font-size:13px;font-weight:600;font-family:inherit;cursor:pointer;transition:all .18s;white-space:nowrap;">
                            Add
                        </button>
                    </div>
                    <div class="hint">Forward any message from your channel to <a href="https://t.me/userinfobot" target="_blank" style="color:#3b82f6">@userinfobot</a> to get the numeric ID. Channel IDs start with <code style="color:#93c5fd;background:rgba(255,255,255,.06);padding:1px 5px;border-radius:4px;">-100…</code></div>
                    <div id="lookupStatus" style="display:none;margin-top:8px;font-size:13px;padding:9px 12px;border-radius:9px;"></div>
                </div>

                <!-- (Step 3 Confirm screen removed) -->

                <div style="margin-top:12px;text-align:center;">
                    <button id="backToStep1Btn" type="button" style="background:none;border:none;color:var(--muted);font-size:13px;cursor:pointer;font-family:inherit;">
                        ← Change bot token
                    </button>
                    <span style="color:var(--border);margin:0 8px;">|</span>
                    <button id="redetectBtn" type="button" style="background:none;border:none;color:var(--accent);font-size:13px;cursor:pointer;font-family:inherit;">
                        ↻ Re-detect
                    </button>
                </div>
            </div>




        </div><!-- .card -->

        <div class="dashboard-link">
            Already configured? <a id="openDashboardLink" href="#">Open Dashboard →</a>
        </div>

        <!-- FAQ -->
        <div class="faq-section">
            <div class="faq-title">Frequently Asked Questions</div>

            <?php
            $faqs = [
                [
                    'q' => 'How do I create a Telegram bot?',
                    'a' => '<ol style="padding-left:18px;margin-top:6px"><li>Open Telegram and search for <a href="https://t.me/BotFather" target="_blank" rel="noopener">@BotFather</a>.</li><li>Send <code>/newbot</code> and follow the prompts.</li><li>Copy the bot token it gives you and paste it above.</li></ol>'
                ],
                [
                    'q' => 'How does auto-detect work?',
                    'a' => 'After you paste your Bot Token and click "Detect Chats", TeleNote calls the Telegram API to find all channels and groups where your bot is a member or admin. Simply add your bot to any channel/group, send a test message, and click Detect.'
                ],
                [
                    'q' => 'What if no chats are listed?',
                    'a' => '<ul><li>Add your bot as an admin to a Telegram channel or group.</li><li>Send any message in that chat (so Telegram records the bot\'s membership).</li><li>Click "Re-detect" on step 2.</li></ul>'
                ],
                [
                    'q' => 'What does "Start Workspace" do?',
                    'a' => 'It saves your Bot Token and Chat ID to the server\'s <code>.env</code> file, then verifies the connection to Telegram. Once saved, you can open the Dashboard to create notes and upload files.'
                ],
                [
                    'q' => 'What is stored on Telegram?',
                    'a' => 'Notes are stored as plain-text messages in your storage channel. Files are sent as Telegram documents. Nothing is stored on the TeleNote server itself — it acts as an API proxy between your browser and Telegram.'
                ],
            ];
            foreach ($faqs as $i => $faq): ?>
            <div class="faq-item" id="faq-<?= $i ?>">
                <button class="faq-q" type="button" onclick="toggleFaq(<?= $i ?>)">
                    <?= htmlspecialchars($faq['q'], ENT_QUOTES, 'UTF-8') ?>
                    <svg class="chevron" viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9"/></svg>
                </button>
                <div class="faq-a">
                    <div class="faq-a-inner"><?= $faq['a'] ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

    </div><!-- .page-wrap -->

    <script>
        window.TELENOTE_PAGE      = 'home';
        window.TELENOTE_BASE_PATH = <?= json_encode(telenote_base_path(), JSON_UNESCAPED_SLASHES) ?>;
        window.TELENOTE_API_URL   = <?= json_encode(telenote_url('/api.php'), JSON_UNESCAPED_SLASHES) ?>;
        window.TELENOTE_DASHBOARD_URL = <?= json_encode(telenote_url('/dashboard.php'), JSON_UNESCAPED_SLASHES) ?>;
        window.TELENOTE_HOME_URL  = <?= json_encode(telenote_url('/index.php'), JSON_UNESCAPED_SLASHES) ?>;
    </script>
    <script src="<?= htmlspecialchars(telenote_url('/assets/app.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
    <script>
    /* ─── Globals ─── */
    const API  = window.TELENOTE_API_URL;
    const DASH = window.TELENOTE_DASHBOARD_URL;
    document.getElementById('openDashboardLink').href = DASH;

    let selectedChatId   = null;
    let selectedChatTitle = null;
    let detectedBotUsername = null;
    let currentToken    = '';

    /* ─── Stepper ─── */
    function goStep(n) {
        document.querySelectorAll('.wizard-step').forEach((el, i) => {
            el.classList.toggle('active', i + 1 === n);
        });
        for (let i = 1; i <= 3; i++) {
            const el  = document.getElementById('stepEl-' + i);
            const num = document.getElementById('stepNum-' + i);
            el.classList.remove('active', 'done');
            num.textContent = i;
            if (i < n)  { el.classList.add('done');   num.innerHTML = '✓'; }
            if (i === n) { el.classList.add('active'); }
        }
    }

    /* ─── Status helpers ─── */
    function setStatus(id, msg, type) { /* type: success|error|loading|info|'' */
        const el = document.getElementById(id);
        el.textContent = msg;
        el.className   = 'status-box ' + (type || '');
        if (!type) el.style.display = 'none';
    }

    /* ─── API helper ─── */
    function apiUrl(action) {
        const u = new URL(API, location.origin);
        u.searchParams.set('action', action);
        return u.toString();
    }

    /* ─── Chat type helpers ─── */
    function chatEmoji(type) {
        if (type === 'channel')    return '📢';
        if (type === 'supergroup') return '👥';
        return '💬';
    }
    function chatTypeLabel(type) {
        if (type === 'channel')    return 'Channel';
        if (type === 'supergroup') return 'Chat';
        return 'Chat';
    }

    /* ─── Render chat list ─── */
    function renderChatList(chats) {
        const wrap    = document.getElementById('chatListWrap');
        const preview = document.getElementById('chatListPreview');
        preview.innerHTML = '';

        if (!chats.length) {
            wrap.style.display = 'none';
            return;
        }

        chats.forEach(chat => {
            const item = document.createElement('div');
            item.className = 'chat-list-item';
            item.dataset.id    = chat.id;
            item.dataset.title = chat.title;
            item.dataset.type  = chat.type;
            item.innerHTML = `
                <div class="chat-icon ${chat.type}">${chatEmoji(chat.type)}</div>
                <div class="chat-info">
                    <div class="chat-name">${escHtml(chat.title)}</div>
                    <div class="chat-meta">${chatTypeLabel(chat.type)} · ID: ${chat.id}</div>
                </div>
                <div class="chat-check"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg></div>
            `;
            item.addEventListener('click', () => selectChat(item, chat));
            preview.appendChild(item);
        });

        wrap.style.display = 'block';
    }

    function selectChat(itemEl, chat) {
        document.querySelectorAll('.chat-list-item').forEach(el => el.classList.remove('selected'));
        itemEl.classList.add('selected');
        selectedChatId    = chat.id;
        selectedChatTitle = chat.title;
        
        /* Immediately set an inline loader on the item and save to .env! */
        const metaInfo = itemEl.querySelector('.chat-meta');
        if (metaInfo) metaInfo.innerHTML = '<span class="spin" style="display:inline-block;margin-right:4px;">⟳</span> Saving...';
        saveAndLaunch();
    }

    function escHtml(s) {
        return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    /* ─── Step 1: Detect chats ─── */
    async function detectChats(token) {
        const btn  = document.getElementById('detectBtn');
        const icon = document.getElementById('detectIcon');
        btn.disabled = true;
        icon.classList.add('spin');
        setStatus('step1Status', 'Connecting to Telegram…', 'loading');

        try {
            const res  = await fetch(apiUrl('get-chats'), {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ bot_token: token }),
            });
            const data = await res.json();

            if (!res.ok || data.error) throw new Error(data.error || 'Detection failed');

            /* Move to step 2 */
            detectedBotUsername = data.bot?.username ?? null;
            currentToken        = token;

            /* Update bot stripe */
            document.getElementById('botStripe').style.display    = 'flex';
            document.getElementById('botStripeLabel').textContent  =
                'Connected as @' + (detectedBotUsername || 'bot') +
                (data.bot?.name ? ' · ' + data.bot.name : '');

            /* Show subtitle update */
            document.getElementById('step2Subtitle').textContent =
                data.chats.length
                    ? `Found ${data.chats.length} chat${data.chats.length > 1 ? 's' : ''}. Pick one to use as your storage space.`
                    : 'Bot connected! No chats found yet — see the hint below.';

            if (data.hint) {
                setStatus('step2Status', '⚠ ' + data.hint, 'info');
            } else {
                setStatus('step2Status', '', '');
            }

            renderChatList(data.chats);
            selectedChatId    = null;
            selectedChatTitle = null;
            setStatus('step1Status', '', '');
            goStep(2);

        } catch (err) {
            setStatus('step1Status', '✗ ' + err.message, 'error');
        } finally {
            btn.disabled = false;
            icon.classList.remove('spin');
        }
    }

    /* ─── Save & launch (directly to dashboard) ─── */
    async function saveAndLaunch() {
        setStatus('step2Status', 'Saving to .env and launching...', 'loading');

        try {
            const res  = await fetch(apiUrl('save-config'), {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ bot_token: currentToken, chat_id: String(selectedChatId) }),
            });
            const data = await res.json();
            if (!res.ok || data.error) throw new Error(data.error || 'Save failed');

            setStatus('step2Status', '✓ Connected! Redirecting…', 'success');
            setTimeout(() => { window.location.href = DASH; }, 500);

        } catch (err) {
            setStatus('step2Status', '✗ ' + err.message, 'error');
            const metaInfo = document.querySelector('.chat-list-item.selected .chat-meta');
            if (metaInfo) metaInfo.textContent = 'Save failed. Try again.';
        }
    }

    /* ─── Event listeners ─── */
    document.getElementById('detectBtn').addEventListener('click', () => {
        const token = document.getElementById('botToken').value.trim();
        if (!token) {
            setStatus('step1Status', 'Please paste your Bot API Key first.', 'error');
            return;
        }
        detectChats(token);
    });

    document.getElementById('backToStep1Btn').addEventListener('click', () => {
        setStatus('step2Status', '', '');
        goStep(1);
    });

    document.getElementById('redetectBtn').addEventListener('click', () => {
        const token = document.getElementById('botToken').value.trim();
        if (!token) { goStep(1); return; }
        goStep(1);
        setTimeout(() => detectChats(token), 50);
    });

    /* ─── Auto-load if token already saved ─── */
    async function loadCurrentConfig() {
        try {
            const res  = await fetch(apiUrl('get-config'), { credentials: 'same-origin' });
            if (!res.ok) return;
            const data = await res.json();
            if (data.bot_token) document.getElementById('botToken').value = data.bot_token;
        } catch { /* ignore */ }
    }

    /* ─── Manual chat lookup ─── */
    async function lookupChat() {
        const chatInput = document.getElementById('manualChatId').value.trim();
        const statusEl  = document.getElementById('lookupStatus');
        const btn       = document.getElementById('lookupChatBtn');
        if (!chatInput) return;

        btn.disabled = true;
        btn.textContent = '…';
        statusEl.style.display = 'none';

        try {
            const res  = await fetch(apiUrl('lookup-chat'), {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ bot_token: currentToken, chat_id: chatInput }),
            });
            const data = await res.json();
            if (!res.ok || data.error) throw new Error(data.error || 'Lookup failed');

            const chat = data.chat;
            /* Add to the list if not already there */
            const existingIds = [...document.querySelectorAll('.chat-list-item')].map(el => String(el.dataset.id));
            if (!existingIds.includes(String(chat.id))) {
                const wrap = document.getElementById('chatListWrap');
                const preview = document.getElementById('chatListPreview');
                wrap.style.display = 'block';

                const item = document.createElement('div');
                item.className = 'chat-list-item';
                item.dataset.id    = chat.id;
                item.dataset.title = chat.title;
                item.dataset.type  = chat.type;
                item.innerHTML = `
                    <div class="chat-icon ${chat.type}">${chatEmoji(chat.type)}</div>
                    <div class="chat-info">
                        <div class="chat-name">${escHtml(chat.title)}</div>
                        <div class="chat-meta">${chatTypeLabel(chat.type)} · ID: ${chat.id}</div>
                    </div>
                    <div class="chat-check"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg></div>
                `;
                item.addEventListener('click', () => selectChat(item, chat));
                preview.appendChild(item);
            }
            /* Auto-select it */
            const newItem = [...document.querySelectorAll('.chat-list-item')].find(el => String(el.dataset.id) === String(chat.id));
            if (newItem) selectChat(newItem, chat);

            statusEl.style.cssText = 'display:block;background:rgba(16,185,129,.1);border:1px solid rgba(16,185,129,.25);color:#6ee7b7;';
            statusEl.textContent = '✓ Found: ' + chat.title;
            document.getElementById('manualChatId').value = '';
            setStatus('step2Status', '', '');

        } catch (err) {
            statusEl.style.cssText = 'display:block;background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.25);color:#fca5a5;';
            statusEl.textContent = '✗ ' + err.message;
        } finally {
            btn.disabled = false;
            btn.textContent = 'Add';
        }
    }

    document.getElementById('lookupChatBtn').addEventListener('click', lookupChat);
    document.getElementById('manualChatId').addEventListener('keydown', e => {
        if (e.key === 'Enter') { e.preventDefault(); lookupChat(); }
    });

    /* ─── FAQ accordion ─── */
    function toggleFaq(i) {
        document.getElementById('faq-' + i).classList.toggle('open');
    }

    /* ─── Init ─── */
    loadCurrentConfig();
    goStep(1);
    </script>
</body>
</html>
