<div class="card">
    <div class="card-body">
        <form method="get" action="{{ admin_url('redirect-reports') }}" class="form-inline mb-3">
            <label for="redirect-from" class="mr-2">开始日期</label>
            <input id="redirect-from" type="date" name="from" class="form-control mr-3" required value="{{ is_string($input['from']) ? $input['from'] : '' }}">
            <label for="redirect-to" class="mr-2">结束日期</label>
            <input id="redirect-to" type="date" name="to" class="form-control mr-3" required value="{{ is_string($input['to']) ? $input['to'] : '' }}">
            <label for="redirect-entry-host" class="mr-2">入口域名</label>
            <select id="redirect-entry-host" name="entry_hostname" class="form-control mr-3">
                <option value="">全部入口域名</option>
                @foreach ($entryHosts as $host)
                    <option value="{{ $host }}" @selected($input['entry_hostname'] === $host)>{{ $host }}</option>
                @endforeach
            </select>
            <button class="btn btn-primary" type="submit">查询</button>
        </form>

        @if ($error)
            <div class="alert alert-warning" role="alert">{{ $error }}</div>
        @else
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr><th scope="col">入口域名</th><th scope="col">访问量</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($displayHosts as $host)
                            <tr><th scope="row">{{ $host }}</th><td>{{ $entryTotals[$host] ?? 0 }}</td></tr>
                        @empty
                            <tr><td colspan="2">暂无入口域名。</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
