{{-- Living style guide. Visit /design while logged in (local only). Copy markup from here — never invent new styles. --}}
@php
    $rows = [
        ['VM-002', 'Bashundhara City', \App\Enums\OperationalStatus::Offline, 2, 20, 8],
        ['VM-007', 'Gulshan Metro Station', \App\Enums\OperationalStatus::NeedsRestocking, 5, 20, 8],
        ['VM-011', 'Dhanmondi Mall', \App\Enums\OperationalStatus::Normal, 17, 20, 8],
        ['VM-014', 'Uttara University Gate', \App\Enums\OperationalStatus::OutOfStock, 0, 12, 4],
    ];
    $swatches = [
        'canvas' => 'bg-canvas', 'surface' => 'bg-surface', 'surface-2' => 'bg-surface-2', 'line' => 'bg-line', 'brand' => 'bg-brand', 'head' => 'bg-head',
        'ok' => 'bg-ok', 'warn' => 'bg-warn', 'bad' => 'bg-bad', 'info' => 'bg-info', 'iris' => 'bg-iris', 'orchid' => 'bg-orchid', 'idle' => 'bg-idle',
    ];
@endphp
<x-app-layout title="Design system" :crumbs="['Design system']">
    <x-ui.page-header eyebrow="Team reference" title="Design system" subtitle="Everything a feature page needs. Copy the markup, keep the tokens, and pages will look like one product.">
        <x-ui.button variant="secondary" icon="external" href="https://fonts.bunny.net/family/archivo" target="_blank">Archivo</x-ui.button>
    </x-ui.page-header>

    <div class="space-y-10">

        {{-- Colour -------------------------------------------------------- --}}
        <section>
            <h2 class="vnd-eyebrow mb-3">Colour tokens</h2>
            <div class="grid grid-cols-3 gap-3 sm:grid-cols-5 lg:grid-cols-7">
                @foreach ($swatches as $name => $class)
                    <div class="rounded-xl border border-line bg-surface p-2">
                        <div class="h-14 rounded-lg border border-white/5 {{ $class }}"></div>
                        <p class="mt-2 truncate text-[11px] font-bold">{{ $name }}</p>
                    </div>
                @endforeach
            </div>
            <p class="mt-3 text-xs text-muted">The accent (<code class="text-brand">brand</code>) is for actions, the active nav item and the key number. Status colours (<code>ok / warn / bad / info</code>) are separate and only describe state.</p>
        </section>

        {{-- Type ---------------------------------------------------------- --}}
        <x-ui.card title="Typography" subtitle="Archivo (display, italic, uppercase) for headings and labels. Figtree for everything you read.">
            <div class="space-y-4">
                <p class="vnd-heading text-6xl leading-none">Display 60</p>
                <p class="vnd-heading text-3xl">Page title 30</p>
                <p class="vnd-heading text-lg">Card title 18</p>
                <p class="vnd-eyebrow">Eyebrow label</p>
                <p class="max-w-prose text-sm text-muted">Body text in Figtree. Keep paragraphs near 65 characters wide, use <span class="font-semibold text-fg">semibold</span> for emphasis, and use <span class="vnd-num font-semibold text-fg">tabular numbers 1,234.50</span> wherever digits line up.</p>
            </div>
        </x-ui.card>

        {{-- Buttons & badges ----------------------------------------------- --}}
        <div class="grid gap-6 lg:grid-cols-2">
            <x-ui.card title="Buttons">
                <div class="flex flex-wrap items-center gap-3">
                    <x-ui.button icon="plus">Primary</x-ui.button>
                    <x-ui.button variant="secondary">Secondary</x-ui.button>
                    <x-ui.button variant="outline" icon="navigate">Navigate</x-ui.button>
                    <x-ui.button variant="ghost">Ghost</x-ui.button>
                    <x-ui.button variant="danger" icon="trash">Delete</x-ui.button>
                    <x-ui.button size="sm">Small</x-ui.button>
                    <x-ui.button size="lg" iconRight="chevron-right">Large</x-ui.button>
                    <x-ui.button disabled>Disabled</x-ui.button>
                </div>
            </x-ui.card>

            <x-ui.card title="Status badges" subtitle="Pass any App\Enums enum to the status prop and the label and colour come for free.">
                <div class="flex flex-wrap gap-2">
                    @foreach ([\App\Enums\MachineLifecycle::class, \App\Enums\OperationalStatus::class, \App\Enums\ApplicationStatus::class, \App\Enums\FaultStatus::class] as $enum)
                        @foreach ($enum::cases() as $case)
                            <x-ui.badge :status="$case" dot />
                        @endforeach
                    @endforeach
                </div>
            </x-ui.card>
        </div>

        {{-- Stat tiles ----------------------------------------------------- --}}
        <section>
            <h2 class="vnd-eyebrow mb-3">Stat tiles</h2>
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <x-ui.stat-tile label="Machines online" value="27" hint="of 30 machines" icon="machine" tone="ok" />
                <x-ui.stat-tile label="Needs restocking" value="6" hint="3 high priority" icon="alert" tone="warn" />
                <x-ui.stat-tile label="Sales today" value="৳18,450" delta="+12%" hint="vs. yesterday" icon="trending" />
                <x-ui.stat-tile label="Open faults" value="4" hint="1 escalated" icon="wrench" tone="bad" />
            </div>
        </section>

        {{-- Table ----------------------------------------------------------- --}}
        <section>
            <h2 class="vnd-eyebrow mb-3">Filter bar, table, pagination</h2>
            <x-ui.filter-bar>
                <x-ui.input name="q" icon="search" placeholder="Search machines…" :value="request('q')" />
                <x-ui.select name="status" placeholder="Any status" :options="\App\Enums\OperationalStatus::options()" :selected="request('status')" />
            </x-ui.filter-bar>

            <x-ui.table>
                <x-slot:head>
                    <tr><th>Machine</th><th>Status</th><th class="text-right">Stock</th><th>Level</th><th></th></tr>
                </x-slot:head>
                @foreach ($rows as [$code, $name, $status, $qty, $cap, $low])
                    <tr>
                        <td data-label="Machine">
                            <p class="font-bold">{{ $name }}</p>
                            <p class="font-mono text-xs text-muted">{{ $code }}</p>
                        </td>
                        <td data-label="Status"><x-ui.badge :status="$status" dot /></td>
                        <td data-label="Stock" class="vnd-num text-right">{{ $qty }} / {{ $cap }}</td>
                        <td data-label="Level" class="w-40"><x-ui.progress :value="$qty" :max="$cap" :low="$low" class="min-w-24" /></td>
                        <td class="text-right">
                            <x-ui.button size="sm" variant="secondary" icon="eye">View</x-ui.button>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>

            <div class="mt-5">
                <x-ui.empty-state icon="machine" title="No machines match" message="Try a different status or clear the search.">
                    <x-ui.button variant="secondary" icon="refresh">Reset filters</x-ui.button>
                </x-ui.empty-state>
            </div>
        </section>

        {{-- Forms ------------------------------------------------------------ --}}
        <div class="grid gap-6 lg:grid-cols-2">
            <x-ui.card title="Form controls">
                <form class="space-y-5" onsubmit="return false">
                    <x-ui.field label="Machine name" name="demo_name" hint="Shown on the public map." required>
                        <x-ui.input name="demo_name" icon="machine" placeholder="e.g. Gulshan Metro Station" />
                    </x-ui.field>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-ui.field label="Status" name="demo_status">
                            <x-ui.select name="demo_status" :options="\App\Enums\MachineLifecycle::options()" selected="active" />
                        </x-ui.field>
                        <x-ui.field label="Threshold" name="demo_threshold">
                            <x-ui.input name="demo_threshold" type="number" value="3" />
                        </x-ui.field>
                    </div>
                    <x-ui.field label="Note" name="demo_note">
                        <x-ui.textarea name="demo_note" rows="3" placeholder="Anything the Relay Agent should know…"></x-ui.textarea>
                    </x-ui.field>
                    <label class="inline-flex items-center gap-2.5 text-sm text-muted"><input type="checkbox" class="rounded" checked> Notify me by email</label>
                    <div><x-ui.button type="submit" icon="check">Save machine</x-ui.button></div>
                </form>
            </x-ui.card>

            <div class="space-y-6">
                <x-ui.card title="Alerts">
                    <div class="space-y-3">
                        <x-ui.alert type="info">VM-007 reported low stock 12 minutes ago.</x-ui.alert>
                        <x-ui.alert type="success">Payment received. Receipt RCT-20261212-0042 issued.</x-ui.alert>
                        <x-ui.alert type="warning">Authority for VM-011 expires in 7 days.</x-ui.alert>
                        <x-ui.alert type="error">Machine VM-014 has been offline for 31 hours.</x-ui.alert>
                    </div>
                </x-ui.card>

                <x-ui.card title="Modal and confirm">
                    <div class="flex flex-wrap gap-3">
                        <x-ui.button variant="secondary" x-on:click.prevent="$dispatch('open-modal', 'demo-modal')">Open modal</x-ui.button>
                        <x-ui.button variant="danger" icon="trash" x-on:click.prevent="$dispatch('open-modal', 'demo-confirm')">Delete (confirm)</x-ui.button>
                    </div>
                </x-ui.card>
            </div>
        </div>

        <x-ui.stub-banner feature="M2-2 Machine status" owner="Member 2" role="Admin, VendPartner" url="/admin/status" note="Every unbuilt feature page shows this banner. The feature owner removes it when the page is real." />
    </div>

    <x-ui.modal name="demo-modal" title="Edit slot A3">
        <div class="space-y-4">
            <x-ui.field label="Capacity" name="m_cap"><x-ui.input name="m_cap" type="number" value="12" /></x-ui.field>
            <x-ui.button class="w-full" x-on:click.prevent="$dispatch('close-modal', 'demo-modal')">Save</x-ui.button>
        </div>
    </x-ui.modal>
    <x-ui.confirm-dialog name="demo-confirm" action="#" method="DELETE" title="Delete this product?" message="Slots using it will be left empty. This cannot be undone." confirm="Delete" />
</x-app-layout>
