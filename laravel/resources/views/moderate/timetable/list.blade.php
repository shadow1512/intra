@extends('layouts.moderate')

@section('content')
<div class="container">
    <h2>Загрузка графика работы</h2>

    @if(session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">
            @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
        </div>
    @endif
    
    <p>
        <a href="{{ route('moderate.timetable.template', ['type' => 'month']) }}" class="btn btn-default">
            Скачать шаблон (месяц)
        </a>
        <a href="{{ route('moderate.timetable.template', ['type' => 'week']) }}" class="btn btn-default">
            Скачать шаблон (неделя)
        </a>
    </p>
    
    <form action="{{ route('moderate.timetable.upload') }}" method="post" enctype="multipart/form-data">
        {{ csrf_field() }}
        <div class="form-group">
            <label>Файл графика (.xlsx)</label>
            <input type="file" name="timetable_file" accept=".xlsx,.xls" required>
        </div>
        <button type="submit" class="btn btn-primary">Загрузить и проверить</button>
    </form>
</div>
@endsection