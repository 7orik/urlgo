<?php

namespace App\Admin\Controllers;

use App\Models\RedirectDomain;
use App\Services\RegistrableDomain;
use Dcat\Admin\Form;
use Dcat\Admin\Grid;
use Dcat\Admin\Http\Controllers\AdminController;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\MessageBag;
use Illuminate\Validation\Rule;

class RedirectDomainController extends AdminController
{
    protected $title = '域名管理';

    protected function grid()
    {
        return Grid::make(new RedirectDomain(), function (Grid $grid) {
            $grid->column('hostname', '域名');
            $grid->column('original_domain', '原域名');
            $grid->column('split_domains', '分流域名')->display(fn ($domains) => e(implode('、', $domains ?? [])));
            $grid->column('original_weight', '原域名权重')->display(fn ($weight) => $weight.'%');
            $grid->column('enabled', '状态')->switch();
            $grid->disableViewButton();
        });
    }

    protected function form()
    {
        return Form::make(new RedirectDomain(), function (Form $form) {
            $form->text('hostname', '域名')->placeholder('y1.com')->help('填写可注册主域名，子域名共用这条配置。');
            $form->text('original_domain', '原域名')->placeholder('www.y1.com?ch=137394')
                ->help('可带查询参数，无需填写 https://。');
            $form->textarea('split_domains', '分流域名')->rows(4)
                ->customFormat(fn ($value) => is_array($value) ? implode("\n", $value) : $value)
                ->placeholder("go1.y1.com?ch=137394\ngo2.y1.com")
                ->help('每行填写一个目标，可带查询参数。多个纯域名也可用逗号或分号分隔。');
            $form->number('original_weight', '原域名权重')->min(0)->max(100)->default(100)
                ->help('设为 100 时全部跳转到原域名。剩余权重由各分流域名均分。');
            $form->switch('enabled', '启用')->default(1);
            $form->disableViewCheck();

            $form->saving(function (Form $form) {
                $input = $form->input();
                $hostname = $input['hostname'] ?? null;
                $normalizeDestination = fn ($value) => is_string($value) ? RedirectDomain::normalizeDestination($value) : null;
                $input['hostname'] = is_string($hostname) ? RedirectDomain::normalizeHostname($hostname) : null;
                $input['original_domain'] = $normalizeDestination($input['original_domain'] ?? null);
                $originalHost = $input['original_domain'] === null
                    ? null : RedirectDomain::destinationHostname($input['original_domain']);
                $domains = $input['split_domains'] ?? [];
                if (is_string($domains)) {
                    $lines = preg_split('/\r\n|\r|\n/', $domains);
                    $domains = [];
                    foreach ($lines as $line) {
                        $items = str_contains($line, '?') ? [$line] : preg_split('/[\s,;]+/', str_replace(['，', '；'], ',', $line));
                        array_push($domains, ...$items);
                    }
                }
                if (is_array($domains)) {
                    $domains = array_filter($domains, fn ($domain) => $domain !== null
                        && (!is_string($domain) || trim($domain) !== ''));
                }
                $input['split_domains'] = is_array($domains) ? array_values(array_map($normalizeDestination, $domains)) : null;
                $input['enabled'] ??= 0;

                $unique = Rule::unique('redirect_domains', 'hostname');
                if ($form->getKey()) {
                    $unique->ignore($form->getKey());
                }

                $validator = Validator::make($input, [
                    'hostname' => ['bail', 'required', function ($attribute, $value, $fail) {
                        if (RegistrableDomain::fromHost($value) !== $value) {
                            $fail('请填写可注册主域名，例如 y1.com 或 example.co.uk。');
                        }
                    }, $unique],
                    'original_domain' => ['bail', 'required', function ($attribute, $value, $fail) use ($input, $originalHost) {
                        if ($originalHost === $input['hostname']) {
                            $fail('原域名须与入口域名不同。');
                        }
                    }],
                    'split_domains' => ['array', Rule::requiredIf(fn () => (int) ($input['original_weight'] ?? 100) < 100)],
                    'split_domains.*' => ['bail', 'required', 'distinct', function ($attribute, $value, $fail) use ($input, $originalHost) {
                        if (in_array(RedirectDomain::destinationHostname($value), [$input['hostname'], $originalHost], true)) {
                            $fail('分流目标的域名须与入口域名和原域名不同。');
                        }
                    }],
                    'original_weight' => 'required|integer|between:0,100',
                    'enabled' => 'required|boolean',
                ], [
                    'original_domain.required' => '请填写有效的原域名，例如 www.y1.com?ch=137394。',
                    'split_domains.required' => '原域名权重低于 100 时，请至少填写一个分流域名。',
                    'split_domains.*.required' => '请填写有效的分流域名，例如 go1.y1.com?ch=137394。',
                ], [
                    'hostname' => '域名',
                    'original_domain' => '原域名',
                    'split_domains' => '分流域名',
                    'split_domains.*' => '分流域名',
                    'original_weight' => '原域名权重',
                    'enabled' => '状态',
                ]);
                if ($validator->fails()) {
                    return $form->validationErrorsResponse($validator->errors());
                }

                foreach (['hostname', 'original_domain', 'split_domains', 'original_weight', 'enabled'] as $field) {
                    $form->input($field, $input[$field]);
                }
            });
        });
    }

    public function store()
    {
        return $this->saveDomain(fn (Form $form) => $form->store());
    }

    public function update($id)
    {
        return $this->saveDomain(fn (Form $form) => $form->update($id));
    }

    private function saveDomain(callable $save)
    {
        $form = $this->form();
        try {
            return $save($form);
        } catch (QueryException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) !== 1062) {
                throw $exception;
            }

            return $form->validationErrorsResponse(new MessageBag(['hostname' => ['该域名已存在。']]));
        }
    }
}
