<?php

namespace App\Admin\Controllers;

use App\Models\RedirectRule;
use App\Models\RedirectTarget;
use Dcat\Admin\Form;
use Dcat\Admin\Grid;
use Dcat\Admin\Http\Controllers\AdminController;
use Dcat\Admin\Layout\Content;
use Illuminate\Support\Facades\Validator;

class RedirectTargetController extends AdminController
{
    protected $title = '跳转目标';

    public function index(Content $content)
    {
        return $content->header($this->title)->body($this->grid());
    }

    protected function grid()
    {
        return Grid::make(new RedirectTarget(), function (Grid $grid) {
            $grid->column('name', '名称');
            $grid->column('url', '目标 URL');
            $grid->column('hostname', '域名');
            $grid->column('enabled', '状态')->using([0 => '停用', 1 => '启用']);
            $grid->disableViewButton();
            $grid->disableBatchDelete();

            $grid->filter(function (Grid\Filter $filter) {
                $filter->like('hostname', '域名');
                $filter->equal('enabled', '状态')->select([0 => '停用', 1 => '启用']);
            });
        });
    }

    protected function form()
    {
        return Form::make(new RedirectTarget(), function (Form $form) {
            $form->text('name', '名称');
            $form->text('url', '目标 URL')->placeholder('https://example.com/path');
            $form->hidden('hostname');
            $form->switch('enabled', '启用')->default(1);
            $form->disableViewCheck();

            $form->saving(function (Form $form) {
                $validator = Validator::make($form->input(), [
                    'name' => 'required|string|max:255',
                    'url' => ['bail', 'required', 'string', 'max:4096', function ($attribute, $value, $fail) {
                        if (RedirectTarget::destinationHost($value, request()->getHost()) === null) {
                            $fail('请输入有效的 HTTP 或 HTTPS URL，目标域名须与入口域名不同。');
                        }
                    }],
                    'enabled' => 'nullable|boolean',
                ]);
                if ($validator->fails()) {
                    return $form->validationErrorsResponse($validator->errors());
                }

                $form->input('hostname', RedirectTarget::destinationHost($form->input('url'), request()->getHost()));
                $form->input('enabled', (int) $form->input('enabled'));
            });

            $form->deleting(function (Form $form) {
                if (RedirectRule::whereIn('target_id', explode(',', $form->getKey()))->exists()) {
                    return $form->response()->error('请先移除引用此目标的分流规则。');
                }
            });
        });
    }
}
