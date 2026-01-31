<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File; 

class FileExplorerController extends Controller
{
    private string $basePath = 'E:/Partage';

    public function index(Request $request)
    {
        return view('index', [
            'currentPath' => ''
        ]);
    }

    private function normalizePath(string $path): string
    {
        return rtrim(str_replace('\\', '/', $path), '/');
    }

    public function browse(Request $request)
    {
        $relativePath = $request->get('path', '');

        // Si path vide → racine
        $fullPath = $relativePath
            ? realpath($this->basePath . '/' . $relativePath)
            : $this->basePath;

        if (!$fullPath || !is_dir($fullPath)) {
            abort(403, 'Chemin invalide');
        }

        // Normalisation pour comparaison sécurisée
        $fullPathNorm = $this->normalizePath($fullPath);
        $basePathNorm = $this->normalizePath($this->basePath);

        // Vérifie que $fullPath est bien sous $basePath
        if (substr($fullPathNorm, 0, strlen($basePathNorm)) !== $basePathNorm) {
            abort(403, 'Accès interdit');
        }

        return response()->json([
            'path' => $relativePath,
            'directories' => collect(File::directories($fullPath))
                ->map(fn($d) => basename($d)),
            'files' => collect(File::files($fullPath))
                ->map(fn($f) => $f->getFilename()),
        ]);
    }

    public function serve(Request $request)
    {
        $file = $request->get('file');

        if (!$file) {
            abort(404, 'Fichier non spécifié');
        }

        // Chemin absolu
        $fullPath = realpath($this->basePath . '/' . $file);

        // Vérifie que le fichier existe physiquement
        if (!$fullPath || !file_exists($fullPath) || !is_file($fullPath)) {
            abort(404, 'Fichier non trouvé');
        }

        // Normalisation des chemins pour sécurité
        $fullPathNorm = $this->normalizePath($fullPath);
        $basePathNorm = $this->normalizePath($this->basePath);

        // Sécurité : le fichier doit être sous basePath
        if (!str_starts_with($fullPathNorm, $basePathNorm)) {
            abort(403, 'Accès interdit');
        }

        // Retourne le fichier
        return response()->file($fullPath);
    }

    public function serveHtml(Request $request)
    {
        $file = $request->get('file');
        if (!$file) abort(404);

        // Chemin absolu vers le fichier HTML
        $fullPath = realpath($this->basePath . '/' . $file);

        if (!$fullPath || !is_file($fullPath) || pathinfo($fullPath, PATHINFO_EXTENSION) !== 'html') {
            abort(404);
        }

        // Sécurité : le fichier doit être dans la partition autorisée
        $fullPathNorm = rtrim(str_replace('\\', '/', $fullPath), '/');
        $basePathNorm = rtrim(str_replace('\\', '/', $this->basePath), '/');
        if (!str_starts_with($fullPathNorm, $basePathNorm)) {
            abort(403);
        }

        // Lire le contenu HTML
        $content = file_get_contents($fullPath);

        // Réécrire les href vers ton controller sécurisé
        $content = preg_replace_callback(
            '/href=["\'](.+?)["\']/i',
            function ($matches) use ($file) {
                $relativePath = dirname($file) . '/' . $matches[1];
                return 'href="/explorer/file?file=' . urlencode($relativePath) . '"';
            },
            $content
        );

        return response($content)->header('Content-Type', 'text/html');
    }
}
