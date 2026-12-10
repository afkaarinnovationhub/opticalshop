<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;

/**
 * Serves uploaded logos from storage/uploads (outside the web root).
 * Only strictly-named image files are served, with a fixed content type.
 */
final class MediaController extends Controller
{
    public function logo(string $file): void
    {
        if (!preg_match('/^[a-f0-9]{24}\.(png|jpg|webp)$/', $file, $m)) {
            $this->notFound();
        }
        $path = config('uploads.dir') . '/logos/' . $file;
        if (!is_file($path)) {
            $this->notFound();
        }
        $types = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'webp' => 'image/webp'];
        header('Content-Type: ' . $types[$m[1]]);
        header('Content-Length: ' . filesize($path));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, max-age=86400');
        readfile($path);
        exit;
    }
}
