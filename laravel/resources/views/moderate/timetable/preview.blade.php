@extends('layouts.moderate')

@section('content')
<div class="container">
    <h2>Предпросмотр графика</h2>

    <p>
        <strong>Период:</strong> {{ $preview['meta']['period_start'] }} — {{ $preview['meta']['period_end'] }}<br>
        <strong>Подразделение:</strong> {{ $preview['meta']['dep'] }}<br>
        <strong>Заполнил:</strong> {{ $preview['meta']['filled_by'] }}
    </p>

    <p>
        Найдено: <span class="text-success">{{ $preview['summary']['found'] }}</span>,
        Неоднозначно: <span class="text-warning">{{ $preview['summary']['ambiguous'] }}</span>,
        Не найдено: <span class="text-danger">{{ $preview['summary']['not_found'] }}</span>
    </p>

    @if(count($preview['errors']))
        <div class="alert alert-danger">
            <strong>Ошибки в ячейках:</strong>
            <ul>
                @foreach($preview['errors'] as $err)
                    <li>Строка {{ $err['row'] }}, {{ $err['fio'] }}, {{ $err['date'] }}: {{ $err['message'] }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if(count($preview['warnings']))
        <div class="alert alert-warning">
            <strong>Предупреждения:</strong>
            <ul>
                @foreach($preview['warnings'] as $w)
                    <li>{{ $w }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('moderate.timetable.commit') }}" method="post">
        {{ csrf_field() }}

        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>ФИО из файла</th>
                    <th>Статус</th>
                    <th>Действие</th>
                </tr>
            </thead>
            <tbody>
                @foreach($preview['employees'] as $i => $emp)
                    <tr>
                        <td>{{ $emp['fio'] }}</td>
                        <td>
                            @if($emp['match']['status'] === 'found')
                                <span class="text-success">Найден</span>
                            @elseif($emp['match']['status'] === 'ambiguous')
                                <span class="text-warning">Найдено {{ count($emp['match']['candidates']) }} кандидатов</span>
                            @else
                                <span class="text-danger">Не найден</span>
                            @endif
                        </td>
                        <td>
                            @if($emp['match']['status'] === 'found')
                                <input type="hidden" name="resolutions[{{ $emp['fio'] }}]" value="{{ $emp['match']['user_id'] }}">
                                <span>{{ $emp['match']['candidates'][0]['lname'] }} {{ $emp['match']['candidates'][0]['fname'] }} {{ $emp['match']['candidates'][0]['mname'] }}</span>
                            @elseif($emp['match']['status'] === 'ambiguous')
                                <select name="resolutions[{{ $emp['fio'] }}]" class="form-control">
                                    <option value="">— выберите —</option>
                                    @foreach($emp['match']['candidates'] as $c)
                                        <option value="{{ $c['id'] }}">
                                            {{ $c['lname'] }} {{ $c['fname'] }} {{ $c['mname'] }}
                                            @if($c['work_title']) ({{ $c['work_title'] }}) @endif
                                        </option>
                                    @endforeach
                                </select>
                            @else
                                <select name="resolutions[{{ $emp['fio'] }}]" class="form-control">
                                    <option value="">— пропустить —</option>
                                    {{-- здесь можно добавить поиск по всем users, но для простоты — пропуск --}}
                                </select>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <button type="submit" class="btn btn-success">Подтвердить и залить</button>
        <a href="{{ route('moderate.timetable.list') }}" class="btn btn-default">Отмена</a>
    </form>
</div>
@endsection