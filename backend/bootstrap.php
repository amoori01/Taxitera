<?php
declare(strict_types=1);

// Load KEY=value settings for local PHP/XAMPP use. Environment values supplied
// by Docker, Apache, or the shell take precedence over backend/.env.
$envFile = __DIR__ . '/.env';
if (is_file($envFile)) {
    $settings = parse_ini_file($envFile, false, INI_SCANNER_RAW);
    if (is_array($settings)) {
        foreach ($settings as $key => $value) {
            if (getenv((string) $key) === false) {
                $value = (string) $value;
                putenv($key . '=' . $value);
                $_ENV[$key] = $value;
            }
        }
    }
}
