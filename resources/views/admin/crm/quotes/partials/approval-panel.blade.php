@php
    use App\Support\Crm\India;
    $variance = $quote->floorVariance();
    $email = $quote->pending_email ?? [];
@endphp
<div class="card" style="border:2px solid #e9d5ff">
    <div class="card-header">
        <h2 style="color:#6b21a8"><x-admin.icon name="lock-closed" /> Waiting for Central Admin approval</h2>
        <span class="small muted">{{ $quote->requester?->name ?? '—' }} · {{ $quote->approval_requested_at ? India::ist($quote->approval_requested_at) : '' }}</span>
    </div>
    <div class="card-body small space-y-3">
        <div>
            <strong><a class="link" href="{{ route('admin.crm.quotes.show', $quote) }}">{{ $quote->label() }}</a></strong>
            · <a class="link" href="{{ route('admin.crm.leads.show', $quote->lead) }}">{{ $quote->lead->reference }}</a>
            · {{ $quote->buyer_name }} · Grand total <strong>{{ India::money($quote->grand_total) }}</strong>
            <div class="mt-1">
                @if ($quote->is_non_standard_terms)<span class="badge badge-red">Non-standard T&Cs</span>@endif
                @if ($quote->is_below_floor_price)<span class="badge badge-red">Below floor price</span>@endif
                @if ($quote->has_zero_price)<span class="badge badge-yellow">₹0 / 100% discount</span>@endif
            </div>
        </div>

        @if ($variance)
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Item</th><th class="num">Qty</th><th class="num">Net unit</th><th class="num">Floor</th><th class="num">Variance</th><th class="num">Shortfall</th></tr></thead>
                    <tbody>
                        @foreach ($variance as $v)
                            <tr><td>{{ $v['name'] }}</td><td class="num">{{ $v['quantity'] }}</td><td class="num">{{ India::money($v['net']) }}</td>
                                <td class="num">{{ India::money($v['floor']) }}</td>
                                <td class="num text-red-600">{{ India::money($v['variance']) }}@if ($v['percent'] !== null) ({{ $v['percent'] }}%)@endif</td>
                                <td class="num">{{ India::money($v['total_shortfall']) }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if ($quote->is_non_standard_terms && $quote->terms_diff)
            <div class="grid-2">
                <div><div class="form-label">Standard T&Cs</div>
                    <div class="border rounded max-h-64 overflow-auto">@foreach (explode("\n", \App\Support\Crm\Terms::normalize($quote->terms_diff['original'])) as $line)<div class="diff-line">{{ $line }}</div>@endforeach</div></div>
                <div><div class="form-label">Proposed (changes highlighted)</div>
                    <div class="border rounded max-h-64 overflow-auto">@foreach ($quote->terms_diff['diff'] as $row)<div class="diff-line {{ $row['type'] === 'added' ? 'diff-added' : ($row['type'] === 'removed' ? 'diff-removed' : '') }}">{{ $row['text'] }}</div>@endforeach</div></div>
            </div>
        @endif

        @if ($email)
            <div class="muted">On approval this email is sent to <strong>{{ $email['to'] ?? '—' }}</strong>: “{{ $email['subject'] ?? '' }}”</div>
        @else
            <div class="muted">No email was composed; after approval the requester sends it.</div>
        @endif

        @can('quotes.approve')
            <form method="POST" action="{{ route('admin.crm.quotes.decide', $quote) }}" class="flex flex-wrap gap-2 items-start">@csrf
                <input type="text" name="approval_remarks" class="form-control grow" maxlength="1000" placeholder="Remarks (required to reject)" value="{{ old('approval_remarks') }}">
                <button name="decision" value="approve" class="btn btn-primary btn-sm"><x-admin.icon name="check" /> {{ $email ? 'Approve & send' : 'Approve' }}</button>
                <button name="decision" value="reject" class="btn btn-danger btn-sm"><x-admin.icon name="x-mark" /> Reject</button>
            </form>
            @error('approval_remarks')<p class="text-red-600">{{ $message }}</p>@enderror
            @error('quote')<p class="text-red-600">{{ $message }}</p>@enderror
        @endcan
    </div>
</div>
