<div class="card">
    <div class="card-body">
        <form method="get" action="{{ admin_url('redirect-reports') }}" class="form-inline mb-3">
            <label for="redirect-from" class="mr-2">开始日期</label>
            <input id="redirect-from" type="date" name="from" class="form-control mr-3" required value="{{ is_string($input['from']) ? $input['from'] : '' }}">
            <label for="redirect-to" class="mr-2">结束日期</label>
            <input id="redirect-to" type="date" name="to" class="form-control mr-3" required value="{{ is_string($input['to']) ? $input['to'] : '' }}">
            <label for="redirect-period" class="mr-2">粒度</label>
            <select id="redirect-period" name="period" class="form-control mr-3">
                @foreach (['hour' => '小时', 'day' => '日', 'month' => '月'] as $value => $label)
                    <option value="{{ $value }}" @selected($input['period'] === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <label for="redirect-entry-host" class="mr-2">入口域名</label>
            <select id="redirect-entry-host" name="entry_hostname" class="form-control mr-3">
                <option value="">全部入口域名</option>
                @foreach ($entryHosts as $host)
                    <option value="{{ $host }}" @selected($input['entry_hostname'] === $host)>{{ $host }}</option>
                @endforeach
            </select>
            <label for="redirect-host" class="mr-2">目标域名</label>
            <select id="redirect-host" name="hostname" class="form-control mr-3">
                <option value="">全部域名</option>
                @foreach ($hosts as $host)
                    <option value="{{ $host }}" @selected($input['hostname'] === $host)>{{ $host }}</option>
                @endforeach
            </select>
            <button class="btn btn-primary" type="submit">查询</button>
        </form>

        @if ($error)
            <div class="alert alert-warning" role="alert">{{ $error }}</div>
        @else
            @if (!$input['entry_hostname'] && $entryHosts->isNotEmpty())
                <h5>各入口域名访问量</h5>
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr><th scope="col">入口域名</th><th scope="col">访问量</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($entryHosts as $host)
                                <tr><th scope="row">{{ $host }}</th><td>{{ $entryTotals[$host] ?? 0 }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr><th scope="col">时段（UTC+8）</th><th scope="col">{{ $input['entry_hostname'] ? '入口域名访问量' : '全站入口访问量' }}</th><th scope="col">域名跳转次数</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $bucket => [$visits, $redirects])
                            <tr><th scope="row">{{ $bucket }}</th><td>{{ $visits }}</td><td>{{ $redirects }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
