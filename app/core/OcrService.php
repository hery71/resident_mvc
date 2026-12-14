<?php
class OcrService
{
    public function extractZones(array $file, string $language, $zones): array
    {
        if (!extension_loaded('gd')) throw new RuntimeException('L’extension PHP GD doit être activée.');
        if (!in_array($language, ['fra', 'eng', 'fra+eng'], true)) throw new RuntimeException('Langue invalide.');
        $keys = ['breakfast', 'lunch', 'dessert_lunch', 'dinner', 'dessert_dinner'];
        if (!is_array($zones) || count($zones) !== 5) throw new RuntimeException('Définissez les cinq zones de repas.');
        foreach ($keys as $key) {
            $zone = $zones[$key] ?? null;
            if (!is_array($zone)) throw new RuntimeException('Zone manquante : ' . $key);
            foreach (['x', 'y', 'width', 'height'] as $coordinate) {
                if (!isset($zone[$coordinate]) || !is_numeric($zone[$coordinate]) || !is_finite((float)$zone[$coordinate]) || $zone[$coordinate] < 0 || $zone[$coordinate] > 1) throw new RuntimeException('Coordonnées de découpage invalides.');
            }
            if ($zone['width'] <= 0 || $zone['height'] <= 0 || $zone['x'] + $zone['width'] > 1.000001 || $zone['y'] + $zone['height'] > 1.000001) throw new RuntimeException('Une zone dépasse l’image ou est vide.');
        }
        $source = $file['tmp_name'] ?? '';
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_string($source) || !is_uploaded_file($source)) throw new RuntimeException('Sélectionnez une image PNG ou JPEG valide.');
        if (filesize($source) > 20 * 1024 * 1024) throw new RuntimeException('Image limitée à 20 Mo.');
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($source);
        if (!in_array($mime, ['image/png', 'image/jpeg'], true)) throw new RuntimeException('Formats acceptés : PNG et JPEG.');
        $size = @getimagesize($source);
        if (!$size || $size[0] * $size[1] > 12000000) throw new RuntimeException('Image invalide ou trop grande (12 mégapixels maximum).');
        $image = $mime === 'image/png' ? @imagecreatefrompng($source) : @imagecreatefromjpeg($source);
        if (!$image) throw new RuntimeException('Impossible de lire cette image.');
        $temp = tempnam(sys_get_temp_dir(), 'ocrgd-');
        if ($temp === false) { imagedestroy($image); throw new RuntimeException('Dossier temporaire indisponible.'); }
        try {
            $result = [];
            foreach ($keys as $key) {
                $zone = $zones[$key];
                $x = min($size[0] - 1, (int)round($zone['x'] * $size[0]));
                $y = min($size[1] - 1, (int)round($zone['y'] * $size[1]));
                $width = min($size[0] - $x, max(1, (int)round($zone['width'] * $size[0])));
                $height = min($size[1] - $y, max(1, (int)round($zone['height'] * $size[1])));
                $crop = imagecrop($image, ['x' => $x, 'y' => $y, 'width' => $width, 'height' => $height]);
                if (!$crop) throw new RuntimeException('Échec du découpage.');
                try {
                    // White background and margin help Tesseract read small crops.
                    $scale = min(3, max(1, 900 / $width));
                    $w = (int)round($width * $scale); $h = (int)round($height * $scale);
                    if (($w + 24) * ($h + 24) > 16000000) { $w = $width; $h = $height; }
                    $padded = imagecreatetruecolor($w + 24, $h + 24);
                    try {
                        imagefill($padded, 0, 0, imagecolorallocate($padded, 255, 255, 255));
                        imagecopyresampled($padded, $crop, 12, 12, 0, 0, $w, $h, $width, $height);
                        if (!imagepng($padded, $temp)) throw new RuntimeException('Impossible de préparer la zone.');
                    } finally { imagedestroy($padded); }
                } finally { imagedestroy($crop); }
                $result[$key] = trim($this->run(['tesseract', $temp, 'stdout', '-l', $language, '--psm', '6']));
            }
            return $result;
        } finally { imagedestroy($image); unlink($temp); }
    }
    private function run(array $command, int $timeout = 45): string
    {
        $configFile = __DIR__ . '/../config/ocr.php';
        $tools = is_file($configFile) ? require $configFile : [];
        if ($command[0] === 'tesseract' && isset($tools['tessdata'])) {
            $command[] = '--tessdata-dir';
            $command[] = $tools['tessdata'];
        }
        if (isset($tools[$command[0]])) $command[0] = $tools[$command[0]];
        if (!is_callable('proc_open')) throw new RuntimeException('L’exécution des outils OCR est désactivée sur ce serveur.');
        $process = @proc_open($command, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        if (!is_resource($process)) throw new RuntimeException('Outil OCR introuvable. Vérifiez son installation.');
        fclose($pipes[0]);
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);
        $output = ''; $errors = ''; $start = microtime(true);
        try {
            do {
                $output .= stream_get_contents($pipes[1]);
                $errors .= stream_get_contents($pipes[2]);
                $status = proc_get_status($process);
                if (microtime(true) - $start > $timeout) {
                    proc_terminate($process);
                    throw new RuntimeException('Le traitement OCR a dépassé le délai autorisé. Essayez un document plus court.');
                }
                if ($status['running']) usleep(20000);
            } while ($status['running']);
            $output .= stream_get_contents($pipes[1]);
            if ($status['exitcode'] !== 0) throw new RuntimeException('Le traitement a échoué. Vérifiez les outils installés, les langues et la validité du document.');
            return $output;
        } finally {
            fclose($pipes[1]); fclose($pipes[2]); proc_close($process);
        }
    }

    public function status(): array
    {
        $result = [];
        foreach (['tesseract' => ['tesseract', '--list-langs'], 'pdfinfo' => ['pdfinfo', '-v'], 'pdftoppm' => ['pdftoppm', '-v']] as $name => $command) {
            try { $result[$name] = $this->run($command, 5); }
            catch (RuntimeException $e) { $result[$name] = false; }
        }
        return $result;
    }

    public function extract(array $file, string $language): string
    {
        if (!in_array($language, ['fra', 'eng', 'fra+eng'], true)) throw new RuntimeException('Langue invalide.');
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) throw new RuntimeException('Sélectionnez un fichier valide. Vérifiez la limite de téléversement du serveur.');
        $source = $file['tmp_name'] ?? '';
        if (!is_string($source) || !is_uploaded_file($source)) throw new RuntimeException('Téléversement invalide.');
        if (filesize($source) > 20 * 1024 * 1024) throw new RuntimeException('Le fichier doit faire au maximum 20 Mo.');
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($source);
        if (!in_array($mime, ['application/pdf', 'image/png', 'image/jpeg'], true)) throw new RuntimeException('Formats acceptés : PDF, PNG et JPEG.');
        $dir = sys_get_temp_dir() . '/resident-ocr-' . bin2hex(random_bytes(16));
        if (!mkdir($dir, 0700)) throw new RuntimeException('Impossible de créer le dossier temporaire.');
        try {
            $input = $dir . '/document';
            if (!move_uploaded_file($source, $input)) throw new RuntimeException('Impossible de lire le fichier envoyé.');
            $images = [$input];
            if ($mime === 'application/pdf') {
                $info = $this->run(['pdfinfo', $input]);
                if (!preg_match('/^Pages:\s+(\d+)/m', $info, $match) || (int)$match[1] > 10) throw new RuntimeException('Les PDF sont limités à 10 pages.');
                $images = [];
                for ($page = 1; $page <= (int)$match[1]; $page++) {
                    $prefix = $dir . '/page-' . $page;
                    $this->run(['pdftoppm', '-f', (string)$page, '-l', (string)$page, '-singlefile', '-scale-to', '3000', '-png', $input, $prefix]);
                    $images[] = $prefix . '.png';
                }
            } else {
                $size = @getimagesize($input);
                if (!$size || $size[0] * $size[1] > 40000000) throw new RuntimeException('Image invalide ou trop grande (40 mégapixels maximum).');
            }
            $pages = [];
            foreach ($images as $index => $image) {
                $pages[] = '--- Page ' . ($index + 1) . " ---\n" . trim($this->run(['tesseract', $image, 'stdout', '-l', $language]));
            }
            return implode("\n\n", $pages);
        } finally {
            foreach (glob($dir . '/*') ?: [] as $path) unlink($path);
            rmdir($dir);
        }
    }
}
