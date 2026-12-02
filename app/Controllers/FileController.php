<?php
/**
 * FileController — handles serving uploaded files from the non-public storage directory.
 */

namespace App\Controllers;

use App\Core\Controller;

class FileController extends Controller
{
    /**
     * Serve uploaded avatar images
     */
    public function serveAvatar(string $filename): void
    {
        // Extract clean filename and relative subpath if provided
        $decoded = rawurldecode($filename);
        $cleanFilename = basename($decoded);
        $baseDir = dirname(__DIR__, 2) . '/storage/uploads/';
        $publicDir = dirname(__DIR__, 2) . '/assets/uploads/';

        // Check potential storage and public asset locations
        $possiblePaths = [
            $publicDir . 'avatars/' . $cleanFilename,
            $baseDir . 'avatars/' . $cleanFilename,
            $baseDir . ltrim($decoded, '/'),
            $baseDir . $cleanFilename,
        ];

        $filePath = null;
        foreach ($possiblePaths as $path) {
            if (is_file($path)) {
                $filePath = $path;
                break;
            }
        }

        while (ob_get_level() > 0) {
            @ob_end_clean();
        }

        if ($filePath) {
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $mimeType = $finfo->file($filePath) ?: 'application/octet-stream';

            header("Content-Type: {$mimeType}");
            header("Content-Length: " . filesize($filePath));
            header("Cache-Control: public, max-age=86400");
            readfile($filePath);
            exit;
        }

        // Fallback to default avatar SVG if file doesn't exist
        $defaultAvatar = dirname(__DIR__, 2) . '/assets/img/default-avatar.svg';
        if (is_file($defaultAvatar)) {
            header("Content-Type: image/svg+xml");
            readfile($defaultAvatar);
            exit;
        }

        // Return a 404 response if default isn't found
        http_response_code(404);
        die('Avatar not found.');
    }
}
