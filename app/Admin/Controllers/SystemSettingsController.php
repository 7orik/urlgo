<?php

namespace App\Admin\Controllers;

use App\Services\RedirectSettings;
use Dcat\Admin\Layout\Content;
use Dcat\Admin\Widgets\Checkbox;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class SystemSettingsController
{
    private const SOURCES = [
        'geolite2_enabled' => 'GeoLite2',
        'lite_enabled' => 'IPinfo Lite',
        'max_enabled' => 'IPinfo Max',
    ];

    public function index(Content $content, RedirectSettings $settings)
    {
        $saved = $settings->load();
        $config = $saved ?? $settings->defaults();
        $configured = $saved !== null;
        $keyPresent = [
            'lite' => $config['lite_token'] !== null,
            'max' => $config['max_token'] !== null,
        ];
        $enabled = array_keys(array_filter(array_intersect_key($config, self::SOURCES)));
        $sourceCheckboxes = Checkbox::make('enabled_sources[]', self::SOURCES)
            ->inline()
            ->check(old('enabled_sources', $enabled))
            ->render();

        return $content->header('系统设置')->body(view('admin.system-settings', compact(
            'configured', 'keyPresent', 'sourceCheckboxes'
        )));
    }

    public function update(Request $request, RedirectSettings $settings)
    {
        $current = $settings->load() ?? $settings->defaults();
        $selected = (array) $request->input('enabled_sources', []);
        $flags = [];
        foreach (array_keys(self::SOURCES) as $source) {
            $flags[$source] = in_array($source, $selected, true);
        }
        $validator = Validator::make($request->only(['lite_token', 'max_token']), [
            'lite_token' => [Rule::requiredIf($flags['lite_enabled'] && !$current['lite_token']), 'nullable', 'string', 'max:512'],
            'max_token' => [Rule::requiredIf($flags['max_enabled'] && !$current['max_token']), 'nullable', 'string', 'max:512'],
        ], [], ['lite_token' => 'IPinfo Lite Key', 'max_token' => 'IPinfo Max Key']);

        if ($validator->fails()) {
            return redirect(admin_url('system-settings'))->withErrors($validator)
                ->withInput(['enabled_sources' => array_keys(array_filter($flags))]);
        }

        $keys = $validator->validated();
        $settings->save($flags + [
            'lite_token' => $keys['lite_token'] ?? $current['lite_token'],
            'max_token' => $keys['max_token'] ?? $current['max_token'],
        ]);

        return redirect(admin_url('system-settings'))->with('redirect_settings_saved', true);
    }
}
