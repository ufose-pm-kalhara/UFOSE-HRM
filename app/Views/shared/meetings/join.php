<div class="row fade-in">
    <div class="col-md-12 mb-4">
        <div class="card" style="background: var(--bg-card); border: 1px solid var(--border-color);">
            <div class="card-header border-color d-flex justify-content-between align-items-center">
                <div>
                    <h3 class="card-title h5 mb-1 text-accent"><?= e($meeting['title']) ?></h3>
                    <p class="text-secondary fs-xs mb-0"><?= e($meeting['description']) ?></p>
                </div>
                <a href="<?= url('shared/meetings') ?>" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-box-arrow-left me-1"></i> Exit Room
                </a>
            </div>
            <div class="card-body p-0">
                <div id="jitsi-container" style="height: 650px; background: #000;"></div>
            </div>
        </div>
    </div>
</div>

<!-- Jitsi External API Script -->
<script src="https://<?= $jitsiDomain ?>/external_api.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const domain = "<?= $jitsiDomain ?>";
        const options = {
            roomName: "<?= $meeting['room_slug'] ?>",
            parentNode: document.getElementById('jitsi-container'),
            width: '100%',
            height: '100%',
            <?php if (!empty($jwtToken)): ?>
            jwt: "<?= $jwtToken ?>",
            <?php endif; ?>
            configOverwrite: {
                startWithAudioMuted: false,
                startWithVideoMuted: false,
                prejoinPageEnabled: false,
                toolbarButtons: [
                    'microphone', 'camera', 'closedcaptions', 'desktop', 'embedmeeting', 'fullscreen',
                    'fodeviceselection', 'hangup', 'profile', 'chat', 'recording',
                    'livestreaming', 'etherpad', 'sharedvideo', 'settings', 'raisehand',
                    'videoquality', 'filmstrip', 'invite', 'feedback', 'stats', 'shortcuts',
                    'tileview', 'videobackgroundblur', 'download', 'help', 'mute-everyone',
                    'security', 'participants-pane'
                ]
            },
            interfaceConfigOverwrite: {
                TILE_VIEW_MAX_COLUMNS: 3,
                TOOLBAR_BUTTONS: [
                    'microphone', 'camera', 'closedcaptions', 'desktop', 'embedmeeting', 'fullscreen',
                    'fodeviceselection', 'hangup', 'profile', 'chat', 'recording',
                    'livestreaming', 'etherpad', 'sharedvideo', 'settings', 'raisehand',
                    'videoquality', 'filmstrip', 'invite', 'feedback', 'stats', 'shortcuts',
                    'tileview', 'videobackgroundblur', 'download', 'help', 'mute-everyone',
                    'security', 'participants-pane'
                ]
            },
            userInfo: {
                displayName: "<?= e(auth()['name']) ?>",
                email: "<?= e(auth()['email']) ?>"
            }
        };

        const api = new JitsiMeetExternalAPI(domain, options);

        // Track when participant joins
        api.addEventListener('videoConferenceJoined', () => {
            // Set password for the meeting room
            api.executeCommand('password', "<?= $meetingPassword ?>");

            fetch("<?= url('api/meetings/' . $meeting['id'] . '/track-join') ?>", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                }
            });
        });

        // Supply password if prompted
        api.addEventListener('passwordRequired', () => {
            api.executeCommand('password', "<?= $meetingPassword ?>");
        });

        // Track when participant leaves
        api.addEventListener('videoConferenceLeft', () => {
            fetch("<?= url('api/meetings/' . $meeting['id'] . '/track-leave') ?>", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                }
            });
        });
    });
</script>
