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
    $anonymous = $profile->anonymous ?? [];
    $anonymousExtra = is_array($anonymous) ? array_diff_key($anonymous, $anonymousFlags) : [];
@endphp
<div class="row p-2">
    <section class="col-md-4">
        <h6>网络标记</h6>
        <ul class="list-unstyled">
            @foreach ($networkFlags as $flag => $label)
                <li>{{ $label }}（<code>{{ $flag }}</code>）{{ $profile->$flag === null ? '未返回' : ($profile->$flag ? '是' : '否') }}</li>
            @endforeach
        </ul>
    </section>
    <section class="col-md-4">
        <h6>匿名服务（anonymous）</h6>
        <ul class="list-unstyled">
            @foreach ($anonymousFlags as $flag => $label)
                @php($value = $anonymous[$flag] ?? null)
                <li>{{ $label }}（<code>{{ $flag }}</code>）{{ is_bool($value) ? ($value ? '是' : '否') : '未返回' }}</li>
            @endforeach
        </ul>
        @if ($anonymousExtra)
            <pre class="text-wrap">{{ json_encode($anonymousExtra, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
        @endif
    </section>
    <section class="col-md-4">
        <h6>识别详情</h6>
        <dl>
            @foreach (['geo', 'asn', 'mobile', 'place'] as $field)
                <dt>{{ $field }}</dt>
                <dd>
                    @if ($profile->$field === null)
                        未返回
                    @else
                        <pre class="mb-1 text-wrap">{{ json_encode($profile->$field, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                    @endif
                </dd>
            @endforeach
        </dl>
    </section>
</div>
