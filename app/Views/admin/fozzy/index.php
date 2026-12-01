<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 fade-in">
    <div>
        <h2 class="h4 mb-1 fw-bold text-dark-title"><i class="bi bi-robot text-success me-2"></i>Fozzy AI Conversation Vault</h2>
        <p class="text-secondary mb-0 fs-sm">Confidential conversation logs to audit responses, catch fallbacks, and improve Fozzy's prompts &amp; model</p>
    </div>
    <?php if ($isUnlocked): ?>
        <div class="d-flex gap-2 flex-wrap">
            <a href="<?= url('admin/fozzy/export-csv') ?>" class="btn btn-outline-success rounded-pill px-3 fw-semibold">
                <i class="bi bi-download me-1"></i> Export CSV
            </a>
            <form action="<?= url('admin/fozzy/lock') ?>" method="POST" class="d-inline">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-outline-danger rounded-pill px-3 fw-semibold">
                    <i class="bi bi-lock-fill me-1"></i> Lock Vault
                </button>
            </form>
        </div>
    <?php endif; ?>
</div>

<?php if (!$isUnlocked): ?>
    <!-- Confidential Password Gate (Even Admin must authenticate) -->
    <div class="row justify-content-center my-4 fade-in">
        <div class="col-md-7 col-lg-5">
            <div class="hr-glass-card p-4 p-md-5 text-center shadow-sm">
                <div class="mx-auto mb-3 d-inline-flex align-items-center justify-content-center rounded-circle bg-success-subtle text-success" style="width: 68px; height: 68px;">
                    <i class="bi bi-shield-lock-fill fs-2"></i>
                </div>
                <h4 class="fw-bold text-dark-title mb-2">Confidential Access Required</h4>
                <p class="text-secondary fs-sm mb-4">
                    User conversations with Fozzy are strictly confidential. Enter the authorization key to unlock and review chat transcripts.
                </p>

                <form action="<?= url('admin/fozzy/unlock') ?>" method="POST" class="text-start">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label for="vaultPasswordInput" class="form-label fs-xs fw-bold text-uppercase text-secondary">Confidential Password</label>
                        <div class="input-group">
                            <span class="input-group-text bg-white"><i class="bi bi-key-fill text-success"></i></span>
                            <input type="password" name="vault_password" id="vaultPasswordInput" class="form-control" placeholder="Enter confidential password..." autocomplete="off" required autofocus>
                            <button type="button" class="btn btn-outline-secondary" onclick="toggleVaultPwd()" aria-label="Show password">
                                <i class="bi bi-eye" id="vaultPwdEyeIcon"></i>
                            </button>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-success w-100 rounded-pill py-2 fw-bold shadow-sm">
                        <i class="bi bi-unlock-fill me-1"></i> Unlock Fozzy Chat Logs
                    </button>
                </form>
            </div>
        </div>
    </div>
    <script>
    function toggleVaultPwd() {
        const inp = document.getElementById('vaultPasswordInput');
        const icon = document.getElementById('vaultPwdEyeIcon');
        if (!inp) return;
        const isPwd = inp.type === 'password';
        inp.type = isPwd ? 'text' : 'password';
        if (icon) {
            icon.className = isPwd ? 'bi bi-eye-slash' : 'bi bi-eye';
        }
    }
    </script>
<?php else: ?>
    <!-- KPI Summary Row -->
    <div class="row g-3 mb-4 fade-in stagger-item">
        <div class="col-xl-3 col-md-6">
            <div class="custom-stat-card card-users">
                <div class="stat-icon-wrapper icon-users"><i class="bi bi-chat-dots-fill fs-4"></i></div>
                <div class="stat-content-wrapper">
                    <div class="stat-number fs-3 fw-bold text-dark-title"><?= (int) $stats['total'] ?></div>
                    <div class="stat-label text-uppercase fw-bold fs-xs text-muted">TOTAL CHAT TURNS</div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="custom-stat-card card-staff">
                <div class="stat-icon-wrapper icon-staff"><i class="bi bi-people-fill fs-4"></i></div>
                <div class="stat-content-wrapper">
                    <div class="stat-number fs-3 fw-bold text-success"><?= (int) $stats['unique_users'] ?></div>
                    <div class="stat-label text-uppercase fw-bold fs-xs text-muted">ACTIVE USERS</div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="custom-stat-card card-pending">
                <div class="stat-icon-wrapper icon-pending"><i class="bi bi-calendar-event fs-4"></i></div>
                <div class="stat-content-wrapper">
                    <div class="stat-number fs-3 fw-bold text-dark-title"><?= (int) $stats['today'] ?></div>
                    <div class="stat-label text-uppercase fw-bold fs-xs text-muted">CHATS TODAY</div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="custom-stat-card card-shifts">
                <div class="stat-icon-wrapper icon-shifts"><i class="bi bi-exclamation-triangle-fill fs-4"></i></div>
                <div class="stat-content-wrapper">
                    <div class="stat-number fs-3 fw-bold text-danger"><?= (int) $stats['errors'] ?></div>
                    <div class="stat-label text-uppercase fw-bold fs-xs text-muted">FALLBACKS / ERRORS</div>
                </div>
            </div>
        </div>
    </div>

    <style>
        .fozzy-vault-room {
            display: grid;
            grid-template-columns: 330px minmax(0, 1fr);
            height: 640px;
            min-height: 520px;
            border-radius: 18px;
            overflow: hidden;
            border: 1px solid rgba(15, 23, 42, 0.08);
            background: rgba(255, 255, 255, 0.88);
            backdrop-filter: blur(14px);
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.06);
        }
        .fozzy-room-sidebar {
            display: flex;
            flex-direction: column;
            min-height: 0;
            border-right: 1px solid rgba(15, 23, 42, 0.08);
            background: rgba(248, 250, 252, 0.78);
        }
        .fozzy-sidebar-head {
            padding: 14px 14px 12px;
            border-bottom: 1px solid rgba(15, 23, 42, 0.08);
            background: rgba(255, 255, 255, 0.7);
        }
        .fozzy-user-list {
            flex: 1;
            overflow-y: auto;
            padding: 8px;
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        .fozzy-user-item {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 10px 11px;
            border-radius: 12px;
            text-decoration: none;
            color: inherit;
            border: 1px solid transparent;
            border-left: 3px solid transparent;
            transition: background 0.16s ease, border-color 0.16s ease;
        }
        .fozzy-user-item:hover {
            background: rgba(16, 185, 129, 0.07);
            color: inherit;
        }
        .fozzy-user-item.is-active {
            background: rgba(16, 185, 129, 0.13);
            border-color: rgba(16, 185, 129, 0.22);
            border-left-color: #10b981;
        }
        .fozzy-avatar-sm {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            flex-shrink: 0;
            border: 2px solid rgba(16, 185, 129, 0.25);
        }
        .fozzy-user-preview {
            font-size: 0.78rem;
            color: #64748b;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            margin-top: 2px;
        }
        .fozzy-room-main {
            display: flex;
            flex-direction: column;
            min-height: 0;
            background: linear-gradient(180deg, rgba(248, 250, 252, 0.55) 0%, rgba(255, 255, 255, 0.9) 100%);
        }
        .fozzy-thread-header {
            padding: 13px 20px;
            border-bottom: 1px solid rgba(15, 23, 42, 0.08);
            background: rgba(255, 255, 255, 0.85);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }
        .fozzy-thread-messages {
            flex: 1;
            overflow-y: auto;
            padding: 20px 22px;
            display: flex;
            flex-direction: column;
            gap: 16px;
        }
        .fozzy-date-divider {
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 4px 0;
        }
        .fozzy-date-divider span {
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: #64748b;
            background: rgba(226, 232, 240, 0.75);
            padding: 4px 12px;
            border-radius: 999px;
        }
        .fozzy-turn-group {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .fozzy-msg-row {
            display: flex;
            align-items: flex-end;
            gap: 10px;
            max-width: 100%;
        }
        .fozzy-msg-row.is-user {
            justify-content: flex-end;
        }
        .fozzy-msg-row.is-bot {
            justify-content: flex-start;
        }
        .fozzy-msg-col {
            display: flex;
            flex-direction: column;
            max-width: min(76%, 640px);
        }
        .fozzy-msg-row.is-user .fozzy-msg-col {
            align-items: flex-end;
        }
        .fozzy-msg-row.is-bot .fozzy-msg-col {
            align-items: flex-start;
        }
        .fozzy-bubble {
            padding: 11px 15px;
            font-size: 0.9rem;
            line-height: 1.5;
            word-break: break-word;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.05);
        }
        .fozzy-bubble-user {
            background: linear-gradient(135deg, #059669 0%, #10b981 100%);
            color: #ffffff;
            border-radius: 16px 16px 4px 16px;
        }
        .fozzy-bubble-bot {
            background: #ffffff;
            color: #1e293b;
            border: 1px solid rgba(15, 23, 42, 0.09);
            border-radius: 16px 16px 16px 4px;
        }
        .fozzy-bubble-bot.is-error {
            background: #fef2f2;
            color: #7f1d1d;
            border-color: rgba(220, 38, 38, 0.25);
        }
        .fozzy-bot-avatar {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: linear-gradient(135deg, #059669 0%, #10b981 100%);
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            flex-shrink: 0;
            box-shadow: 0 3px 8px rgba(16, 185, 129, 0.28);
        }
        .fozzy-bot-avatar.is-error {
            background: linear-gradient(135deg, #dc2626 0%, #ef4444 100%);
            box-shadow: 0 3px 8px rgba(220, 38, 38, 0.25);
        }
        .fozzy-msg-avatar-xs {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            object-fit: cover;
            flex-shrink: 0;
            border: 1px solid rgba(15, 23, 42, 0.12);
        }
        .fozzy-msg-meta {
            font-size: 0.72rem;
            color: #64748b;
            margin-top: 4px;
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }
        .fozzy-thread-footer {
            padding: 10px 20px;
            border-top: 1px solid rgba(15, 23, 42, 0.08);
            background: rgba(248, 250, 252, 0.9);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
            font-size: 0.78rem;
            color: #64748b;
        }
        @media (max-width: 991.98px) {
            .fozzy-vault-room {
                grid-template-columns: 1fr;
                height: auto;
            }
            .fozzy-room-sidebar {
                border-right: none;
                border-bottom: 1px solid rgba(15, 23, 42, 0.08);
                max-height: 290px;
            }
            .fozzy-room-main {
                height: 520px;
            }
            .fozzy-msg-col {
                max-width: 88%;
            }
        }
    </style>

    <!-- 2-Pane Chatbot Audit Room -->
    <div class="fozzy-vault-room fade-in">
        <!-- Left Pane: Active Chat Users Directory -->
        <aside class="fozzy-room-sidebar">
            <div class="fozzy-sidebar-head">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fw-bold text-dark-title fs-sm">
                        <i class="bi bi-chat-left-text-fill text-success me-1"></i> Conversations
                    </span>
                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">
                        <?= count($chatUsers) ?> <?= count($chatUsers) === 1 ? 'User' : 'Users' ?>
                    </span>
                </div>
                <form action="<?= url('admin/fozzy') ?>" method="GET" class="d-flex flex-column gap-2">
                    <?php if ($selectedUserKey !== ''): ?>
                        <input type="hidden" name="user" value="<?= e($selectedUserKey) ?>">
                    <?php endif; ?>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" id="fozzyUserFilterInput" name="q" class="form-control" value="<?= e($search) ?>" placeholder="Search users or messages..." autocomplete="off">
                        <?php if ($search !== '' || $statusFilter !== ''): ?>
                            <a href="<?= url('admin/fozzy') ?>" class="btn btn-outline-secondary" title="Clear Filters"><i class="bi bi-x-lg"></i></a>
                        <?php endif; ?>
                    </div>
                    <div class="d-flex gap-1">
                        <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">All Messages</option>
                            <option value="ok" <?= $statusFilter === 'ok' ? 'selected' : '' ?>>Delivered Only</option>
                            <option value="error" <?= $statusFilter === 'error' ? 'selected' : '' ?>>Fallbacks Only</option>
                        </select>
                        <button type="submit" class="btn btn-sm btn-success px-3">Search</button>
                    </div>
                </form>
            </div>

            <div class="fozzy-user-list" id="fozzyUserList">
                <?php if (empty($chatUsers)): ?>
                    <div class="text-center py-5 px-3 text-muted fs-sm">
                        <i class="bi bi-inbox fs-2 d-block mb-2 opacity-50"></i>
                        No conversations match your current filter.
                    </div>
                <?php else: ?>
                    <?php foreach ($chatUsers as $cu): ?>
                        <?php
                            $uKey = (string) $cu['user_key'];
                            $isActive = ($uKey === (string) $selectedUserKey);
                            $lastTs = strtotime((string) $cu['last_at']);
                            $isToday = $lastTs && date('Y-m-d', $lastTs) === date('Y-m-d');
                            $timeLabel = $lastTs ? ($isToday ? date('h:i A', $lastTs) : date('M d', $lastTs)) : '';
                            $previewRaw = preg_replace('/\s+/', ' ', trim((string) ($cu['last_message'] ?? '')));
                            $preview = mb_strimwidth($previewRaw, 0, 56, '...');
                            $itemQuery = array_filter([
                                'user' => $uKey,
                                'q' => $search !== '' ? $search : null,
                                'status' => $statusFilter !== '' ? $statusFilter : null,
                            ], fn($v) => $v !== null && $v !== '');
                        ?>
                        <a href="<?= url('admin/fozzy?' . http_build_query($itemQuery)) ?>"
                           class="fozzy-user-item <?= $isActive ? 'is-active' : '' ?>"
                           data-filter-text="<?= e(strtolower($cu['user_name'] . ' ' . $cu['user_role'] . ' ' . $previewRaw)) ?>">
                            <img src="<?= avatar($cu['avatar_path'] ?? null) ?>" alt="<?= e($cu['user_name']) ?>" class="fozzy-avatar-sm">
                            <div class="flex-grow-1 min-w-0">
                                <div class="d-flex justify-content-between align-items-center gap-1">
                                    <span class="fw-bold text-dark-title fs-sm text-truncate"><?= e($cu['user_name']) ?></span>
                                    <span class="fs-xs text-muted flex-shrink-0"><?= e($timeLabel) ?></span>
                                </div>
                                <div class="d-flex align-items-center gap-1 mt-1">
                                    <span class="badge bg-secondary-subtle text-secondary text-uppercase" style="font-size: 0.65rem;"><?= e($cu['user_role']) ?></span>
                                    <span class="badge bg-success-subtle text-success" style="font-size: 0.65rem;"><?= (int) $cu['msg_count'] ?> msgs</span>
                                    <?php if ((int) $cu['error_count'] > 0): ?>
                                        <span class="badge bg-danger-subtle text-danger" style="font-size: 0.65rem;" title="Fallback / Error responses">
                                            <?= (int) $cu['error_count'] ?> err
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div class="fozzy-user-preview" title="<?= e($previewRaw) ?>">
                                    <i class="bi bi-reply-fill me-1 opacity-50"></i><?= e($preview) ?>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </aside>

        <!-- Right Pane: Selected User Chatbot Thread -->
        <section class="fozzy-room-main">
            <?php if ($selectedUser === null): ?>
                <div class="flex-grow-1 d-flex flex-column align-items-center justify-content-center text-center p-4 text-muted">
                    <div class="rounded-circle bg-success-subtle text-success d-inline-flex align-items-center justify-content-center mb-3" style="width: 72px; height: 72px;">
                        <i class="bi bi-robot fs-2"></i>
                    </div>
                    <h5 class="fw-bold text-dark-title mb-1">Fozzy Chat Vault</h5>
                    <p class="fs-sm mb-0" style="max-width: 380px;">
                        Select a user from the left directory to read their full conversation history with Fozzy in chatbot view.
                    </p>
                </div>
            <?php else: ?>
                <div class="fozzy-thread-header">
                    <div class="d-flex align-items-center gap-3 min-w-0">
                        <img src="<?= avatar($selectedUser['avatar_path'] ?? null) ?>" alt="<?= e($selectedUser['user_name']) ?>" class="fozzy-avatar-sm">
                        <div class="min-w-0">
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <h5 class="mb-0 fw-bold text-dark-title fs-6"><?= e($selectedUser['user_name']) ?></h5>
                                <span class="badge bg-success-subtle text-success text-uppercase fs-xs"><?= e($selectedUser['user_role']) ?></span>
                            </div>
                            <div class="fs-xs text-muted text-truncate">
                                <?= !empty($selectedUser['position']) ? e($selectedUser['position']) . ' · ' : '' ?>
                                <?= count($threadMessages) ?> shown <?= count($threadMessages) === 1 ? 'exchange' : 'exchanges' ?>
                                <?php if ((int) $selectedUser['error_count'] > 0): ?>
                                    · <span class="text-danger fw-semibold"><?= (int) $selectedUser['error_count'] ?> fallback(s)</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" onclick="scrollFozzyThread('top')" title="Scroll to oldest message">
                            <i class="bi bi-arrow-up"></i> Oldest
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3" onclick="scrollFozzyThread('bottom')" title="Scroll to latest message">
                            <i class="bi bi-arrow-down"></i> Latest
                        </button>
                    </div>
                </div>

                <div class="fozzy-thread-messages" id="fozzyThreadBody">
                    <?php if (empty($threadMessages)): ?>
                        <div class="text-center my-auto text-muted fs-sm">
                            No messages match the active filter for this user.
                        </div>
                    <?php else: ?>
                        <?php
                            $lastDateHeader = '';
                            $firstName = explode(' ', trim((string) $selectedUser['user_name']))[0] ?: 'User';
                            $selectedAvatarUrl = avatar($selectedUser['avatar_path'] ?? null);
                        ?>
                        <?php foreach ($threadMessages as $msg): ?>
                            <?php
                                $msgTs = strtotime((string) $msg['created_at']);
                                $msgYmd = $msgTs ? date('Y-m-d', $msgTs) : '';
                                if ($msgYmd !== $lastDateHeader) {
                                    $lastDateHeader = $msgYmd;
                                    if ($msgYmd === date('Y-m-d')) {
                                        $dateLabel = 'Today';
                                    } elseif ($msgYmd === date('Y-m-d', strtotime('-1 day'))) {
                                        $dateLabel = 'Yesterday';
                                    } else {
                                        $dateLabel = $msgTs ? date('M d, Y', $msgTs) : 'Unknown Date';
                                    }
                                    echo '<div class="fozzy-date-divider"><span>' . e($dateLabel) . '</span></div>';
                                }
                                $timeOnly = $msgTs ? date('h:i A', $msgTs) : '';
                                $isErr = !empty($msg['is_error']);
                            ?>
                            <div class="fozzy-turn-group">
                                <!-- User Prompt Bubble (Right) -->
                                <div class="fozzy-msg-row is-user">
                                    <div class="fozzy-msg-col">
                                        <div class="fozzy-bubble fozzy-bubble-user"><?= nl2br(e((string) $msg['user_message'])) ?></div>
                                        <div class="fozzy-msg-meta">
                                            <span><?= e($firstName) ?></span>
                                            <span>·</span>
                                            <span><?= e($timeOnly) ?></span>
                                        </div>
                                    </div>
                                    <img src="<?= $selectedAvatarUrl ?>" alt="<?= e($firstName) ?>" class="fozzy-msg-avatar-xs">
                                </div>

                                <!-- Fozzy Bot Reply Bubble (Left) -->
                                <div class="fozzy-msg-row is-bot">
                                    <div class="fozzy-bot-avatar <?= $isErr ? 'is-error' : '' ?>" title="Fozzy AI">
                                        <i class="bi bi-robot"></i>
                                    </div>
                                    <div class="fozzy-msg-col">
                                        <div class="fozzy-bubble fozzy-bubble-bot <?= $isErr ? 'is-error' : '' ?>"><?= nl2br(e((string) $msg['bot_reply'])) ?></div>
                                        <div class="fozzy-msg-meta">
                                            <span class="fw-semibold text-dark-title">Fozzy</span>
                                            <span>·</span>
                                            <span><?= e($timeOnly) ?></span>
                                            <span class="badge bg-light text-secondary border font-monospace" style="font-size: 0.65rem;"><?= e((string) ($msg['model_used'] ?: 'gemini')) ?></span>
                                            <?php if ($isErr): ?>
                                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle" style="font-size: 0.65rem;">Fallback</span>
                                            <?php else: ?>
                                                <span class="text-success fw-semibold"><i class="bi bi-check2-all"></i> Delivered</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div class="fozzy-thread-footer">
                    <span><i class="bi bi-shield-check text-success me-1"></i> Read-only confidential audit mode for prompt &amp; model tuning</span>
                    <?php if ($search !== '' || $statusFilter !== ''): ?>
                        <span>
                            Filter active
                            <a href="<?= url('admin/fozzy?' . http_build_query(['user' => $selectedUserKey])) ?>" class="text-success fw-semibold text-decoration-none ms-1">Reset</a>
                        </span>
                    <?php else: ?>
                        <span>Last active: <?= e(date('M d, Y h:i A', strtotime((string) $selectedUser['last_at']))) ?></span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <script>
    function scrollFozzyThread(pos) {
        const body = document.getElementById('fozzyThreadBody');
        if (!body) return;
        body.scrollTo({
            top: pos === 'top' ? 0 : body.scrollHeight,
            behavior: 'smooth'
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        const body = document.getElementById('fozzyThreadBody');
        if (body) {
            body.scrollTop = body.scrollHeight;
        }

        const filterInput = document.getElementById('fozzyUserFilterInput');
        const userList = document.getElementById('fozzyUserList');
        if (filterInput && userList) {
            filterInput.addEventListener('input', function () {
                const term = filterInput.value.trim().toLowerCase();
                const items = userList.querySelectorAll('.fozzy-user-item');
                items.forEach(function (item) {
                    const haystack = item.getAttribute('data-filter-text') || '';
                    item.style.display = (!term || haystack.includes(term)) ? 'flex' : 'none';
                });
            });
        }
    });
    </script>
<?php endif; ?>
