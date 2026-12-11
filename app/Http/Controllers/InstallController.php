<?php

namespace App\Http\Controllers;

use App\Services\Installation\InstallerService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InstallController extends Controller
{
    /**
     * Muestra el asistente de instalación.
     */
    public function show(InstallerService $installer): View
    {
        return view('install.index', [
            'requirements' => $installer->requirements(),
            'hasBlockingRequirements' => $installer->hasBlockingRequirements(),
        ]);
    }

    /**
     * Ejecuta la instalación con los datos del formulario.
     */
    public function store(Request $request, InstallerService $installer): View
    {
        $data = $request->validate([
            'app_name' => ['required', 'string', 'max:100'],
            'app_url' => ['required', 'url', 'max:255'],
            'environment' => ['required', 'in:local,production'],
            'db_connection' => ['required', 'in:mysql,sqlite'],
            'db_host' => ['nullable', 'required_if:db_connection,mysql', 'string', 'max:255'],
            'db_port' => ['nullable', 'required_if:db_connection,mysql', 'integer', 'between:1,65535'],
            'db_database' => ['nullable', 'string', 'max:255'],
            'db_username' => ['nullable', 'required_if:db_connection,mysql', 'string', 'max:255'],
            'db_password' => ['nullable', 'string', 'max:255'],
            'admin_name' => ['required', 'string', 'max:80'],
            'admin_email' => ['required', 'email', 'max:255'],
            'admin_password' => ['required', 'string', 'min:12', 'max:128', 'confirmed'],
        ]);

        $admin = $installer->install($data);

        return view('install.success', [
            'admin' => $admin,
            'siteUrl' => rtrim((string) $data['app_url'], '/'),
        ]);
    }
}
