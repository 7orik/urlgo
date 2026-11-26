<?php

namespace App\Admin\Controllers;

use App\Models\RedirectRule;
use App\Models\RedirectTarget;
use Dcat\Admin\Form;
use Dcat\Admin\Grid;
use Dcat\Admin\Http\Controllers\AdminController;
use Dcat\Admin\Layout\Content;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\MessageBag;
use Illuminate\Validation\Rule;

class RedirectRuleController extends AdminController
{
    protected $title = '分流规则';

    public function index(Content $content)
    {
        $content->header($this->title);
        if (!RedirectRule::available()->where('country', 'DEFAULT')->exists()) {
            $content->description('默认组缺少可用目标，请先配置至少一条启用规则和对应目标。');
        }

        return $content->body($this->grid());
    }

    protected function grid()
    {
        $totals = RedirectRule::available()->selectRaw('country, SUM(weight) AS total')
            ->groupBy('country')->pluck('total', 'country');

        return Grid::make(RedirectRule::with('target'), function (Grid $grid) use ($totals) {
            $grid->column('country', '国家或分组');
            $grid->column('target.name', '跳转目标');
            $grid->column('target.enabled', '目标状态')->using([0 => '目标已停用', 1 => '启用']);
            $grid->column('weight', '权重');
            $grid->column('enabled', '规则状态')->using([0 => '停用', 1 => '启用']);
            $grid->column('percentage', '预计流量比例')->display(function () use ($totals) {
                $total = $totals[$this->country] ?? 0;

                return $this->enabled && data_get($this, 'target.enabled') && $total > 0
                    ? number_format($this->weight * 100 / $total, 2).'%' : '—';
            });
            $grid->disableViewButton();
        });
    }

    protected function form()
    {
        return Form::make(new RedirectRule(), function (Form $form) {
            $form->text('country', '国家或分组')->default('DEFAULT')->help('填写两位国家代码或 DEFAULT。');
            $form->select('target_id', '跳转目标')->options(
                RedirectTarget::orderBy('name')->get()->mapWithKeys(fn (RedirectTarget $target) => [
                    $target->id => $target->name.($target->enabled ? '' : '（已停用）'),
                ])->all()
            );
            $form->number('weight', '权重')->min(0)->default(100);
            $form->switch('enabled', '启用')->default(1);
            $form->disableViewCheck();

            $form->saving(function (Form $form) {
                $input = $form->input();
                $country = $input['country'] ?? null;
                $input['country'] = is_string($country) ? strtoupper(trim($country)) : $country;
                $unique = Rule::unique('redirect_rules', 'country')
                    ->where('target_id', filter_var($input['target_id'] ?? null, FILTER_VALIDATE_INT) ?: 0);
                if ($form->getKey()) {
                    $unique->ignore($form->getKey());
                }

                $minimum = !empty($input['enabled']) ? 1 : 0;
                $validator = Validator::make($input, [
                    'country' => ['bail', 'required', 'string', 'regex:/^(?:[A-Z]{2}|DEFAULT)$/D', $unique],
                    'target_id' => 'required|integer|exists:redirect_targets,id',
                    'weight' => "required|integer|min:$minimum|max:4294967295",
                    'enabled' => 'nullable|boolean',
                ], ['country.unique' => '此国家或分组已配置该目标。', 'weight.min' => '启用规则的权重必须大于 0。']);
                if ($validator->fails()) {
                    return $form->validationErrorsResponse($validator->errors());
                }

                $form->input('country', $input['country']);
                $form->input('enabled', (int) ($input['enabled'] ?? 0));
            });
        });
    }

    public function store()
    {
        return $this->saveRule(fn (Form $form) => $form->store());
    }

    public function update($id)
    {
        return $this->saveRule(fn (Form $form) => $form->update($id));
    }

    private function saveRule(callable $save)
    {
        $form = $this->form();
        try {
            return $save($form);
        } catch (QueryException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) !== 1062) {
                throw $exception;
            }

            return $form->validationErrorsResponse(new MessageBag(['country' => ['此国家或分组已配置该目标。']]));
        }
    }
}
