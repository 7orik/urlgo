<div class="card">
    <div class="card-body">
        <div class="d-flex justify-content-between mb-3">
            <h5 class="mb-0">近 7 天访问统计</h5>
            <a href="{{ admin_url('redirect-reports') }}">查看各入口域名访问量</a>
        </div>
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr><th scope="col">时段（UTC+8）</th><th scope="col">全站入口访问量</th><th scope="col">域名跳转次数</th></tr>
                </thead>
                <tbody>
                    @foreach ($rows as $date => [$visits, $redirects])
                        <tr><th scope="row">{{ $date }}</th><td>{{ $visits }}</td><td>{{ $redirects }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
