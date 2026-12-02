<?php
/**
 * Base Controller — provides view rendering, redirects, JSON responses, and validation helpers.
 */

namespace App\Core;

class Controller
{
    /**
     * Render a PHP view with data
     */
    protected function view(string $view, array $data = []): void
    {
        // Make data available as variables in the view
        extract($data);

        // Build the view file path
        $viewPath = dirname(__DIR__) . '/Views/' . str_replace('.', '/', $view) . '.php';

        if (!file_exists($viewPath)) {
            http_response_code(500);
            die("View not found: {$view}");
        }

        // Start output buffering for the content
        ob_start();
        require $viewPath;
        $__content = ob_get_clean();

        // If a layout is specified, wrap content in it
        if (isset($layout)) {
            $layoutPath = dirname(__DIR__) . '/Views/layouts/' . $layout . '.php';
            if (file_exists($layoutPath)) {
                require $layoutPath;
                return;
            }
        }

        // No layout — output directly
        echo $__content;
    }

    /**
     * Redirect to a URL
     */
    protected function redirect(string $url): void
    {
        header("Location: {$url}");
        exit;
    }

    /**
     * Send a JSON response
     */
    protected function json(mixed $data, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    /**
     * Get the current authenticated user data from session
     */
    protected function auth(): ?array
    {
        return Session::get('user');
    }

    /**
     * Check if user is authenticated
     */
    protected function isAuthenticated(): bool
    {
        return Session::get('user_id') !== null;
    }

    /**
     * Get POST data with optional default
     */
    protected function input(string $key, mixed $default = null): mixed
    {
        return $_POST[$key] ?? $_GET[$key] ?? $default;
    }

    /**
     * Get all POST data
     */
    protected function allInput(): array
    {
        return array_merge($_GET, $_POST);
    }

    /**
     * Simple validation — returns array of errors
     */
    protected function validate(array $data, array $rules): array
    {
        $errors = [];

        foreach ($rules as $field => $ruleString) {
            $fieldRules = explode('|', $ruleString);
            $value = $data[$field] ?? null;
            $label = ucfirst(str_replace('_', ' ', $field));

            foreach ($fieldRules as $rule) {
                $params = [];
                if (str_contains($rule, ':')) {
                    [$rule, $paramStr] = explode(':', $rule, 2);
                    $params = explode(',', $paramStr);
                }

                switch ($rule) {
                    case 'required':
                        if (empty($value) && $value !== '0') {
                            $errors[$field] = "{$label} is required.";
                        }
                        break;

                    case 'email':
                        if (!empty($value) && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                            $errors[$field] = "{$label} must be a valid email.";
                        }
                        break;

                    case 'min':
                        if (!empty($value) && strlen($value) < (int)$params[0]) {
                            $errors[$field] = "{$label} must be at least {$params[0]} characters.";
                        }
                        break;

                    case 'max':
                        if (!empty($value) && strlen($value) > (int)$params[0]) {
                            $errors[$field] = "{$label} must not exceed {$params[0]} characters.";
                        }
                        break;

                    case 'confirmed':
                        $confirmField = $field . '_confirmation';
                        if (($data[$confirmField] ?? null) !== $value) {
                            $errors[$field] = "{$label} confirmation does not match.";
                        }
                        break;

                    case 'date':
                        if (!empty($value) && strtotime($value) === false) {
                            $errors[$field] = "{$label} must be a valid date.";
                        }
                        break;

                    case 'in':
                        if (!empty($value) && !in_array($value, $params)) {
                            $errors[$field] = "{$label} is invalid.";
                        }
                        break;

                    case 'numeric':
                        if (!empty($value) && !is_numeric($value)) {
                            $errors[$field] = "{$label} must be numeric.";
                        }
                        break;
                }
            }
        }

        return $errors;
    }

    /**
     * Flash validation errors and old input, then redirect back
     */
    protected function backWithErrors(array $errors): void
    {
        Session::flash('errors', $errors);
        Session::flash('old', $_POST);
        $referer = $_SERVER['HTTP_REFERER'] ?? '/';
        $this->redirect($referer);
    }

    /**
     * Flash a success message
     */
    protected function withSuccess(string $message): void
    {
        Session::flash('success', $message);
    }

    /**
     * Flash an error message
     */
    protected function withError(string $message): void
    {
        Session::flash('error', $message);
    }

    /**
     * Handle file upload
     */
    protected function uploadFile(string $inputName, string $targetDir, array $allowedTypes = []): ?string
    {
        if (!isset($_FILES[$inputName]) || $_FILES[$inputName]['error'] !== UPLOAD_ERR_OK) {
            return null;
        }

        $file = $_FILES[$inputName];
        $maxSize = (int)($_ENV['UPLOAD_MAX_SIZE'] ?? 5242880); // 5MB default

        if ($file['size'] > $maxSize) {
            throw new \RuntimeException('File size exceeds the maximum limit.');
        }

        if (!empty($allowedTypes)) {
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $mimeType = $finfo->file($file['tmp_name']);
            if (!in_array($mimeType, $allowedTypes)) {
                throw new \RuntimeException('File type not allowed.');
            }
        }

        // Generate unique filename
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = bin2hex(random_bytes(16)) . '.' . strtolower($ext);

        $fullDir = dirname(__DIR__, 2) . '/storage/uploads/' . trim($targetDir, '/');
        if (!is_dir($fullDir)) {
            @mkdir($fullDir, 0755, true);
        }
        @chmod($fullDir, 0755);

        $fullPath = $fullDir . '/' . $filename;
        if (!move_uploaded_file($file['tmp_name'], $fullPath)) {
            throw new \RuntimeException('Failed to upload file.');
        }
        @chmod($fullPath, 0644);

        // Also copy to assets/uploads for direct static serving
        $publicDir = dirname(__DIR__, 2) . '/assets/uploads/' . trim($targetDir, '/');
        if (!is_dir($publicDir)) {
            @mkdir($publicDir, 0755, true);
        }
        @chmod($publicDir, 0755);
        $publicPath = $publicDir . '/' . $filename;
        if (@copy($fullPath, $publicPath)) {
            @chmod($publicPath, 0644);
        }

        return trim($targetDir, '/') . '/' . $filename;
    }
}
