<?php declare(strict_types=1);
namespace Modules\Settings\Controllers;

use App\Http\Controllers\Controller;
use App\Services\SettingsService;
use Core\Http\RedirectResponse;
use Core\Http\Request;
use Core\Http\Response;

class SettingController extends Controller
{
    private const HOTLINE_FIELDS = [
        'hotline_initial_delay' => ['key' => 'hotline_initial_delay_ms', 'minimum' => 0],
        'hotline_visible_duration' => ['key' => 'hotline_visible_duration_ms', 'minimum' => 1],
        'hotline_repeat_delay' => ['key' => 'hotline_repeat_delay_ms', 'minimum' => 1],
    ];

    public function __construct(private readonly SettingsService $settings)
    {
    }

    public function index(): Response
    {
        $defaults = [
            'hotline_initial_delay_ms' => (int) config('hotline.initial_delay_ms', 10000),
            'hotline_visible_duration_ms' => (int) config('hotline.visible_duration_ms', 10000),
            'hotline_repeat_delay_ms' => (int) config('hotline.repeat_delay_ms', 30000),
        ];

        return $this->view('settings::Admin.index', [
            'title' => trans('common.settings'),
            'settings' => array_merge($defaults, $this->settings->all()),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $input = $request->all();
        $rules = [
            'company_name' => 'required|string|max:255',
            'contact_email' => 'required|email',
            'contact_phone' => 'nullable|string|max:50',
            'default_meta_description' => 'nullable|string|max:255',
        ];
        foreach (array_keys(self::HOTLINE_FIELDS) as $field) {
            // Missing fields keep older settings forms compatible; present fields are required.
            $rules[$field] = array_key_exists($field, $input) ? 'required|integer' : 'nullable|integer';
        }
        $data = $request->validate($rules);

        $maxSeconds = (int) config('hotline.max_seconds', 86400);
        foreach (self::HOTLINE_FIELDS as $field => $options) {
            if (!array_key_exists($field, $data)) {
                continue;
            }

            $seconds = (int) $data[$field];
            $minimum = $options['minimum'];
            if ($seconds < $minimum || $seconds > $maxSeconds) {
                return $this->redirect(route('admin.settings.index'))->with('_errors', [
                    $field => [trans('settings.hotline_time_invalid', ['min' => $minimum, 'max' => $maxSeconds])],
                ]);
            }

            // The public widget and environment config use milliseconds.
            $data[$options['key']] = $seconds * 1000;
            unset($data[$field]);
        }

        $this->settings->setMany($data, auth()->id());
        return $this->redirect(route('admin.settings.index'))->with('_success', trans('common.saved'));
    }
}
