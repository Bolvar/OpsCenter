@extends('layouts.app')

@section('title', 'Incident #' . $incident->id . ' - OpsCenter')
@section('heading', 'Incident #' . $incident->id)
@section('subheading', $incident->project->name . ' · ' . $incident->environment)

@section('content')
    <div class="mb-4">
        <a href="{{ route('incidents.index') }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Back to incidents</a>
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        <section class="space-y-6 xl:col-span-2">
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <div class="mb-4 flex flex-wrap items-center gap-2">
                    <x-severity-badge :severity="$incident->severity" />
                    <x-status-badge :status="$incident->status" />
                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700">{{ $incident->type->label() }}</span>
                    @if ($incident->status->isAutomationActive())
                        <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-medium text-amber-800">Automation in progress</span>
                    @endif
                </div>

                <h2 class="text-lg font-semibold">{{ $incident->message }}</h2>

                <dl class="mt-4 grid gap-4 sm:grid-cols-2 text-sm">
                    <div><dt class="text-slate-500">Module</dt><dd>{{ $incident->module ?: '—' }}</dd></div>
                    <div><dt class="text-slate-500">Operation</dt><dd>{{ $incident->operation ?: '—' }}</dd></div>
                    <div><dt class="text-slate-500">Exception</dt><dd>{{ $incident->exception_class ?: '—' }}</dd></div>
                    <div><dt class="text-slate-500">Location</dt><dd>{{ $incident->file ? $incident->file . ':' . $incident->line : '—' }}</dd></div>
                    <div><dt class="text-slate-500">Occurrences</dt><dd>{{ $incident->occurrences_count }}</dd></div>
                    <div><dt class="text-slate-500">Last analyzed</dt><dd>{{ $incident->last_analyzed_at?->format('Y-m-d H:i:s') ?: '—' }}</dd></div>
                    <div><dt class="text-slate-500">Autofix branch</dt><dd>{{ $incident->autofix_branch ?: '—' }}</dd></div>
                    <div><dt class="text-slate-500">Autofix commit</dt><dd><code class="text-xs">{{ $incident->autofix_commit_hash ?: '—' }}</code></dd></div>
                </dl>

                @if ($incident->autofix_push_result)
                    <p class="mt-4 text-sm text-slate-600"><span class="font-medium">Push result:</span> {{ $incident->autofix_push_result }}</p>
                @endif
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                    <h3 class="text-lg font-semibold">AI Analysis</h3>
                    @if ($latestAnalysis)
                        <div class="text-xs text-slate-500">
                            @if ($latestAnalysis->model_used)
                                <span>{{ $latestAnalysis->model_used }}</span>
                                <span class="mx-1">·</span>
                            @endif
                            <span>{{ $latestAnalysis->created_at->format('Y-m-d H:i:s') }}</span>
                        </div>
                    @endif
                </div>

                @if ($latestAnalysis)
                    <div class="rounded-lg border border-slate-100 bg-slate-50 p-4">
                        <h4 class="text-sm font-semibold text-slate-800">OpenAI Reasoning</h4>
                        @if (filled($latestAnalysis->technical_explanation))
                            <div class="mt-2 whitespace-pre-wrap text-sm leading-relaxed text-slate-700">{{ $latestAnalysis->technical_explanation }}</div>
                        @else
                            <p class="mt-2 text-sm text-slate-500">No reasoning was returned for this analysis.</p>
                        @endif
                    </div>

                    <dl class="mt-4 space-y-4 text-sm">
                        <div>
                            <dt class="font-medium text-slate-700">Probable cause</dt>
                            <dd class="mt-1 whitespace-pre-wrap text-slate-600">{{ $latestAnalysis->probable_cause ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt class="font-medium text-slate-700">Proposed solution</dt>
                            <dd class="mt-1 whitespace-pre-wrap text-slate-600">{{ $latestAnalysis->proposed_solution ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt class="font-medium text-slate-700">Risk</dt>
                            <dd class="mt-1"><span class="rounded bg-slate-100 px-2 py-0.5 text-xs uppercase">{{ $latestAnalysis->risk ?: '—' }}</span></dd>
                        </div>
                        <div>
                            <dt class="font-medium text-slate-700">Recommended tests</dt>
                            <dd class="mt-1 whitespace-pre-wrap text-slate-600">{{ $latestAnalysis->recommended_tests ?: '—' }}</dd>
                        </div>
                        @if ($latestAnalysis->error_message)
                            <div>
                                <dt class="font-medium text-red-700">Analysis error</dt>
                                <dd class="mt-1 text-red-600">{{ $latestAnalysis->error_message }}</dd>
                            </div>
                        @endif
                    </dl>

                    @if ($latestAnalysis->code_context)
                        <div class="mt-4">
                            <h4 class="mb-2 text-sm font-medium text-slate-700">Code context used</h4>
                            <pre class="overflow-x-auto rounded-lg bg-slate-950 p-4 text-xs text-emerald-200">{{ $latestAnalysis->code_context }}</pre>
                        </div>
                    @endif

                    @if ($latestAnalysis->patch)
                        <div class="mt-4">
                            <h4 class="mb-2 text-sm font-medium text-slate-700">Generated patch</h4>
                            <pre class="overflow-x-auto rounded-lg bg-slate-50 p-4 text-xs">{{ $latestAnalysis->patch }}</pre>
                        </div>
                    @endif
                @else
                    <p class="text-sm text-slate-500">
                        @if ($incident->last_analyzed_at)
                            No analysis results are available yet. Use <span class="font-medium">Retry AI Analysis</span> to run it again.
                        @else
                            No AI analysis has been run for this incident yet. Analysis is queued automatically when automation is enabled.
                        @endif
                    </p>
                @endif
            </div>

            @if ($latestOccurrence)
                <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h3 class="text-lg font-semibold">Latest Occurrence</h3>
                    <dl class="mt-4 grid gap-4 sm:grid-cols-2 text-sm">
                        <div><dt class="text-slate-500">Occurred at</dt><dd>{{ $latestOccurrence->occurred_at->format('Y-m-d H:i:s T') }}</dd></div>
                        <div><dt class="text-slate-500">Request ID</dt><dd>{{ $latestOccurrence->request_id ?: '—' }}</dd></div>
                        <div><dt class="text-slate-500">Correlation ID</dt><dd>{{ $latestOccurrence->correlation_id ?: '—' }}</dd></div>
                        <div><dt class="text-slate-500">Commit</dt><dd>{{ $latestOccurrence->commit_hash ?: '—' }}</dd></div>
                    </dl>

                    @if ($latestOccurrence->stack_trace)
                        <div class="mt-4">
                            <h4 class="mb-2 text-sm font-medium text-slate-700">Stack Trace</h4>
                            <pre class="overflow-x-auto rounded-lg bg-slate-950 p-4 text-xs text-emerald-200">{{ $latestOccurrence->stack_trace }}</pre>
                        </div>
                    @endif

                    @if ($latestOccurrence->context)
                        <div class="mt-4">
                            <h4 class="mb-2 text-sm font-medium text-slate-700">Sanitized Context</h4>
                            <pre class="overflow-x-auto rounded-lg bg-slate-50 p-4 text-xs">{{ json_encode($latestOccurrence->context, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                        </div>
                    @endif
                </div>
            @endif

            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <h3 class="mb-4 text-lg font-semibold">Automation Log</h3>
                <div class="space-y-3">
                    @forelse ($incident->automationLogs as $log)
                        <div class="rounded-lg border border-slate-100 px-3 py-3 text-sm">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-medium">{{ $log->action->label() }}</span>
                                <span class="text-xs uppercase text-slate-500">{{ $log->status->value }}</span>
                            </div>
                            @if ($log->message)
                                <p class="mt-1 text-slate-600">{{ $log->message }}</p>
                            @endif
                            <p class="mt-1 text-xs text-slate-400">{{ $log->created_at->format('Y-m-d H:i:s') }}</p>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">No automation activity yet.</p>
                    @endforelse
                </div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <h3 class="mb-4 text-lg font-semibold">Occurrence History</h3>
                <div class="space-y-3">
                    @foreach ($incident->occurrences as $occurrence)
                        <div class="rounded-lg border border-slate-100 px-3 py-3 text-sm">
                            <div class="flex items-center justify-between">
                                <span class="font-medium">#{{ $occurrence->id }}</span>
                                <span class="text-slate-500">{{ $occurrence->occurred_at->format('Y-m-d H:i:s') }}</span>
                            </div>
                            <p class="mt-1 text-slate-600">Request: {{ $occurrence->request_id ?: '—' }} · Correlation: {{ $occurrence->correlation_id ?: '—' }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <aside class="space-y-6">
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <h3 class="mb-2 text-lg font-semibold">Automatic Flow</h3>
                <p class="mb-4 text-sm text-slate-600">Analysis and autofix run automatically when incidents arrive. Human review happens in GitLab via merge request.</p>
                <ol class="list-inside list-decimal space-y-1 text-sm text-slate-600">
                    <li>Incident received via API</li>
                    <li>AI analysis queued automatically</li>
                    <li>Code context extracted from repository</li>
                    <li>Patch generated and validated</li>
                    <li>Autofix branch updated on GitLab</li>
                </ol>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <h3 class="mb-4 text-lg font-semibold">Recovery Actions</h3>
                <div class="space-y-3">
                    <form method="POST" action="{{ route('incidents.retry-analysis', $incident) }}">
                        @csrf
                        <button type="submit" class="w-full rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium hover:bg-slate-50">Retry AI Analysis</button>
                    </form>
                    <form method="POST" action="{{ route('incidents.retry-autofix', $incident) }}">
                        @csrf
                        <button type="submit" class="w-full rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium hover:bg-slate-50" @disabled(!$latestAnalysis)>Retry Autofix</button>
                    </form>
                </div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <h3 class="mb-4 text-lg font-semibold">Manual Status</h3>
                <form method="POST" action="{{ route('incidents.update-status', $incident) }}" class="space-y-3">
                    @csrf
                    @method('PATCH')
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Status</label>
                        <select name="status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @foreach ($statuses as $status)
                                <option value="{{ $status->value }}" @selected($incident->status === $status)>{{ $status->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Note</label>
                        <textarea name="note" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                    </div>
                    <button type="submit" class="w-full rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white">Update Status</button>
                </form>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <h3 class="mb-4 text-lg font-semibold">Event History</h3>
                <div class="space-y-3">
                    @forelse ($incident->events as $event)
                        <div class="rounded-lg border border-slate-100 px-3 py-3 text-sm">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-medium">{{ $event->event_type->label() }}</span>
                                <span class="text-slate-500">{{ $event->created_at->format('Y-m-d H:i') }}</span>
                            </div>
                            @if ($event->from_status || $event->to_status)
                                <p class="mt-1 text-slate-600">
                                    @if ($event->from_status)
                                        <x-status-badge :status="$event->from_status" /> →
                                    @endif
                                    @if ($event->to_status)
                                        <x-status-badge :status="$event->to_status" />
                                    @endif
                                </p>
                            @endif
                            @if ($event->user)
                                <p class="mt-1 text-xs text-slate-500">By {{ $event->user->name }}</p>
                            @endif
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">No events yet.</p>
                    @endforelse
                </div>
            </div>
        </aside>
    </div>
@endsection
