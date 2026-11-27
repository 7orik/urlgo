<div class="card">
    <div class="card-body">
        @if (session('redirect_settings_saved'))
            <div class="alert alert-success" role="status">系统设置已保存。</div>
        @endif
        @if (!$configured)
            <p>首次保存后，跳转将按以下设置执行。</p>
        @endif
        <p>启用的来源都须识别为巴西（BR）。启用 IPinfo Max 时还须通过风控。查询失败或全部关闭时，访客走原域名。</p>
        <form method="post" action="{{ admin_url('system-settings') }}" data-pjax="0">
            @csrf
            <fieldset class="form-group">
                <legend class="col-form-label">启用来源</legend>
                {!! $sourceCheckboxes !!}
            </fieldset>
            @foreach (['lite' => 'IPinfo Lite', 'max' => 'IPinfo Max'] as $source => $name)
                <div class="form-group">
                    <label for="{{ $source }}_token">{{ $name }} Key</label>
                    <input class="form-control @error($source.'_token') is-invalid @enderror" type="password"
                        id="{{ $source }}_token" name="{{ $source }}_token" autocomplete="new-password" maxlength="512"
                        placeholder="{{ $keyPresent[$source] ? '已配置，留空保留当前 Key' : '未配置' }}">
                    @error($source.'_token')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            @endforeach
            <button class="btn btn-primary" type="submit">保存</button>
        </form>
    </div>
</div>
