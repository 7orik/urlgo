<div class="card">
    <div class="card-body">
        @include('admin.visitor-ip-filters', ['page' => 'visitor-ip-profiles'])

        @if ($error)
            <div class="alert alert-warning" role="alert">{{ $error }}</div>
        @else
            @php
                $networkFlags = [
                    'is_place' => '公共场所',
                    'is_anonymous' => '匿名 IP',
                    'is_anycast' => '任播 IP',
                    'is_hosting' => '托管服务',
                    'is_mobile' => '移动网络',
                    'is_satellite' => '卫星网络',
                ];
                $anonymousFlags = [
                    'is_proxy' => '开放式 Web 代理',
                    'is_relay' => '匿名中继',
                    'is_tor' => 'Tor 出口节点',
                    'is_vpn' => 'VPN 出口节点',
                    'is_res_proxy' => '住宅代理',
                ];
            @endphp
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th scope="col">IP 地址</th>
                            <th scope="col">来源</th>
                            <th scope="col">国家</th>
                            <th scope="col">IP 主机名</th>
                            <th scope="col">最近跳转到</th>
                            <th scope="col">网络标记</th>
                            <th scope="col">匿名服务（anonymous）</th>
                            <th scope="col">查询时间</th>
                            <th scope="col">失效时间</th>
                            <th scope="col">详情</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($profiles as $profile)
                            @php
                                $anonymous = json_decode($profile->anonymous ?? 'null', true);
                                $anonymousExtra = is_array($anonymous) ? array_diff_key($anonymous, $anonymousFlags) : [];
                            @endphp
                            <tr>
                                <td><a href="{{ admin_url('redirect-visits').'?'.http_build_query(['ip' => $profile->ip]) }}">{{ $profile->ip }}</a></td>
                                <td>{{ $sources[$profile->source] ?? $profile->source }}</td>
                                <td>{{ $profile->country_code }}</td>
                                <td>{{ $profile->hostname ?? '—' }}</td>
                                <td class="text-break">{{ $profile->target_url ?? $profile->latest_destination ?? '—' }}</td>
                                <td>
                                    <ul class="list-unstyled mb-0">
                                        @foreach ($networkFlags as $flag => $label)
                                            <li class="text-nowrap">
                                                {{ $label }}（<code>{{ $flag }}</code>）
                                                {{ $profile->$flag === null ? '未返回' : ($profile->$flag ? '是' : '否') }}
                                            </li>
                                        @endforeach
                                    </ul>
                                </td>
                                <td>
                                    <ul class="list-unstyled mb-0">
                                        @foreach ($anonymousFlags as $flag => $label)
                                            @php($value = $anonymous[$flag] ?? null)
                                            <li class="text-nowrap">
                                                {{ $label }}（<code>{{ $flag }}</code>）
                                                {{ is_bool($value) ? ($value ? '是' : '否') : '未返回' }}
                                            </li>
                                        @endforeach
                                    </ul>
                                </td>
                                <td>{{ $profile->resolved_at }}</td>
                                <td>{{ $profile->expires_at }}</td>
                                <td>
                                    <details>
                                        <summary>查看详情</summary>
                                        <dl class="mt-2">
                                            @if ($anonymousExtra)
                                                <dt>匿名服务补充信息</dt>
                                                <dd><pre class="mb-1 text-wrap">{{ json_encode($anonymousExtra, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre></dd>
                                            @endif
                                            @foreach (['geo', 'asn', 'mobile', 'place'] as $field)
                                                <dt>{{ $field }}</dt>
                                                <dd>
                                                    @if ($profile->$field === null)
                                                        未返回
                                                    @else
                                                        <pre class="mb-1 text-wrap">{{ json_encode(json_decode($profile->$field), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                                                    @endif
                                                </dd>
                                            @endforeach
                                        </dl>
                                    </details>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="10">没有匹配的识别记录。</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $profiles->links('pagination::bootstrap-4') }}
        @endif
    </div>
</div>
