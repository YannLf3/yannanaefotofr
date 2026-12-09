<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Models\Setting;

final class SettingsController extends AdminController
{
    protected string $nav = 'settings';

    public function edit(Request $request): Response
    {
        $values = [];
        foreach (Setting::definitions() as $name => $def) {
            $values[$name] = Setting::get($name);
        }

        return $this->view('settings', ['definitions' => Setting::definitions(), 'values' => $values]);
    }

    public function update(Request $request): Response
    {
        $validator = new Validator();
        $values = [];
        foreach (Setting::definitions() as $name => $def) {
            $value = $this->input($request, $name);
            $values[$name] = $def['type'] === 'url'
                ? $validator->httpsUrl($name, $value, $def['required'], $def['label'])
                : $validator->email($name, $value, $def['required'], $def['label']);
        }

        if ($validator->fails()) {
            return $this->view('settings', ['definitions' => Setting::definitions(), 'values' => $values, 'errors' => $validator->errors()], 422);
        }

        Setting::save($values, Auth::id());

        return $this->redirectWith('/admin/reglages', 'success', 'Réglages enregistrés.');
    }
}
