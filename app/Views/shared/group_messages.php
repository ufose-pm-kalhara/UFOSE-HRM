<div class="d-flex justify-content-between align-items-center mb-4 fade-in">
    <div>
        <h2 class="h4 mb-1 fw-bold text-dark-title">Group Discussions</h2>
        <p class="text-secondary mb-0 fs-sm">Discussions for team: <strong><?= e($group['name']) ?></strong></p>
    </div>
    <a href="javascript:history.back()" class="btn btn-outline-secondary d-flex align-items-center gap-2">
        <i class="bi bi-arrow-left"></i>
        <span>Back</span>
    </a>
</div>

<div class="row fade-in">
    <div class="col-12">
        <?php if (empty($threads)): ?>
            <div class="card border-0 shadow-sm text-center py-5">
                <div class="card-body">
                    <i class="bi bi-chat-dots text-muted" style="font-size: 3rem;"></i>
                    <h5 class="mt-3 text-secondary">No Discussions Yet</h5>
                    <p class="text-muted fs-sm">There are no messages or announcements for this group yet.</p>
                </div>
            </div>
        <?php else: ?>
            <div class="accordion" id="discussionsAccordion">
                <?php foreach ($threads as $index => $thread): ?>
                    <?php 
                        $threadReplies = $repliesByThread[$thread['id']] ?? []; 
                        $isOpen = isset($_GET['thread_id']) && $_GET['thread_id'] == $thread['id'] ? 'show' : ($index === 0 && !isset($_GET['thread_id']) ? 'show' : '');
                        $isCollapsed = $isOpen === 'show' ? '' : 'collapsed';
                        
                        $isBroadcast = $thread['receiver_id'] === null && $thread['is_public_room'] == 0;
                        $isPublic = $thread['is_public_room'] == 1;
                        $isDirect = $thread['receiver_id'] !== null;
                        
                        if ($isPublic) {
                            $badge = '<span class="badge bg-success-subtle text-success border border-success-subtle ms-2"><i class="bi bi-globe me-1"></i> Shared Room</span>';
                        } elseif ($isBroadcast) {
                            $badge = '<span class="badge bg-primary-subtle text-primary border border-primary-subtle ms-2"><i class="bi bi-megaphone-fill me-1"></i> Broadcast</span>';
                        } else {
                            $badge = '<span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle ms-2"><i class="bi bi-person-fill me-1"></i> Direct Message</span>';
                        }
                    ?>
                    <div class="accordion-item mb-3 border-0 shadow-sm rounded overflow-hidden">
                        <h2 class="accordion-header" id="heading<?= $thread['id'] ?>">
                            <button class="accordion-button <?= $isCollapsed ?> bg-white" type="button" data-bs-toggle="collapse" data-bs-target="#collapse<?= $thread['id'] ?>" aria-expanded="<?= $isOpen ? 'true' : 'false' ?>" aria-controls="collapse<?= $thread['id'] ?>">
                                <div class="d-flex w-100 justify-content-between align-items-center pe-3">
                                    <div class="d-flex align-items-center">
                                        <img src="<?= avatar($thread['avatar_path'] ?? null) ?>" alt="Avatar" class="avatar-sm rounded-circle me-3" style="width: 40px; height: 40px; object-fit: cover;">
                                        <div>
                                            <div class="fw-bold text-dark-title">
                                                <?= e($thread['sender_name']) ?>
                                                <?php if ($isDirect && $isManager): ?>
                                                    <i class="bi bi-arrow-right text-muted mx-1"></i> <?= e($thread['receiver_name']) ?>
                                                <?php endif; ?>
                                                <?= $badge ?>
                                            </div>
                                            <div class="fs-xs text-muted mt-1 text-truncate" style="max-width: 300px;">
                                                <?= e(mb_strimwidth($thread['body'], 0, 50, '...')) ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <div class="fs-xs text-muted mb-1"><?= date('M d, Y h:i A', strtotime($thread['created_at'])) ?></div>
                                        <span class="badge bg-light text-secondary border"><?= count($threadReplies) ?> Replies</span>
                                    </div>
                                </div>
                            </button>
                        </h2>
                        <div id="collapse<?= $thread['id'] ?>" class="accordion-collapse collapse <?= $isOpen ?>" aria-labelledby="heading<?= $thread['id'] ?>" data-bs-parent="#discussionsAccordion">
                            <div class="accordion-body bg-light">
                                
                                <!-- Original Message -->
                                <div class="d-flex mb-4">
                                    <div class="me-3">
                                        <img src="<?= avatar($thread['avatar_path'] ?? null) ?>" class="rounded-circle" style="width: 36px; height: 36px; object-fit: cover;">
                                    </div>
                                    <div class="flex-grow-1">
                                        <div class="bg-white p-3 rounded shadow-sm border" style="border-radius: 0 12px 12px 12px !important;">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <span class="fw-bold text-primary fs-sm"><?= e($thread['sender_name']) ?></span>
                                                <span class="fs-xs text-muted"><?= date('M d, Y h:i A', strtotime($thread['created_at'])) ?></span>
                                            </div>
                                            <p class="mb-0 text-dark" style="white-space: pre-wrap; font-size: 0.95rem;"><?= e($thread['body']) ?></p>
                                        </div>
                                    </div>
                                </div>

                                <!-- Replies -->
                                <?php foreach ($threadReplies as $reply): ?>
                                    <?php $isMe = $reply['sender_id'] == $userId; ?>
                                    <div class="d-flex mb-3 <?= $isMe ? 'flex-row-reverse' : '' ?>">
                                        <div class="<?= $isMe ? 'ms-3' : 'me-3' ?>">
                                            <img src="<?= avatar($reply['avatar_path'] ?? null) ?>" class="rounded-circle" style="width: 32px; height: 32px; object-fit: cover;">
                                        </div>
                                        <div class="flex-grow-1 d-flex <?= $isMe ? 'justify-content-end' : '' ?>">
                                            <div class="p-3 rounded shadow-sm <?= $isMe ? 'bg-primary text-white border-primary' : 'bg-white border' ?>" style="max-width: 85%; border-radius: <?= $isMe ? '12px 0 12px 12px' : '0 12px 12px 12px' ?> !important;">
                                                <div class="d-flex justify-content-between align-items-center mb-1">
                                                    <span class="fw-bold fs-xs <?= $isMe ? 'text-white' : 'text-primary' ?>"><?= $isMe ? 'You' : e($reply['sender_name']) ?></span>
                                                    <span class="fs-xs <?= $isMe ? 'text-white-50 ms-3' : 'text-muted ms-3' ?>"><?= date('M d, Y h:i A', strtotime($reply['created_at'])) ?></span>
                                                </div>
                                                <p class="mb-0 fs-sm" style="white-space: pre-wrap;"><?= e($reply['body']) ?></p>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>

                                <!-- Reply Form -->
                                <div class="mt-4 pt-3 border-top">
                                    <form action="<?= url('groups/messages/send') ?>" method="POST">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="group_id" value="<?= $group['id'] ?>">
                                        <input type="hidden" name="parent_id" value="<?= $thread['id'] ?>">
                                        <div class="input-group">
                                            <textarea name="message" class="form-control bg-white" rows="2" placeholder="Type your reply..." required style="resize: none; border-radius: 8px 0 0 8px;"></textarea>
                                            <button type="submit" class="btn btn-primary d-flex align-items-center justify-content-center px-4" style="border-radius: 0 8px 8px 0;">
                                                <i class="bi bi-send-fill fs-5"></i>
                                            </button>
                                        </div>
                                        <?php if ($isBroadcast): ?>
                                            <div class="form-text fs-xs text-muted mt-1"><i class="bi bi-info-circle me-1"></i> This is a broadcast. Your reply will only be seen by the Project Manager.</div>
                                        <?php elseif ($isPublic): ?>
                                            <div class="form-text fs-xs text-muted mt-1"><i class="bi bi-info-circle me-1"></i> This is a shared room. Everyone in the group will see your reply.</div>
                                        <?php endif; ?>
                                    </form>
                                </div>
                                
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
