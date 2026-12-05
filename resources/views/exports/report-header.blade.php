<h1>{{ $title }}</h1>
<p class="meta">
    {{ __('admin.reports.exported_at', ['date' => $exportedAt->format('Y-m-d H:i')]) }}
    · {{ trans_choice('admin.reports.rows', $total, ['count' => $total]) }}
    @if ($total > $limit)
        · {{ __('admin.reports.truncated', ['limit' => $limit]) }}
    @endif
</p>
