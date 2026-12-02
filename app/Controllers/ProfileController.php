<?php
/**
 * ProfileController — Handles viewing and updating the authenticated user's profile.
 */

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Models\User;
use App\Services\AuditService;

class ProfileController extends Controller
{
    private User $userModel;

    public function __construct()
    {
        $this->userModel = new User();
    }

    /**
     * Show user profile page
     */
    public function show(): void
    {
        $userId = Session::get('user_id');
        $user = $this->userModel->find($userId);

        if (!$user) {
            $this->withError('User session invalid.');
            $this->redirect(url('auth/login'));
            return;
        }

        $db = Database::getInstance();
        $groups = $db->fetchAll(
            "SELECT g.name FROM `groups` g
             INNER JOIN group_members gm ON g.id = gm.group_id
             WHERE gm.user_id = ?",
            [$userId]
        );
        $groupNames = array_column($groups, 'name');

        $layout = 'app';
        $title = 'My Profile';
        $page = 'profile';

        $this->view('shared.profile.show', compact('layout', 'title', 'page', 'user', 'groupNames'));
    }

    /**
     * Show edit profile page
     */
    public function edit(): void
    {
        $userId = Session::get('user_id');
        $user = $this->userModel->find($userId);

        if (!$user) {
            $this->withError('User session invalid.');
            $this->redirect(url('auth/login'));
            return;
        }

        $layout = 'app';
        $title = 'Edit Profile';
        $page = 'profile';

        $this->view('shared.profile.edit', compact('layout', 'title', 'page', 'user'));
    }

    /**
     * Update profile details
     */
    public function update(): void
    {
        $userId = Session::get('user_id');
        $name = trim($this->input('name', ''));
        $phone = trim($this->input('phone', ''));
        $address = trim($this->input('address', ''));
        $emergencyContact = trim($this->input('emergency_contact', ''));
        $dateOfBirth = $this->input('date_of_birth', '');

        $errors = $this->validate($_POST, [
            'name' => 'required|max:100',
            'phone' => 'max:30',
        ]);

        if (!empty($errors)) {
            $this->backWithErrors($errors);
            return;
        }

        $updateData = [
            'name' => $name,
            'phone' => $phone,
            'address' => $address,
            'emergency_contact' => $emergencyContact,
            'date_of_birth' => !empty($dateOfBirth) ? $dateOfBirth : null,
        ];

        // Handle avatar upload if included in profile update form
        if (!empty($_FILES['avatar']['name']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            try {
                $avatarPath = $this->uploadFile('avatar', 'avatars', ['image/jpeg', 'image/png', 'image/webp']);
                if ($avatarPath) {
                    $user = $this->userModel->find($userId);
                    if (!empty($user['avatar_path'])) {
                        $oldRel = ltrim((string) $user['avatar_path'], '/');
                        foreach ([dirname(__DIR__, 2) . '/storage/uploads/' . $oldRel, dirname(__DIR__, 2) . '/assets/uploads/' . $oldRel] as $oldFile) {
                            if (is_file($oldFile)) {
                                @unlink($oldFile);
                            }
                        }
                    }
                    $updateData['avatar_path'] = $avatarPath;
                }
            } catch (\Exception $e) {
                $this->withError($e->getMessage());
                $this->redirect(url('shared/profile/edit'));
                return;
            }
        }

        $this->userModel->update($userId, $updateData);

        // Update session info
        $userSession = Session::get('user');
        if ($userSession) {
            $userSession['name'] = $name;
            if (isset($updateData['avatar_path'])) {
                $userSession['avatar_path'] = $updateData['avatar_path'];
            }
            Session::set('user', $userSession);
        }

        AuditService::log($userId, 'profile.updated', 'users', $userId);

        $this->withSuccess('Profile updated successfully.');
        $this->redirect(url('shared/profile'));
    }

    /**
     * Change Password
     */
    public function changePassword(): void
    {
        $userId = Session::get('user_id');
        $user = $this->userModel->find($userId);

        $errors = $this->validate($_POST, [
            'current_password' => 'required',
            'password' => 'required|min:8|confirmed',
        ]);

        if (empty($errors['current_password']) && !password_verify($_POST['current_password'], $user['password_hash'])) {
            $errors['current_password'] = 'Current password is incorrect.';
        }

        if (!empty($errors)) {
            $this->backWithErrors($errors);
            return;
        }

        $this->userModel->update($userId, [
            'password_hash' => password_hash($_POST['password'], PASSWORD_DEFAULT),
        ]);

        AuditService::log($userId, 'profile.password_changed', 'users', $userId);

        $this->withSuccess('Password changed successfully.');
        $this->redirect(url('shared/profile/edit'));
    }

    /**
     * Upload Avatar
     */
    public function uploadAvatar(): void
    {
        $userId = Session::get('user_id');

        if (empty($_FILES['avatar']['name'])) {
            $this->withError('No image selected.');
            $this->redirect(url('shared/profile/edit'));
            return;
        }

        try {
            $avatarPath = $this->uploadFile('avatar', 'avatars', ['image/jpeg', 'image/png', 'image/webp']);
            
            if ($avatarPath) {
                // Delete old avatar file if it exists and is not default
                $user = $this->userModel->find($userId);
                if (!empty($user['avatar_path'])) {
                    $oldRel = ltrim((string) $user['avatar_path'], '/');
                    foreach ([dirname(__DIR__, 2) . '/storage/uploads/' . $oldRel, dirname(__DIR__, 2) . '/assets/uploads/' . $oldRel] as $oldFile) {
                        if (is_file($oldFile)) {
                            @unlink($oldFile);
                        }
                    }
                }

                $this->userModel->update($userId, ['avatar_path' => $avatarPath]);

                // Update session
                $userSession = Session::get('user');
                $userSession['avatar_path'] = $avatarPath;
                Session::set('user', $userSession);

                AuditService::log($userId, 'profile.avatar_updated', 'users', $userId);
                $this->withSuccess('Profile avatar updated.');
            }
        } catch (\Exception $e) {
            $this->withError($e->getMessage());
        }

        $this->redirect(url('shared/profile/edit'));
    }

    /**
     * Switch Active Role view
     */
    public function switchRole(): void
    {
        $role = $this->input('role');
        $userRoles = userRoles();

        if (in_array($role, $userRoles, true)) {
            Session::set('active_role', $role);
            
            // Redirect to appropriate dashboard for the switched role
            match ($role) {
                'admin' => $this->redirect(url('admin/dashboard')),
                'hr' => $this->redirect(url('hr/dashboard')),
                'accountant' => $this->redirect(url('accountant/dashboard')),
                default => $this->redirect(url('employee/dashboard')),
            };
            return;
        }

        $this->withError('Invalid role selection.');
        $this->redirect(url('shared/profile'));
    }
}
