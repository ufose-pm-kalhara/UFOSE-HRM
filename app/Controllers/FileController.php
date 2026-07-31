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
        $cleanFilename = basename($filename);
        $baseDir = dirname(__DIR__, 2) . '/storage/uploads/';
        $publicDir = dirname(__DIR__, 2) . '/public/assets/uploads/';

        // Check potential storage and public asset locations
        $possiblePaths = [
            $publicDir . 'avatars/' . $cleanFilename,
            $baseDir . 'avatars/' . $cleanFilename,
            $baseDir . $filename,
            $baseDir . $cleanFilename,
        ];

        $filePath = null;
        foreach ($possiblePaths as $path) {
            if (file_exists($path) && is_file($path)) {
                $filePath = $path;
                break;
            }
        }

        if ($filePath) {
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $mimeType = $finfo->file($filePath);

            header("Content-Type: {$mimeType}");
            header("Content-Length: " . filesize($filePath));
            header("Cache-Control: no-cache, must-revalidate");
            header("Pragma: no-cache");
            readfile($filePath);
            exit;
        }

        // Fallback to default avatar SVG if file doesn't exist
        $defaultAvatar = dirname(__DIR__, 2) . '/public/assets/img/default-avatar.svg';
        if (file_exists($defaultAvatar)) {
            header("Content-Type: image/svg+xml");
            readfile($defaultAvatar);
            exit;
        }

        // Return a 404 response if default isn't found
        http_response_code(404);
        die('Avatar not found.');
    }
}
