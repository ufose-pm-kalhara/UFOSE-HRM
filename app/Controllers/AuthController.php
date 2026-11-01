<?php
/**
 * AuthController — Login, Logout, Accept Invite, Forgot/Reset Password
 */

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Core\Csrf;
use App\Models\User;
use App\Services\AuditService;

class AuthController extends Controller
{
    private User $userModel;

    public function __construct()
    {
        $this->userModel = new User();
    }

    /**
     * Show login page
     */
    public function showLogin(): void
    {
        // If already logged in, redirect to dashboard
        if (Session::get('user_id')) {
            $this->redirectToDashboard();
            return;
        }

        $layout = 'auth';
        $title = 'Sign In';
        $this->view('auth.login', compact('layout', 'title'));
    }

    /**
     * Show registration page
     */
    public function showRegister(): void
    {
        if (Session::get('user_id')) {
            $this->redirectToDashboard();
            return;
        }

        $layout = 'auth';
        $title = 'Create Account';
        $this->view('auth.register', compact('layout', 'title'));
    }

    /**
     * Process registration request
     */
    public function register(): void
    {
        $errors = $this->validate($_POST, [
            'name' => 'required|max:100',
            'email' => 'required|email|max:191',
            'phone' => 'required|max:30',
            'position' => 'required|max:100',
            'password' => 'required|min:8|confirmed',
        ]);

        if (empty($_FILES['avatar']['name'])) {
            $errors['avatar'] = 'Profile picture is required.';
        }

        // Email uniqueness check
        if (empty($errors['email']) && $this->userModel->findByEmail(trim($this->input('email')))) {
            $errors['email'] = 'This email is already registered.';
        }

        if (!empty($errors)) {
            $this->backWithErrors($errors);
            return;
        }

        // Handle profile picture upload
        try {
            $avatarPath = $this->uploadFile('avatar', 'avatars', ['image/jpeg', 'image/png', 'image/webp']);
        } catch (\Exception $e) {
            $this->backWithErrors(['avatar' => $e->getMessage()]);
            return;
        }

        // Register user with status = 'pending_invite' (awaiting approval)
        $userId = $this->userModel->create([
            'name' => trim($this->input('name')),
            'email' => trim($this->input('email')),
            'phone' => trim($this->input('phone')),
            'position' => trim($this->input('position')),
            'password_hash' => password_hash($this->input('password'), PASSWORD_DEFAULT),
            'role' => 'employee',
            'status' => 'pending_invite', // default pending approval
            'avatar_path' => $avatarPath,
        ]);

        AuditService::log(
            null,
            'user.registered',
            'user',
            $userId,
            ['email' => $this->input('email')]
        );

        Session::flash('success', 'Registration submitted successfully! Your account is pending HR or Admin approval.');
        $this->redirect(url('auth/login'));
    }

    /**
     * Process login
     */
    public function login(): void
    {
        $email = trim($this->input('email', ''));
        $password = $this->input('password', '');

        // Validate input
        $errors = $this->validate($_POST, [
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if (!empty($errors)) {
            $this->backWithErrors($errors);
            return;
        }

        // Attempt authentication
        $user = $this->userModel->authenticate($email, $password);

        if (!$user) {
            Session::flash('error', 'Invalid email or password.');
            Session::flash('old', ['email' => $email]);
            $this->redirect(url('auth/login'));
            return;
        }

        // Check if suspended
        if ($user['status'] === 'suspended') {
            Session::flash('error', 'Your account has been suspended. Please contact HR.');
            $this->redirect(url('auth/login'));
            return;
        }

        // Check if pending invite (hasn't set password yet)
        if ($user['status'] === 'pending_invite') {
            Session::flash('error', 'Please complete your registration using the invite link sent to your email.');
            $this->redirect(url('auth/login'));
            return;
        }

        // Fetch all assigned roles for multi-role support
        $db = \App\Core\Database::getInstance();
        $assignedRoles = $db->fetchAll("SELECT role FROM user_roles WHERE user_id = ?", [$user['id']]);
        $rolesList = array_map(fn($r) => $r['role'], $assignedRoles);
        
        // Add base role (admin or employee)
        if ($user['role'] === 'admin') {
            array_unshift($rolesList, 'admin');
        } else {
            if (!in_array('employee', $rolesList, true)) {
                $rolesList[] = 'employee';
            }
            if ($user['role'] !== 'employee' && !in_array($user['role'], $rolesList, true)) {
                $rolesList[] = $user['role'];
            }
        }
        $rolesList = array_values(array_unique($rolesList));

        // Determine primary active role
        $initialActiveRole = $user['role'];
        if ($user['role'] !== 'admin') {
            $privileged = array_values(array_filter($rolesList, fn($r) => $r !== 'employee'));
            if (!empty($privileged)) {
                $initialActiveRole = $privileged[0];
            }
        }

        // Login successful — regenerate session and store user data
        Session::regenerate();
        Session::set('user_id', $user['id']);
        Session::set('user', [
            'id' => $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
            'roles' => $rolesList,
            'status' => $user['status'],
            'avatar_path' => $user['avatar_path'],
        ]);
        Session::set('active_role', $initialActiveRole);

        // Update last login
        $this->userModel->updateLastLogin($user['id']);

        // Regenerate CSRF token
        Csrf::regenerate();

        $this->redirectToDashboard();
    }

    /**
     * Logout
     */
    public function logout(): void
    {
        Session::destroy();
        Session::start();
        Session::flash('success', 'You have been logged out successfully.');
        $this->redirect(url('auth/login'));
    }

    /**
     * Show accept invite page
     */
    public function showAcceptInvite(string $token): void
    {
        $user = $this->userModel->findByInviteToken($token);

        if (!$user) {
            $layout = 'auth';
            $title = 'Invalid Invitation';
            $error = 'This invitation link is invalid or has expired.';
            $this->view('auth.invite_invalid', compact('layout', 'title', 'error'));
            return;
        }

        $layout = 'auth';
        $title = 'Complete Registration';
        $this->view('auth.accept_invite', compact('layout', 'title', 'user', 'token'));
    }

    /**
     * Process invite acceptance
     */
    public function acceptInvite(string $token): void
    {
        $user = $this->userModel->findByInviteToken($token);

        if (!$user) {
            Session::flash('error', 'This invitation link is invalid or has expired.');
            $this->redirect(url('auth/login'));
            return;
        }

        $errors = $this->validate($_POST, [
            'name' => 'required|max:100',
            'password' => 'required|min:8|confirmed',
            'phone' => 'max:30',
        ]);

        if (!empty($errors)) {
            $this->backWithErrors($errors);
            return;
        }

        // Activate the user
        $this->userModel->update($user['id'], [
            'name' => trim($this->input('name')),
            'password_hash' => password_hash($this->input('password'), PASSWORD_DEFAULT),
            'phone' => trim($this->input('phone', '')),
            'status' => 'active',
            'invite_token' => null,
            'invite_token_expires' => null,
            'activated_at' => date('Y-m-d H:i:s'),
        ]);

        AuditService::log(
            $user['id'],
            'user.activated',
            'user',
            $user['id'],
            ['method' => 'invite_acceptance']
        );

        Session::flash('success', 'Registration complete! Please log in.');
        $this->redirect(url('auth/login'));
    }

    /**
     * Show forgot password form
     */
    public function showForgotPassword(): void
    {
        $layout = 'auth';
        $title = 'Forgot Password';
        $this->view('auth.forgot_password', compact('layout', 'title'));
    }

    /**
     * Process forgot password request
     */
    public function forgotPassword(): void
    {
        $email = trim($this->input('email', ''));

        $errors = $this->validate($_POST, [
            'email' => 'required|email',
        ]);

        if (!empty($errors)) {
            $this->backWithErrors($errors);
            return;
        }

        $user = $this->userModel->findByEmail($email);

        if ($user && $user['status'] === 'active') {
            $token = generateToken();
            $this->userModel->update($user['id'], [
                'reset_token' => $token,
                'reset_token_expires' => date('Y-m-d H:i:s', strtotime('+1 hour')),
            ]);

            // TODO: Send email with reset link via MailService
            // For dev, the token is logged
        }

        // Always show success to prevent email enumeration
        Session::flash('success', 'If an account exists with that email, a password reset link has been sent.');
        $this->redirect(url('auth/forgot-password'));
    }

    /**
     * Show reset password form
     */
    public function showResetPassword(string $token): void
    {
        $user = $this->userModel->findByResetToken($token);

        if (!$user) {
            $layout = 'auth';
            $title = 'Invalid Reset Link';
            $error = 'This password reset link is invalid or has expired.';
            $this->view('auth.invite_invalid', compact('layout', 'title', 'error'));
            return;
        }

        $layout = 'auth';
        $title = 'Reset Password';
        $this->view('auth.reset_password', compact('layout', 'title', 'token'));
    }

    /**
     * Process password reset
     */
    public function resetPassword(string $token): void
    {
        $user = $this->userModel->findByResetToken($token);

        if (!$user) {
            Session::flash('error', 'This password reset link is invalid or has expired.');
            $this->redirect(url('auth/login'));
            return;
        }

        $errors = $this->validate($_POST, [
            'password' => 'required|min:8|confirmed',
        ]);

        if (!empty($errors)) {
            $this->backWithErrors($errors);
            return;
        }

        $this->userModel->update($user['id'], [
            'password_hash' => password_hash($this->input('password'), PASSWORD_DEFAULT),
            'reset_token' => null,
            'reset_token_expires' => null,
        ]);

        AuditService::log($user['id'], 'user.password_reset', 'user', $user['id']);

        Session::flash('success', 'Password reset successfully. Please log in.');
        $this->redirect(url('auth/login'));
    }

    /**
     * Redirect to the role-appropriate dashboard
     */
    private function redirectToDashboard(): void
    {
        $role = activeRole();

        match ($role) {
            'admin' => $this->redirect(url('admin/dashboard')),
            'hr' => $this->redirect(url('hr/dashboard')),
            'accountant' => $this->redirect(url('accountant/dashboard')),
            default => $this->redirect(url('employee/dashboard')),
        };
    }
}
