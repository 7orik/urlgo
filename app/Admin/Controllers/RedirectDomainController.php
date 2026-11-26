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
            $form->text('original_domain', '原域名')->placeholder('www.y1.com');
            $form->tags('split_domains', '分流域名')->help('输入域名后按回车添加。');
            $form->number('original_weight', '原域名权重')->min(0)->max(100)->default(100)
                ->help('设为 100 时全部跳转到原域名。剩余权重由各分流域名均分。');
            $form->switch('enabled', '启用')->default(1);
            $form->disableViewCheck();

            $form->saving(function (Form $form) {
                $input = $form->input();
                $normalize = fn ($domain) => is_string($domain) ? RedirectDomain::normalizeHostname($domain) : null;
                $input['hostname'] = $normalize($input['hostname'] ?? null);
                $input['original_domain'] = $normalize($input['original_domain'] ?? null);
                $domains = $input['split_domains'] ?? [];
                $input['split_domains'] = is_array($domains) ? array_values(array_map($normalize, $domains)) : null;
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
                    'original_domain' => ['bail', 'required', 'different:hostname'],
                    'split_domains' => ['array', Rule::requiredIf(fn () => (int) ($input['original_weight'] ?? 100) < 100)],
                    'split_domains.*' => ['required', 'distinct', 'different:hostname,original_domain'],
                    'original_weight' => 'required|integer|between:0,100',
                    'enabled' => 'required|boolean',
                ], [], [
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
