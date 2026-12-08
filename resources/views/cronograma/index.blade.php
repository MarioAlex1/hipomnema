@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div><h1 class="text-2xl font-bold text-slate-900 dark:text-slate-100">Cronograma</h1><p class="text-xs text-slate-500">Tópicos novos e revisões agendadas.</p></div>
        <form method="GET"><select name="disciplina_id" onchange="this.form.submit()" class="rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs"><option value="">Todas as disciplinas</option>@foreach($disciplinas as $disciplina)<option value="{{ $disciplina->id }}" @selected($disciplinaId === $disciplina->id)>{{ $disciplina->titulo }}</option>@endforeach</select></form>
    </div>
    @foreach($periodos as $periodo => $entradas)
        <section class="space-y-2"><h2 class="font-semibold text-slate-800 dark:text-slate-200">{{ $periodo }}</h2><div class="grid gap-2 md:grid-cols-2">
            @forelse($entradas as $entrada)<article class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4"><div class="flex justify-between gap-3"><span class="text-[11px] font-semibold px-2 py-0.5 rounded-full {{ $entrada['tipo'] === 'Revisão' ? 'bg-violet-50 text-violet-700' : 'bg-blue-50 text-blue-700' }}">{{ $entrada['tipo'] }}</span><span class="font-mono text-xs text-slate-500">{{ $entrada['data']->format('d/m/Y') }}</span></div><a class="mt-2 block text-sm font-semibold hover:text-blue-600" href="{{ route('estudar.show', $entrada['obj']) }}">{{ $entrada['obj']->caminhoCompleto() }}</a></article>@empty<p class="text-xs text-slate-500">Nada agendado.</p>@endforelse
        </div></section>
    @endforeach
</div>
@endsection
