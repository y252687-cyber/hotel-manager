<?php

namespace App\Core;

class Env
{
    public static function load(string $filePath): void
    {
        if (!file_exists($filePath)) {
            throw new \RuntimeException("Le fichier .env est introuvable à l'emplacement : {$filePath}");
        }

        $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        foreach ($lines as $line) {
            // Retirer le BOM UTF-8 en début de fichier
            $line = preg_replace('/^\xEF\xBB\xBF/', '', $line);
            $line = trim($line);

            // Ignorer lignes vides et commentaires
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            if (!str_contains($line, '=')) {
                continue;
            }

            [$name, $value] = explode('=', $line, 2);
            $name  = trim($name);
            $value = trim($value);

            // Retirer les guillemets simples ou doubles autour de la valeur
            if (preg_match('/^"(.*)"$/', $value, $m) || preg_match("/^'(.*)'$/", $value, $m)) {
                $value = $m[1];
            }

            if (!array_key_exists($name, $_ENV) && !array_key_exists($name, $_SERVER)) {
                $_ENV[$name] = $value;
                putenv("{$name}={$value}");
            }
        }
    }

    public static function get(string $key, $default = null)
    {
        $value = $_ENV[$key] ?? getenv($key);

        if ($value === false || $value === null) {
            return $default;
        }

        if (is_string($value)) {
            // Nettoyer BOM + caractères de contrôle + espaces
            $value = preg_replace('/^\xEF\xBB\xBF/', '', $value);
            $value = preg_replace('/[\x00-\x1F\x7F]/', '', $value);
            $value = trim($value);
        }

        switch (strtolower((string) $value)) {
            case 'true':
            case '(true)':
                return true;
            case 'false':
            case '(false)':
                return false;
            case 'null':
            case '(null)':
                return null;
            case 'empty':
            case '(empty)':
                return '';
        }

        if ($value === '') {
            return $default;
        }

        return $value;
    }
}