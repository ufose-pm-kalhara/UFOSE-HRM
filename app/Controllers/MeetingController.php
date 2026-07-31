<?php
/**
 * MeetingController — Handles video conferencing room lifecycle and rosters.
 */

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Models\User;
use App\Services\AuditService;

class MeetingController extends Controller
{
    private User $userModel;

    public function __construct()
    {
        $this->userModel = new User();
    }

    /**
     * List meetings
     */
    public function index(): void
    {
        $db = Database::getInstance();
        $userId = Session::get('user_id');

        $meetings = $db->fetchAll(
            "SELECT m.*, u.name as scheduler_name, mp.rsvp_status FROM meetings m
             INNER JOIN meeting_participants mp ON m.id = mp.meeting_id
             LEFT JOIN users u ON m.scheduled_by = u.id
             WHERE mp.user_id = ?
             ORDER BY m.start_datetime DESC",
            [$userId]
        );

        $layout = 'app';
        $title = 'Meetings';
        $page = 'meetings';

        $this->view('shared.meetings.index', compact('layout', 'title', 'page', 'meetings'));
    }

    /**
     * Create meeting page
     */
    public function create(): void
    {
        $employees = $this->userModel->where(['status' => 'active'], 'name', 'ASC');

        $layout = 'app';
        $title = 'Schedule Meeting';
        $page = 'meetings';

        $this->view('shared.meetings.create', compact('layout', 'title', 'page', 'employees'));
    }

    /**
     * Store meeting
     */
    public function store(): void
    {
        $userId = Session::get('user_id');
        $inputs = $this->allInput();

        $errors = $this->validate($inputs, [
            'title' => 'required|max:255',
            'start_datetime' => 'required',
            'end_datetime' => 'required',
        ]);

        if (!empty($errors)) {
            $this->backWithErrors($errors);
            return;
        }

        $roomSlug = 'ufose-' . bin2hex(random_bytes(8));
        $jitsiDomain = $_ENV['JITSI_DOMAIN'] ?? 'meet.jit.si';
        $jitsiUrl = "https://{$jitsiDomain}/{$roomSlug}";

        $db = Database::getInstance();
        $db->beginTransaction();
        try {
            $meetingId = $db->insert('meetings', [
                'title' => trim($inputs['title']),
                'description' => trim($inputs['description'] ?? ''),
                'room_slug' => $roomSlug,
                'scheduled_by' => $userId,
                'start_datetime' => $inputs['start_datetime'],
                'end_datetime' => $inputs['end_datetime'],
                'jitsi_room_url' => $jitsiUrl,
                'status' => 'scheduled',
            ]);

            // Add creator as accepted participant
            $db->insert('meeting_participants', [
                'meeting_id' => $meetingId,
                'user_id' => $userId,
                'rsvp_status' => 'accepted',
            ]);

            // Add other participants
            $participants = (array) $this->input('participants', []);
            foreach ($participants as $partId) {
                if ((int)$partId === $userId) continue;
                $db->insert('meeting_participants', [
                    'meeting_id' => $meetingId,
                    'user_id' => (int)$partId,
                    'rsvp_status' => 'pending',
                ]);

                // Create a notification for each participant
                $db->insert('notifications', [
                    'user_id' => (int)$partId,
                    'type' => 'meeting_invite',
                    'title' => 'New Meeting Invitation',
                    'message' => "You have been invited to meeting: " . trim($inputs['title']),
                    'link' => url("shared/meetings"),
                    'is_read' => 0,
                ]);
            }

            $db->commit();
            AuditService::log($userId, 'meeting.created', 'meetings', $meetingId);
            $this->withSuccess('Meeting scheduled successfully.');
            $this->redirect(url('shared/meetings'));
        } catch (\Exception $e) {
            $db->rollBack();
            $this->withError('Failed to create meeting.');
            $this->redirect(url('shared/meetings'));
        }
    }

    /**
     * Join meeting Jitsi room
     */
    public function join(int $id): void
    {
        $db = Database::getInstance();
        $userId = Session::get('user_id');

        $meeting = $db->fetch("SELECT * FROM meetings WHERE id = ?", [$id]);

        if (!$meeting || $meeting['status'] === 'cancelled') {
            $this->withError('Meeting not found or cancelled.');
            $this->redirect(url('shared/meetings'));
            return;
        }

        // Verify user is a participant
        $participant = $db->fetch(
            "SELECT * FROM meeting_participants WHERE meeting_id = ? AND user_id = ?",
            [$id, $userId]
        );

        if (!$participant) {
            $this->withError('You are not invited to this meeting.');
            $this->redirect(url('shared/meetings'));
            return;
        }

        // Update status to accepted if joining
        if ($participant['rsvp_status'] !== 'accepted') {
            $db->update('meeting_participants', ['rsvp_status' => 'accepted'], ['id' => $participant['id']]);
        }

        $jitsiDomain = $_ENV['JITSI_DOMAIN'] ?? 'meet.jit.si';
        if ($jitsiDomain === 'meet.yourcompany.com' || empty($jitsiDomain)) {
            $jitsiDomain = 'meet.jit.si';
        }

        $jitsiAppId = $_ENV['JITSI_APP_ID'] ?? '';
        $jitsiAppSecret = $_ENV['JITSI_APP_SECRET'] ?? '';
        
        if ($jitsiAppSecret === 'your_jitsi_secret_key_here' || empty($jitsiAppSecret)) {
            $jitsiAppId = '';
            $jitsiAppSecret = '';
        }

        $jwtToken = null;

        if (!empty($jitsiAppId) && !empty($jitsiAppSecret)) {
            $user = auth();
            $payload = [
                'iss' => $jitsiAppId,
                'aud' => $jitsiAppId,
                'sub' => $jitsiDomain,
                'room' => $meeting['room_slug'],
                'iat' => time(),
                'nbf' => time() - 10,
                'exp' => time() + 7200,
                'context' => [
                    'user' => [
                        'id' => (string)$user['id'],
                        'name' => $user['name'],
                        'email' => $user['email'],
                        'avatar' => avatar($user['avatar_path'] ?? null),
                        'affiliation' => ($meeting['scheduled_by'] == $user['id'] || $user['role'] === 'admin' || $user['role'] === 'hr') ? 'owner' : 'member'
                    ],
                    'features' => [
                        'livestreaming' => true,
                        'recording' => true,
                        'screen-sharing' => true
                    ]
                ]
            ];
            $jwtToken = \Firebase\JWT\JWT::encode($payload, $jitsiAppSecret, 'HS256');
        }

        $meetingPassword = substr(md5($meeting['room_slug'] . ($_ENV['DB_NAME'] ?? 'ufose_salt')), 0, 10);

        $layout = 'app';
        $title = $meeting['title'];
        $page = 'meetings';

        $this->view('shared.meetings.join', compact('layout', 'title', 'page', 'meeting', 'jitsiDomain', 'jwtToken', 'meetingPassword'));
    }

    /**
     * Cancel meeting
     */
    public function cancel(int $id): void
    {
        $userId = Session::get('user_id');
        $db = Database::getInstance();

        $meeting = $db->fetch("SELECT * FROM meetings WHERE id = ?", [$id]);

        if (!$meeting || $meeting['scheduled_by'] !== $userId) {
            $this->withError('Unauthorized action.');
            $this->redirect(url('shared/meetings'));
            return;
        }

        $db->update('meetings', ['status' => 'cancelled'], ['id' => $id]);

        AuditService::log($userId, 'meeting.cancelled', 'meetings', $id);
        $this->withSuccess('Meeting has been cancelled.');
        $this->redirect(url('shared/meetings'));
    }

    /**
     * Track participant joining the room (Jitsi integration webhook / client-side)
     */
    public function trackJoin(int $id): void
    {
        $userId = Session::get('user_id');
        $db = Database::getInstance();

        $db->exec(
            "UPDATE meeting_participants 
             SET joined_at = NOW() 
             WHERE meeting_id = ? AND user_id = ?",
            [$id, $userId]
        );

        $db->update('meetings', ['status' => 'live'], ['id' => $id]);

        $this->json(['status' => 'success']);
    }

    /**
     * Track participant leaving the room
     */
    public function trackLeave(int $id): void
    {
        $userId = Session::get('user_id');
        $db = Database::getInstance();

        $db->exec(
            "UPDATE meeting_participants 
             SET left_at = NOW() 
             WHERE meeting_id = ? AND user_id = ?",
            [$id, $userId]
        );

        $this->json(['status' => 'success']);
    }
}
