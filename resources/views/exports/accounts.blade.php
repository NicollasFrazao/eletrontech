<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ __('admin.accounts.plural_label') }}</title>
    @include('exports.report-style')
</head>
<body>
    @include('exports.report-header', ['title' => __('admin.accounts.plural_label')])
    @if ($rows->isEmpty())
        <p>{{ __('admin.reports.empty') }}</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>{{ __('admin.accounts.columns.id') }}</th>
                    <th>{{ __('accounts.fields.name') }}</th>
                    <th>{{ __('accounts.fields.email') }}</th>
                    <th>{{ __('admin.accounts.columns.role') }}</th>
                    <th>{{ __('admin.accounts.columns.status') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $account)
                    <tr>
                        <td>{{ $account->id }}</td>
                        <td>{{ $account->name }}</td>
                        <td>{{ $account->email }}</td>
                        <td>{{ __("admin.roles.{$account->role}") }}</td>
                        <td>{{ __('admin.statuses.'.\App\Infrastructure\Filament\Accounts\AccountSearch::status($account)) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</body>
</html>
