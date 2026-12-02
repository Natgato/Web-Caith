<?php

namespace App\Console\Commands;

use Database\Seeders\DemoPresentationSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class StartDemo extends Command
{
    protected $signature = 'caith:demo
        {--solo-semillas : Prepara los ejemplos y termina para usar Apache de XAMPP}
        {--host=127.0.0.1 : Dirección local del servidor}
        {--port=8000 : Puerto del servidor}';

    protected $description = 'Prepara una presentación local con datos ficticios y arranca la web';

    public function handle(): int
    {
        if (! app()->environment('local', 'testing')) {
            $this->error('La demostración requiere APP_ENV=local o testing.');

            return self::FAILURE;
        }

        $validator = Validator::make($this->options(), [
            'port' => ['required', 'integer', 'between:1,65535'],
            'host' => ['required', 'string', 'regex:/^(localhost|(?:\d{1,3}\.){3}\d{1,3})$/'],
        ]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        config(['caith.demo_enabled' => true]);
        if (! $this->prepareInstallation()) {
            return self::FAILURE;
        }
        if ($this->call('migrate', ['--force' => true]) !== self::SUCCESS
            || $this->call('db:seed', ['--class' => DemoPresentationSeeder::class, '--force' => true]) !== self::SUCCESS) {
            return self::FAILURE;
        }

        $this->info('Presentación preparada. Todos los nuevos ejemplos están identificados como ficticios.');
        $this->table(['Acceso', 'Correo', 'Contraseña inicial'], [
            ['Administrador', config('caith.demo_email'), config('caith.demo_password')],
            ['Usuario', DemoPresentationSeeder::USER_EMAIL, DemoPresentationSeeder::USER_PASSWORD],
        ]);
        $this->line('Si una cuenta ya existía, se conserva su contraseña actual.');

        if ($this->option('solo-semillas')) {
            $this->info('Puedes abrir la web desde Apache de XAMPP.');
            $this->line('Con XAMPP en htdocs/Web-Caith: http://localhost/Web-Caith/public/');

            return self::SUCCESS;
        }

        $url = 'http://'.$this->option('host').':'.$this->option('port');
        $socket = @stream_socket_server('tcp://'.$this->option('host').':'.$this->option('port'), $errorCode, $errorMessage);
        if ($socket === false) {
            $this->error('El puerto está ocupado. Si CAITH ya está abierto, entra en '.$url.'. Para otro servidor usa --port=8001.');
            return self::FAILURE;
        }
        fclose($socket);
        $this->info('Web '.$url.' · Administración '.$url.'/admin/login · Usuario '.$url.'/cuenta/entrar');
        $this->line('Ctrl+C detiene el servidor.');

        // Laravel serve forwards these overrides to its child PHP process.
        $overrides = [
            'APP_URL' => $url,
            'APP_DEBUG' => 'false',
            'CAITH_DEMO_ENABLED' => 'true',
            'CAITH_FORMS_ENABLED' => 'true',
            'CAITH_PREVIEW_INSTITUTIONAL' => 'true',
        ];
        $previous = [];
        foreach ($overrides as $key => $value) {
            $previous[$key] = $_ENV[$key] ?? null;
            $_ENV[$key] = $value;
        }

        try {
            return $this->call('serve', [
                '--host' => $this->option('host'),
                '--port' => $this->option('port'),
                '--tries' => 0,
                '--no-reload' => true,
            ]);
        } finally {
            foreach ($previous as $key => $value) {
                if ($value === null) {
                    unset($_ENV[$key]);
                } else {
                    $_ENV[$key] = $value;
                }
            }
        }
    }

    private function prepareInstallation(): bool
    {
        foreach (['css/styles.css', 'js/composition.js', 'js/reportaje-template.js', 'vendor/pretext/layout.js'] as $asset) {
            if (! is_file(public_path($asset))) {
                $this->error('Falta el recurso local public/'.$asset.'. Recupera los archivos del repositorio antes de arrancar.');
                return false;
            }
        }
        foreach (['framework/cache/data', 'framework/sessions', 'framework/views', 'logs', 'app/private'] as $directory) {
            $path = storage_path($directory);
            if (! is_dir($path) && ! mkdir($path, 0755, true) && ! is_dir($path)) {
                $this->error('No se pudo crear storage/'.$directory.'.');
                return false;
            }
            if (! is_writable($path)) {
                $this->error('Faltan permisos de escritura en storage/'.$directory.'.');
                return false;
            }
        }
        try {
            try {
                DB::connection()->getPdo();
            } catch (\PDOException $exception) {
                $connection = config('database.default');
                $settings = DB::connection()->getConfig();
                if (($settings['driver'] ?? '') !== 'mysql' || ($exception->errorInfo[1] ?? null) !== 1049) {
                    throw $exception;
                }
                $database = $settings['database'];
                if (! preg_match('/^[a-zA-Z0-9_]+$/D', $database)) {
                    $this->error('Crea manualmente la base indicada en .env; su nombre requiere configuración especial.');
                    return false;
                }
                $server = $settings;
                $server['database'] = null;
                $server['url'] = null;
                config(['database.connections.caith_setup' => $server]);
                try {
                    DB::connection('caith_setup')->statement('CREATE DATABASE IF NOT EXISTS `'.$database.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
                } finally {
                    DB::purge('caith_setup');
                }
                DB::purge($connection);
                DB::connection()->getPdo();
                $this->info('Base de datos creada.');
            }
            if (! config('app.key')) {
                if (DB::connection()->getSchemaBuilder()->getTableListing() !== []) {
                    $this->error('Falta APP_KEY y la base ya contiene tablas. Recupera la clave original de .env para conservar los datos cifrados.');
                    return false;
                }
                if (! is_file(base_path('.env')) || $this->call('key:generate', ['--force' => true]) !== self::SUCCESS) {
                    return false;
                }
            }
        } catch (\Throwable $exception) {
            // Never print a connection exception: it can contain credentials or a DSN.
            $this->error('No se pudo preparar la base. Revisa MySQL y DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME y DB_PASSWORD en .env. No se borraron datos.');
            return false;
        }
        $this->info('Recursos del editor y almacenamiento comprobados. No necesitas npm ni Vite.');
        return true;
    }
}
