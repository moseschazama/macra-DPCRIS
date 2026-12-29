@php
    $navUser = auth()->user();
    $mobile = $mobile ?? false;

    $items = [];
    if ($navUser->isMacra()) {
        $items = [
            ['macra.dashboard', 'Dashboard', 'dashboard.view'],
            ['macra.parcels.index', 'Parcels', 'parcels.view'],
            ['macra.alerts.index', 'Alerts', 'alerts.view'],
            ['macra.traces.index', 'Traces', 'traces.manage'],
            ['macra.operators.index', 'Operators', 'licensing.view'],
            ['macra.licences.index', 'Licences', 'licensing.view'],
            ['macra.tariffs.index', 'Tariffs', 'tariffs.view'],
            ['macra.standards.index', 'Standards', 'standards.view'],
            ['macra.complaints.index', 'Complaints', 'complaints.view'],
            ['macra.revenue.index', 'Fees & revenue', 'fees.view'],
            ['macra.reports.index', 'Reports', 'reports.view'],
            ['macra.intelligence', 'Intelligence', 'reports.view'],
            ['macra.audit.index', 'Audit trail', 'audit.view'],
            ['macra.users.index', 'Users', 'users.view'],
            ['macra.settings.index', 'Settings', 'settings.manage'],
        ];
    } elseif ($navUser->hasRole('consumer')) {
        $items = [
            ['customer.dashboard', 'My parcels', ''],
            ['customer.messages', 'Messages', ''],
            ['customer.profile', 'Profile & privacy', ''],
            ['customer.addresses', 'Addresses', ''],
            ['portal.complaints', 'Complaints', ''],
            ['portal.track', 'Track parcel', ''],
        ];
    } elseif ($navUser->hasRole('merchant')) {
        $items = [
            ['merchant.dashboard', 'Shipments', ''],
            ['merchant.shipments.create', 'Create shipment', ''],
        ];
    } elseif ($navUser->operator_id !== null) {
        $items = [
            ['operator.dashboard', 'Dashboard', 'dashboard.view'],
            ['operator.parcels.index', 'Parcels', 'parcels.view'],
            ['operator.alerts.index', 'Alerts', 'alerts.view'],
            ['operator.traces.index', 'Traces', 'traces.respond'],
            ['operator.complaints.index', 'Complaints', 'complaints.view'],
            ['operator.tariffs.index', 'Tariffs', 'tariffs.view'],
            ['operator.standards.index', 'Standards', 'standards.view'],
            ['operator.licence.index', 'Licence', 'licensing.view'],
            ['operator.imports.index', 'CSV imports', 'imports.manage'],
            ['operator.api-clients.index', 'API clients', 'api-clients.manage'],
            ['operator.devices.index', 'Devices', 'devices.manage'],
            ['operator.network.index', 'Branches & agents', 'users.manage'],
            ['operator.users.index', 'Users', 'users.view'],
            ['operator.reports.index', 'Reports', 'reports.view'],
        ];
    }

    $items = array_values(array_filter($items, fn ($item) => $item[2] === '' || $navUser->hasPermission($item[2])));
    $isActive = fn (string $name): bool => request()->routeIs($name) || request()->routeIs(str_replace('.index', '.*', $name));
@endphp

@if ($mobile)
    <nav class="flex gap-2 overflow-x-auto border-b border-slate-200 bg-white px-4 py-2 text-xs font-medium text-slate-600 lg:hidden">
        @foreach ($items as [$routeName, $label])
            <a href="{{ route($routeName) }}"
               class="whitespace-nowrap rounded-full px-3 py-1.5 {{ $isActive($routeName) ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">{{ $label }}</a>
        @endforeach
    </nav>
@else
    <a href="{{ route('home') }}" class="flex items-center gap-2 px-5 py-5 text-white">
        <span class="grid h-9 w-9 place-items-center rounded-lg bg-indigo-500 text-sm font-bold">DP</span>
        <span class="leading-tight">DPCRIS
            <span class="block text-[10px] font-semibold uppercase tracking-widest text-slate-400">MACRA · Malawi</span>
        </span>
    </a>
    <div class="px-5 pb-4">
        <p class="rounded-lg bg-slate-800/70 px-3 py-2 text-[11px] leading-relaxed text-slate-300">
            <span class="block font-semibold text-white">{{ $navUser->primaryRole()?->label() ?? 'User' }}</span>
            {{ $navUser->operator?->name ?? 'Malawi Communications Regulatory Authority' }}
        </p>
    </div>
    <nav class="flex-1 space-y-1 overflow-y-auto px-3 pb-4 text-sm">
        @foreach ($items as [$routeName, $label])
            <a href="{{ route($routeName) }}"
               class="flex items-center rounded-lg px-3 py-2 font-medium {{ $isActive($routeName) ? 'bg-indigo-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">{{ $label }}</a>
        @endforeach
    </nav>
    <div class="border-t border-slate-800 px-5 py-4 text-xs text-slate-400">
        <a href="{{ route('home') }}" class="hover:text-white">Public portal</a>
        <span class="mx-1">·</span>
        <a href="{{ route('portal.api_docs') }}" class="hover:text-white">API docs</a>
    </div>
@endif
