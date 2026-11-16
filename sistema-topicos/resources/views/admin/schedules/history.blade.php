@extends('layouts.admin.crud')

@section('title', 'Historial de programación | Proyecto RSU')

@section('crud-content')
    <div class="d-flex justify-content-between align-items-center mb-4"><h1 class="h3 mb-0">Historial del recorrido #{{ $operation->id }}</h1><a class="btn btn-outline-secondary" href="{{ route('admin.schedules.index') }}">Volver</a></div>
    <div class="card mb-3"><div class="card-body"><strong>{{ $operation->personnelGroup?->name ?? $operation->schedule?->group?->name ?? 'Recorrido' }}</strong> · {{ $operation->date->format('d/m/Y') }} · {{ $operation->zone }} · {{ $operation->status }}</div></div>
    <div class="card crud-table-card"><div class="card-body table-responsive"><table class="table table-striped"><thead><tr><th>Fecha</th><th>Acción</th><th>Detalle</th></tr></thead><tbody>
        @foreach ($changes as $change)
            <tr><td>{{ $change->created_at->format('d/m/Y H:i') }}</td><td>{{ ucfirst($change->action) }}</td><td><pre class="mb-0 small">{{ json_encode($change->details, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre></td></tr>
        @endforeach
    </tbody></table></div></div>
@stop
