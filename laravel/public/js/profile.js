$(document).on("click", "#delete_avatar", function(ev) {
    ev.preventDefault ? ev.preventDefault() : (ev.returnValue = false);
    var url = $(this).attr("href");
    $.ajax({
        type: "GET",
        url: url,
        cache: false,
        async: true,
        dataType: "json",
        success: function(msg) {
            if(msg[0] == "ok") {
                $("#img_avatar").attr("src", msg[1]);
            }
        }
    });
});

$(document).on("click", "#submit_profile_form", function(ev) {
    ev.preventDefault ? ev.preventDefault() : (ev.returnValue = false);
    $("#profile_update_form").submit();
    return false;
});

$(document).on("submit", "#profile_update_form", function(ev) {
    ev.preventDefault ? ev.preventDefault() : (ev.returnValue = false);
    var url = $(this).attr("action");
    var form = $(this);
    var flag = true;
    $("input, textarea").css("border", "1px solid #d9d9d9");

    if(flag) {
        $.ajax({
            type: "POST",
            url: url,
            cache: false,
            async: true,
            dataType: "json",
            data: form.serialize() + "&_token=" + $("input[name='_token']").val(),
            success: function(msg) {
                if(msg[0] == "success") {
                    $(form).parent().parent().parent().removeClass("__vis");
                    //Если, вдруг, это не первое изменение профиля без перезагрузки страницы, надо удалить прежние окна
                    $("div.__js-modal-profile-changes").remove();
                    if(msg[2]  >   0) {
                        $(form).parent().parent().parent().after(msg[1]);
                        $("div.__js-modal-profile-changes").addClass("__vis");
                        $(document).on('click', '.modal-close, .close_changes_form_btn', function (event) {
                            event.preventDefault ? event.preventDefault() : (event.returnValue = false);
                            $(this).parents(window).removeClass('__vis');
                            $('body').css('overflow', 'auto');
                        });
                        $(document).on('click', window, function (event) {
                            $(this).removeClass('__vis');
                            $('body').css('overflow', 'auto');
                        });
                        $(document).on('click', '.modal-cnt', function (event) {
                            event.stopPropagation();
                        });
                    }
                }
                if(msg[0] == "error") {
                    var errors  =   msg[1];
                    for(var key in errors) {
                        $("#"+key).css("border", "1px solid #ff0000");
                    }
                }
            }
        });
    }
});

$(document).ready(function() {
    if($("div.__js-modal-resultchanges").length>  0) {
        $("div.__js-modal-resultchanges").removeClass('__vis');
        $("div.__js-modal-resultchanges").addClass('__vis');
        $('body').css('overflow', 'hidden');
        $(document).on('click', '.modal-close, .close_view_changes_window', function(event) {
            event.preventDefault ? event.preventDefault() : (event.returnValue = false);
            $(this).parents(window).removeClass('__vis');
            $('body').css('overflow', 'auto');
        });
        $(document).on('click', window, function(event) {
            $(this).removeClass('__vis');
            $('body').css('overflow', 'auto');
        });
        $(document).on('click', '.modal-cnt', function(event) {
            event.stopPropagation();
        });
    }
});


const STATUS_META = {
    'in':             { label: 'В офисе' },
    'out':            { label: 'Не в офисе' },
    'homework':       { label: 'Удалённо' },
    'hospital':       { label: 'Больничный' },
    'business-trip':  { label: 'Командировка' },
    'social-day':     { label: 'Соцдень' },
    'vacation':       { label: 'Отпуск' },
    'weekend':        { label: 'Выходной' },
};

const WEEKDAY_NAMES = ['Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб', 'Вс'];

class WorkCalendar {
    constructor(root) {
        this.root = root;
        this.type = root.dataset.calendarType;      // 'week' | 'month'
        this.userId = root.dataset.userId || null;
        this.endpoint = root.dataset.endpoint || null;
        this.body = root.querySelector('.calendar-body');
        this.titlePeriod = root.querySelector('.calendar-title_period');
        this.schedule = this.parseSchedule(root.dataset.schedule);
        this.anchor = new Date();

        this.bindNav();
        this.load().then(() => this.render());
    }

    parseSchedule(raw) {
        if (!raw) return {};
        try { return JSON.parse(raw); } catch { return {}; }
    }

    bindNav() {
        this.root.querySelector('.__prev')
            .addEventListener('click', () => this.shift(-1));
        this.root.querySelector('.__next')
            .addEventListener('click', () => this.shift(1));
    }

    shift(dir) {
        if (this.type === 'week') {
            this.anchor.setDate(this.anchor.getDate() + dir * 7);
        } else {
            this.anchor.setMonth(this.anchor.getMonth() + dir);
        }
        this.load().then(() => this.render());
    }

    async load() {
        if (!this.endpoint || !this.userId) return;
        const { from, to } = this.range();
        try {
            const res = await fetch(
                `${this.endpoint}?user_id=${this.userId}&from=${from}&to=${to}`
            );
            if (res.ok) Object.assign(this.schedule, await res.json());
        } catch (e) {
            console.warn('Не удалось загрузить график', e);
        }
    }

    range() {
        if (this.type === 'week') {
            const from = new Date(this.anchor);
            from.setDate(from.getDate() - ((from.getDay() + 6) % 7)); // Пн
            const to = new Date(from);
            to.setDate(from.getDate() + 6);
            return { from: fmt(from), to: fmt(to) };
        }
        const y = this.anchor.getFullYear(), m = this.anchor.getMonth();
        return { from: fmt(new Date(y, m, 1)), to: fmt(new Date(y, m + 1, 0)) };
    }

    isWeekend(d) {
        return d.getDay() === 0 || d.getDay() === 6;
    }

    iconFor(date) {
        const status = this.schedule[fmt(date)];
        if (status && STATUS_META[status]) return status;
        return this.isWeekend(date) ? 'weekend' : null;
    }

    render() {
        this.body.innerHTML = '';
        this.titlePeriod.textContent = this.type === 'week'
            ? this.weekTitle()
            : MONTHS_NOM[this.anchor.getMonth()] + ' ' + this.anchor.getFullYear();
        if (this.type === 'week') this.renderWeek();
        else this.renderMonth();
    }

    weekTitle() {
        const from = new Date(this.anchor);
        from.setDate(from.getDate() - ((from.getDay() + 6) % 7));
        const to = new Date(from);
        to.setDate(from.getDate() + 6);
        const g = MONTHS_GEN;
        return `${from.getDate()} ${g[from.getMonth()]} – ${to.getDate()} ${g[to.getMonth()]}`;
    }

    /* Недельный вид: одна строка, в каждой ячейке — имя дня */
    renderWeek() {
        const start = new Date(this.anchor);
        start.setDate(start.getDate() - ((start.getDay() + 6) % 7)); // Пн
        this.body.appendChild(this.weekRow(
            Array.from({ length: 7 }, (_, i) => {
                const d = new Date(start);
                d.setDate(start.getDate() + i);
                return { date: d, weekday: WEEKDAY_NAMES[i] };
            })
        ));
    }

    /* Месячный вид: строки-недели, hover раскрывает строку и показывает иконки */
    renderMonth() {
        const y = this.anchor.getFullYear(), m = this.anchor.getMonth();
        const offset = (new Date(y, m, 1).getDay() + 6) % 7; // отступ до Пн
        const days = new Date(y, m + 1, 0).getDate();

        const cells = Array(offset).fill(null);
        for (let d = 1; d <= days; d++) cells.push({ date: new Date(y, m, d) });

        for (let i = 0; i < cells.length; i += 7) {
            this.body.appendChild(this.weekRow(cells.slice(i, i + 7)));
        }
    }

    weekRow(cells) {
        const row = document.createElement('div');
        row.className = 'calendar-week-row';
        for (const cell of cells) {
            row.appendChild(cell ? this.dayCell(cell.date, cell.weekday) : this.emptyCell());
        }
        return row;
    }

    dayCell(date, weekdayName) {
        const iso = fmt(date);
        const status = this.iconFor(date);
        const cell = document.createElement('div');
        cell.className = 'calendar-day';
        if (status) cell.classList.add('__' + status);
        if (this.isWeekend(date)) cell.classList.add('__weekend');
        if (iso === fmt(new Date())) cell.classList.add('is-today');
        cell.dataset.date = iso;

        const icon = status
            ? `<span class="calendar-day_icon"><svg viewBox="0 0 36 36">` +
            `<use href="#cal-${status}" xlink:href="#cal-${status}"></use>` +
            `</svg></span>`
            : '';

        cell.innerHTML =
            (weekdayName ? `<span class="calendar-day_weekday">${weekdayName}</span>` : '') +
            icon +
            `<span class="calendar-day_num">${date.getDate()}</span>`;
        cell.title = status ? STATUS_META[status].label : '';
        return cell;
    }

    emptyCell() {
        const pad = document.createElement('div');
        pad.className = 'calendar-day __empty';
        return pad;
    }
}

const MONTHS_NOM = [
    'Январь', 'Февраль', 'Март', 'Апрель', 'Май', 'Июнь',
    'Июль', 'Август', 'Сентябрь', 'Октябрь', 'Ноябрь', 'Декабрь',
];
const MONTHS_GEN = [
    'января', 'февраля', 'марта', 'апреля', 'мая', 'июня',
    'июля', 'августа', 'сентября', 'октября', 'ноября', 'декабря',
];

const fmt = d =>
    d.getFullYear() + '-' +
    String(d.getMonth() + 1).padStart(2, '0') + '-' +
    String(d.getDate()).padStart(2, '0');

document.querySelectorAll('.profile_info_position_calendar')
    .forEach(el => new WorkCalendar(el));
