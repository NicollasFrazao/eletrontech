<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ __('admin.activity.plural_label') }}</title>
    @include('exports.report-style')
</head>
<body>
    @include('exports.report-header', ['title' => __('admin.activity.plural_label')])
    @if ($rows->isEmpty())
        <p>{{ __('admin.reports.empty') }}</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>{{ __('admin.activity.columns.occurred_at') }}</th>
                    <th>{{ __('admin.activity.columns.person') }}</th>
                    <th>{{ __('accounts.fields.email') }}</th>
                    <th>{{ __('admin.activity.columns.type') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $activity)
                    <tr>
                        <td>{{ $activity->occurred_at->format('Y-m-d H:i') }}</td>
                        <td>{{ $activity->account?->name }}</td>
                        <td>{{ $activity->account?->email }}</td>
                        <td>{{ __("accounts.activity.{$activity->type}") }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</body>
</html>
