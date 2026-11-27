<div class="card">
    <div class="card-body">
        @include('admin.visitor-ip-filters', ['page' => 'redirect-visits'])

        @if ($error)
            <div class="alert alert-warning" role="alert">{{ $error }}</div>
        @else
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th scope="col">IP 地址</th>
                            <th scope="col">入口域名</th>
                            <th scope="col">跳转目标域名</th>
                            <th scope="col">渠道</th>
                            <th scope="col">跳转时间</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($visits as $visit)
                            <tr>
                                <td>{{ $visit->ip ?? '—' }}</td>
                                <td>{{ $visit->entry_hostname ?? '—' }}</td>
                                <td>{{ $visit->hostname }}</td>
                                <td>{{ ['original' => '原域名', 'split' => '分流域名'][$visit->channel] ?? '—' }}</td>
                                <td>{{ $visit->redirected_at }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5">没有匹配的跳转记录。</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $visits->links('pagination::bootstrap-4') }}
        @endif
    </div>
</div>
