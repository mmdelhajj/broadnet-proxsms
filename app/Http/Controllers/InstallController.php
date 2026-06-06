<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;

/**
 * Minimal install wizard: requirements -> database -> admin. Once finished it
 * writes a lock file so the wizard can't be re-run.
 */
class InstallController extends Controller
{
    private function lockPath(): string
    {
        return storage_path('app/installed.lock');
    }

    private function guard()
    {
        if (File::exists($this->lockPath())) {
            return redirect('/')->with('status', 'Application is already installed.');
        }
        return null;
    }

    public function requirements()
    {
        if ($r = $this->guard()) {
            return $r;
        }

        $checks = [
            'PHP >= 8.2' => version_compare(PHP_VERSION, '8.2.0', '>='),
            'BCMath' => extension_loaded('bcmath'),
            'Mbstring' => extension_loaded('mbstring'),
            'OpenSSL' => extension_loaded('openssl'),
            'PDO' => extension_loaded('pdo'),
            'Tokenizer' => extension_loaded('tokenizer'),
            'XML' => extension_loaded('xml'),
            'cURL' => extension_loaded('curl'),
            'storage/ writable' => is_writable(storage_path()),
            '.env writable' => is_writable(base_path('.env')) || is_writable(base_path()),
        ];

        return view('install.requirements', compact('checks'));
    }

    public function databaseForm()
    {
        if ($r = $this->guard()) {
            return $r;
        }
        return view('install.database');
    }

    public function database(Request $request)
    {
        if ($r = $this->guard()) {
            return $r;
        }

        $data = $request->validate([
            'db_host' => ['required', 'string'],
            'db_port' => ['required', 'string'],
            'db_database' => ['required', 'string'],
            'db_username' => ['required', 'string'],
            'db_password' => ['nullable', 'string'],
        ]);

        // Test the connection before committing anything.
        config(['database.connections.install' => [
            'driver' => 'mysql', 'host' => $data['db_host'], 'port' => $data['db_port'],
            'database' => $data['db_database'], 'username' => $data['db_username'],
            'password' => $data['db_password'] ?? '', 'charset' => 'utf8mb4',
        ]]);

        try {
            DB::connection('install')->getPdo();
        } catch (\Throwable $e) {
            return back()->withInput()->withErrors(['db_host' => 'Cannot connect: '.$e->getMessage()]);
        }

        $this->writeEnv([
            'DB_CONNECTION' => 'mysql',
            'DB_HOST' => $data['db_host'],
            'DB_PORT' => $data['db_port'],
            'DB_DATABASE' => $data['db_database'],
            'DB_USERNAME' => $data['db_username'],
            'DB_PASSWORD' => $data['db_password'] ?? '',
        ]);

        Artisan::call('config:clear');
        Artisan::call('migrate', ['--force' => true, '--seed' => true]);

        return redirect()->route('install.admin.form');
    }

    public function adminForm()
    {
        if ($r = $this->guard()) {
            return $r;
        }
        return view('install.admin');
    }

    public function admin(Request $request)
    {
        if ($r = $this->guard()) {
            return $r;
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $admin = User::updateOrCreate(
            ['email' => $data['email']],
            [
                'name' => $data['name'],
                'password' => Hash::make($data['password']),
                'is_admin' => true,
                'status' => 'active',
                'email_verified_at' => now(),
            ]
        );
        if (method_exists($admin, 'syncRoles')) {
            $admin->syncRoles(['super-admin']);
        }

        File::put($this->lockPath(), now()->toString());

        return redirect()->route('login')->with('status', 'Installation complete. Please log in.');
    }

    /** Merge key/values into the project .env, preserving other lines. */
    private function writeEnv(array $values): void
    {
        $path = base_path('.env');
        $content = File::exists($path) ? File::get($path) : '';

        foreach ($values as $key => $value) {
            $line = $key.'="'.addslashes((string) $value).'"';
            if (preg_match("/^{$key}=.*$/m", $content)) {
                $content = preg_replace("/^{$key}=.*$/m", $line, $content);
            } else {
                $content .= PHP_EOL.$line;
            }
        }

        File::put($path, $content);
    }
}
