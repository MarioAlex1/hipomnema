@extends('layouts.app')
@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-3"><div><h1 class="text-2xl font-bold text-slate-900 dark:text-slate-100">Cronograma</h1><p class="text-xs text-slate-500">Conteúdo novo e revisão espaçada na mesma linha do tempo.</p></div><form method="GET"><select name="disciplina_id" onchange="this.form.submit()" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-900"><option value="">Todas as disciplinas</option>@foreach($disciplinas as $disciplina)<option value="{{ $disciplina->id }}" @selected($disciplinaId === $disciplina->id)>{{ $disciplina->titulo }}</option>@endforeach</select></form></div>
    @if($objetivo)
        <form method="POST" action="{{ route('cronograma.objetivo.update') }}" class="flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
            @csrf @method('PATCH')
            <label class="text-xs font-semibold">Data da prova<input type="date" name="data_prova" value="{{ $objetivo->data_prova?->format('Y-m-d') }}" class="mt-1 block rounded-lg border-slate-300 text-sm dark:bg-slate-950"></label>
            <label class="text-xs font-semibold">Margem final<input type="number" min="0" max="90" name="dias_margem_revisao_final" value="{{ $objetivo->dias_margem_revisao_final ?? 10 }}" class="mt-1 block w-28 rounded-lg border-slate-300 text-sm dark:bg-slate-950"></label>
            <label class="text-xs font-semibold">Distribuição
                <select name="estrategia" class="mt-1 block rounded-lg border-slate-300 text-sm dark:bg-slate-950">
                    <option value="equilibrada">Equilibrada por peso e ordem</option>
                    <option value="alternar_disciplinas">Alternar disciplinas</option>
                </select>
            </label>
            <button class="rounded-lg bg-blue-600 px-3 py-2 text-xs font-semibold text-white">Salvar e redistribuir</button>
            <p class="basis-full text-xs text-slate-500 dark:text-slate-400">Reorganiza somente conteúdo novo ainda não iniciado. A estratégia equilibrada respeita a prioridade do edital; alternar disciplinas intercala as áreas.</p>
        </form>
    @endif
    @if($atrasadas->isNotEmpty())<section class="rounded-xl border border-rose-200 bg-rose-50/70 p-4 dark:border-rose-900 dark:bg-rose-950/20"><h2 class="font-semibold text-rose-700 dark:text-rose-300">Revisões atrasadas ({{ $atrasadas->count() }})</h2><div class="mt-3 grid gap-2 md:grid-cols-2">@foreach($atrasadas as $entrada) @include('cronograma._item', ['entrada' => $entrada]) @endforeach</div></section>@endif
    @foreach($porDia as $data => $entradas)<section class="space-y-2"><h2 class="font-semibold text-slate-800 dark:text-slate-200">{{ \Illuminate\Support\Carbon::parse($data)->isToday() ? 'Hoje' : (\Illuminate\Support\Carbon::parse($data)->isTomorrow() ? 'Amanhã' : \Illuminate\Support\Carbon::parse($data)->format('d/m/Y')) }}</h2><div class="grid gap-2 md:grid-cols-2">@foreach($entradas as $entrada) @include('cronograma._item', ['entrada' => $entrada]) @endforeach</div></section>@endforeach
    @if($porDia->isEmpty() && $atrasadas->isEmpty())<p class="rounded-xl border border-slate-200 p-5 text-sm text-slate-500">Nenhum conteúdo ou revisão para os filtros selecionados.</p>@endif
</div>
@endsection
