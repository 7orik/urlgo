<form method="get" action="{{ admin_url($page) }}" class="form-inline mb-3">
    <label for="profile-ip" class="mr-2">IP 地址</label>
    <input id="profile-ip" name="ip" class="form-control mr-3" value="{{ is_string($input['ip'] ?? null) ? $input['ip'] : '' }}">
    <label for="profile-source" class="mr-2">来源</label>
    <select id="profile-source" name="source" class="form-control mr-3">
        <option value="">全部来源</option>
        @foreach ($sources as $value => $label)
            <option value="{{ $value }}" @selected(($input['source'] ?? null) === $value)>{{ $label }}</option>
        @endforeach
    </select>
    <label for="profile-country" class="mr-2">国家代码</label>
    <input id="profile-country" name="country" class="form-control mr-3" maxlength="2" value="{{ is_string($input['country'] ?? null) ? $input['country'] : '' }}">
    <button class="btn btn-primary" type="submit">查询</button>
</form>
